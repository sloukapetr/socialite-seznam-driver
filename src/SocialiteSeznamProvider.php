<?php

namespace Sloukapetr\SocialiteSeznamDriver;

use GuzzleHttp\RequestOptions;
use Illuminate\Support\Arr;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\Token;
use Laravel\Socialite\Two\User;
use RuntimeException;

class SocialiteSeznamProvider extends AbstractProvider
{
    /**
     * Unique Provider Identifier.
     */
    const IDENTIFIER = 'seznam';

    /**
     * The separating character for the requested scopes.
     *
     * @var string
     */
    protected $scopeSeparator = ',';

    /**
     * The scopes being requested.
     *
     * @var array
     */
    protected $defaultScopes = [
        'identity',
        'avatar',
    ];

    /**
     * The scopes being requested extended by scopes().
     *
     * @var array
     */
    protected $scopes = [];

    protected $claims = [];

    public function scopes($scopes = null)
    {
        if ($scopes === null) {
            return $this->getScopes();
        }

        $this->scopes = is_array($scopes) ? $scopes : [];

        return $this;
    }

    /**
     * Get the authentication URL for the provider.
     *
     * @param string $state
     * @return string
     */
    protected function getAuthUrl($state)
    {
        $this->scopeSeparator = $this->getScopeSeparator();
        $this->scopes = array_values(array_unique(array_merge($this->defaultScopes, $this->scopes)));

        $url = $this->buildAuthUrlFromBase('https://login.szn.cz/api/v1/oauth/auth', $state);

        $claims = $this->getClaims();

        if (!empty($claims)) {
            $url .= '&claims=' . urlencode(json_encode($claims));
        }

        return $url;
    }

    /**
     * Get the token URL for the provider.
     *
     * @return string
     */
    protected function getTokenUrl()
    {
        return 'https://login.szn.cz/api/v1/oauth/token';
    }

    
    public function getScopes()
    {
        return array_values(array_unique(array_merge($this->defaultScopes, $this->scopes)));
    }

    protected function getClaims(): array
    {
        $claims = $this->getConfigValue('services.seznam.claims', []);

        if (!is_array($claims)) {
            return [];
        }

        return $claims;
    }

    protected function getScopeSeparator(): string
    {
        $separator = $this->getConfigValue('services.seznam.scope_separator', $this->scopeSeparator);

        return is_string($separator) && $separator !== '' ? $separator : $this->scopeSeparator;
    }

    protected function getConfigValue($key, $default = null)
    {
        if (function_exists('config')) {
            return config($key, $default);
        }

        return $default;
    }

    /**
     * Overriding user method to use Socialite standard logic.
     *
     * @return User
     */
    public function user()
    {
        if ($this->user) {
            return $this->user;
        }

        if ($this->hasInvalidState()) {
            throw new InvalidStateException('Invalid state.');
        }

        $response = $this->getAccessTokenResponse($this->getCode());

        if (!is_array($response) || isset($response['error']) || empty($response['access_token'])) {
            $error = is_array($response) && is_string($response['error'] ?? null) ? $response['error'] : 'invalid_response';

            throw new RuntimeException('Seznam token request failed: ' . $error);
        }

        $token = new Token(
            $response['access_token'],
            $response['refresh_token'] ?? '',
            $response['expires_in'] ?? 0,
            explode($this->scopeSeparator, $response['scope'] ?? '')
        );

        $user = $this->getUserByToken($token->token);

        return $this->userInstance($response, $user);
    }

    /**
     * Get user by access token.
     *
     * @param string $token
     * @return array
     */
    protected function getUserByToken($token)
    {
        $response = $this->getHttpClient()->get('https://login.szn.cz/api/v1/user', [
            RequestOptions::QUERY => [
                'prettyPrint' => 'false',
            ],
            RequestOptions::HEADERS => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $token,
            ],
        ]);

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * Refresh the user's access token.
     *
     * @param string $refreshToken
     * @return Token
     */
    public function refreshToken($refreshToken)
    {
        $response = $this->getRefreshTokenResponse($refreshToken);

        return new Token(
            Arr::get($response, 'access_token'),
            Arr::get($response, 'refresh_token', $refreshToken),
            Arr::get($response, 'expires_in'),
            explode($this->scopeSeparator, Arr::get($response, 'scope', ''))
        );
    }

    /**
     * Map user array to Socialite User object.
     *
     * @param array $user
     * @return User
     */
    protected function mapUserToObject(array $user)
    {
        return (new User)->setRaw($user)->map([
            'id' => Arr::get($user, 'oauth_user_id'),
            'nickname' => Arr::get($user, 'username'),
            'name' => trim(Arr::get($user, 'firstname') . ' ' . Arr::get($user, 'lastname')),
            'email' => Arr::get($user, 'email'),
            'avatar' => Arr::get($user, 'avatar_url'),
            'phone' => Arr::get($user, 'contact_phone'),
            'gender' => Arr::get($user, 'gender'),
            'birthday' => Arr::get($user, 'birthday'),
            'adulthood' => Arr::get($user, 'adulthood'),
        ]);
    }

    

}

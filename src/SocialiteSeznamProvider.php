<?php

namespace Sloukapetr\SocialiteSeznamDriver;

use Exception;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Arr;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\Token;
use Laravel\Socialite\Two\User;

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
    protected $scopeSeparator = ' ';

    /**
     * The scopes being requested.
     *
     * @var array
     */
    protected $scopes = [
        'identity',
    ];

    /**
     * Get the authentication URL for the provider.
     *
     * @param string $state
     * @return string
     */
    protected function getAuthUrl($state)
    {
        return $this->buildAuthUrlFromBase('https://login.szn.cz/api/v1/oauth/auth', $state);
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
            throw new Exception('Invalid state.');
        }

        $response = $this->getAccessTokenResponse($this->getCode());

        $token = new Token(
            $response['access_token'],
            $response['refresh_token'] ?? '',
            $response['expires_in'] ?? 0,
            explode(' ', $response['scope'] ?? '')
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
        $user['id'] = Arr::get($user, 'oauth_user_id');
        $user['verified_email'] = Arr::get($user, 'email_verified');

        return (new User)->setRaw($user)->map([
            'id' => Arr::get($user, 'oauth_user_id'),
            'nickname' => Arr::get($user, 'username'),
            'name' => trim(Arr::get($user, 'firstname') . ' ' . Arr::get($user, 'lastname')),
            'email' => Arr::get($user, 'email'),
        ]);
    }

    

}

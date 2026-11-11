<?php

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Http\Request;
use Laravel\Socialite\Two\InvalidStateException;
use Sloukapetr\SocialiteSeznamDriver\SocialiteSeznamProvider;

class TestableSocialiteSeznamProvider extends SocialiteSeznamProvider
{
    public function getAuthUrlForTest($state)
    {
        return $this->getAuthUrl($state);
    }

    public function mapUserToObjectForTest(array $user)
    {
        return $this->mapUserToObject($user);
    }

    protected function getClaims(): array
    {
        return [
            'userinfo' => [
                'adulthood' => ['essential' => true],
            ],
        ];
    }
}

class InvalidStateSocialiteSeznamProvider extends SocialiteSeznamProvider
{
    protected function hasInvalidState()
    {
        return true;
    }
}

$request = Request::create('/callback', 'GET', ['code' => 'test-code']);
$provider = new TestableSocialiteSeznamProvider($request, 'client-id', 'client-secret', 'https://example.test/callback');
$provider->scopes(['identity', 'avatar']);

$authUrl = $provider->getAuthUrlForTest('state-123');

if (str_contains($authUrl, 'scope=identity%2Cavatar') === false) {
    fwrite(STDERR, "Expected auth URL to contain scopes.\n");
    exit(1);
}

if (str_contains($authUrl, 'claims=') === false) {
    fwrite(STDERR, "Expected auth URL to include claims.\n");
    exit(1);
}

if (str_contains($authUrl, 'adulthood') === false) {
    fwrite(STDERR, "Expected auth URL to include custom claim payload.\n");
    exit(1);
}

$user = $provider->mapUserToObjectForTest([
    'oauth_user_id' => '42',
    'username' => 'jan',
    'firstname' => 'Jan',
    'lastname' => 'Novak',
    'email' => 'jan@example.com',
    'avatar_url' => 'https://example.com/avatar.png',
]);

if ($user->getId() !== '42' || $user->getEmail() !== 'jan@example.com' || $user->getName() !== 'Jan Novak') {
    fwrite(STDERR, "Unexpected user mapping result.\n");
    exit(1);
}

$invalidStateProvider = new InvalidStateSocialiteSeznamProvider($request, 'client-id', 'client-secret', 'https://example.test/callback');

try {
    $invalidStateProvider->user();
    fwrite(STDERR, "Expected InvalidStateException.\n");
    exit(1);
} catch (InvalidStateException $exception) {
    if ($exception->getMessage() !== 'Invalid state.') {
        fwrite(STDERR, "Unexpected invalid state message: {$exception->getMessage()}\n");
        exit(1);
    }
}

fwrite(STDOUT, "Socialite provider tests passed.\n");

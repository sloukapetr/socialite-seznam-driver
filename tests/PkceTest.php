<?php

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Sloukapetr\SocialiteSeznamDriver\SocialiteSeznamProvider;

class ConfiguredProvider extends SocialiteSeznamProvider
{
    protected function getClaims(): array
    {
        return ['userinfo' => ['adulthood' => ['essential' => true]]];
    }

    protected function getScopeSeparator(): string
    {
        return ' ';
    }
}

function fail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function makeProvider(Request $request, array $responses, array &$history, bool $pkce, string $class = SocialiteSeznamProvider::class): SocialiteSeznamProvider
{
    $handler = HandlerStack::create(new MockHandler($responses));
    $handler->push(Middleware::history($history));

    $provider = new $class($request, 'client-id', 'client-secret', 'https://example.test/callback');
    $provider->setHttpClient(new Client(['handler' => $handler]));

    if ($pkce) {
        $provider->enablePKCE();
    }

    return $provider;
}

function makeRequest(array $query = []): Request
{
    $request = Request::create('/callback', 'GET', $query);
    $request->setLaravelSession(new Store('test', new ArraySessionHandler(120)));

    return $request;
}

// 1. Authorization URL with PKCE, claims and a custom scope separator.
$history = [];
$request = makeRequest();
$provider = makeProvider($request, [], $history, true, ConfiguredProvider::class)->scopes(['identity', 'avatar', 'email']);
$location = $provider->redirect()->getTargetUrl();
parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

$verifier = $request->session()->get('code_verifier');
$state = $request->session()->get('state');
$expectedChallenge = rtrim(strtr(base64_encode(hash('sha256', (string) $verifier, true)), '+/', '-_'), '=');

if (empty($verifier) || empty($state)) {
    fail('Expected code_verifier and state in session.');
}
if (($query['state'] ?? null) !== $state) {
    fail('Expected state in the authorization URL.');
}
if (($query['code_challenge'] ?? null) !== $expectedChallenge) {
    fail('Unexpected code_challenge.');
}
if (($query['code_challenge_method'] ?? null) !== 'S256') {
    fail('Expected code_challenge_method=S256.');
}
if (($query['scope'] ?? null) !== 'identity avatar email') {
    fail('Custom scope separator: '.($query['scope'] ?? 'null'));
}
if (!isset($query['claims']) || !str_contains($query['claims'], 'adulthood')) {
    fail('Expected claims in the authorization URL.');
}

// 2. Code exchange with PKCE sends code_verifier and the same redirect_uri.
$history = [];
$callback = makeRequest(['code' => 'the-code', 'state' => $state]);
$callback->session()->put('state', $state);
$callback->session()->put('code_verifier', $verifier);
$provider = makeProvider($callback, [
    new Response(200, [], json_encode(['access_token' => 'at', 'refresh_token' => 'rt', 'expires_in' => 3600, 'scope' => 'identity avatar'])),
    new Response(200, [], json_encode(['oauth_user_id' => '42', 'username' => 'jan', 'email' => 'jan@example.com'])),
], $history, true);
$user = $provider->user();

parse_str((string) $history[0]['request']->getBody(), $form);

if (($form['grant_type'] ?? null) !== 'authorization_code' || ($form['code'] ?? null) !== 'the-code') {
    fail('Unexpected grant_type or code in token request.');
}
if (($form['redirect_uri'] ?? null) !== ($query['redirect_uri'] ?? '')) {
    fail('redirect_uri in token request differs from authorization.');
}
if (($form['code_verifier'] ?? null) !== $verifier) {
    fail('Expected code_verifier in token request.');
}
if ($user->getId() !== '42' || $user->token !== 'at') {
    fail('Unexpected user after code exchange.');
}

// 3. Without PKCE no code_verifier is sent or required.
$history = [];
$plain = makeRequest(['code' => 'the-code', 'state' => 's']);
$plain->session()->put('state', 's');
$provider = makeProvider($plain, [
    new Response(200, [], json_encode(['access_token' => 'at'])),
    new Response(200, [], json_encode(['oauth_user_id' => '1'])),
], $history, false);
$provider->user();
parse_str((string) $history[0]['request']->getBody(), $form);

if (array_key_exists('code_verifier', $form)) {
    fail('code_verifier must not be sent without enablePKCE().');
}

$history = [];
$noPkce = makeRequest();
$location = makeProvider($noPkce, [], $history, false)->redirect()->getTargetUrl();
if (str_contains($location, 'code_challenge')) {
    fail('code_challenge must not be sent without enablePKCE().');
}

// 4. Error response from the token endpoint throws.
$history = [];
$errorRequest = makeRequest(['code' => 'bad', 'state' => 's']);
$errorRequest->session()->put('state', 's');
$provider = makeProvider($errorRequest, [
    new Response(200, [], json_encode(['error' => 'invalid_grant', 'error_description' => 'Code expired'])),
], $history, false);

try {
    $provider->user();
    fail('Expected an exception for an error response.');
} catch (RuntimeException $exception) {
    if (!str_contains($exception->getMessage(), 'invalid_grant') || count($history) !== 1) {
        fail('Unexpected exception for an error response: ' . $exception->getMessage());
    }
}

fwrite(STDOUT, "PKCE tests passed.\n");


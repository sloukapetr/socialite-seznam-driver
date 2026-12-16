# Laravel Socialite Seznam Driver
![image](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)  ![image](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)

This package offers a [Seznam.cz](https://www.seznam.cz) driver for [Laravel Socialite](https://laravel.com/docs/11.x/socialite), allowing seamless integration of OAuth in Laravel projects. It simplifies the process of leveraging Laravel Socialite for user authentication via Seznam.cz, enhancing the overall project efficiency.

This is updated version to work with PHP 8.2 and Laravel 12/13.

## Installation

You can install the package via composer:

```bash
composer require sloukapetr/socialite-seznam-driver
```


Put values into config/services.php file:

```php
'seznam' => [
    'client_id' => env('SEZNAM_OAUTH_CLIENT_ID'),
    'client_secret' => env('SEZNAM_OAUTH_SECRET'),
    'redirect' => env('SEZNAM_OAUTH_REDIRECT'),
    'scope_separator' => ',',
    'claims' => [
        'userinfo' => [
            // 'adulthood' => ['essential' => true],
        ],
    ],
];
```

You can customize the OAuth scope separator with `scope_separator` and add optional claims for Seznam OAuth requests via the `claims` section.

## Usage

Redirect to Seznam oAuth sing in page via:
```php
return Socialite::driver('seznam')->redirect();
```
After loging in on the page retrieve the user via:
```php
 $user = Socialite::driver('seznam')->user();
```
Rest of the logic is depending on your project and business needs.

## PKCE

Seznam supports PKCE (`S256`). It is not enabled by default; the application decides. Enable it on both the redirect and the callback, otherwise the `code_verifier` is not sent and the code exchange fails:

```php
// redirect
return Socialite::driver('seznam')->enablePKCE()->redirect();

// callback
$user = Socialite::driver('seznam')->enablePKCE()->user();
```

PKCE needs a session (it stores `state` and `code_verifier`), so do not use `stateless()` together with it. The client secret is still sent. An error response from the token endpoint throws a `RuntimeException`.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

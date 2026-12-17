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

## Button

The package renders the official [Přihlásit přes Seznam](https://developers.seznam.cz/static/oauth/P%C5%99ihl%C3%A1sit%20p%C5%99es%20Seznam%20-%20manu%C3%A1l.pdf) button. Do not recolor the esso, change the label, or rebuild the button in the application.

```blade
<x-seznam::button :href="route('auth.social.redirect', ['provider' => 'seznam'])" variant="auto" block />

<x-seznam::icon />
```

Without `href` the root element is `<button type="submit">`. Extra attributes (`class`, `wire:*`, `data-*`) are forwarded to the root element. `shape` is `rect` (radius 4 px, default) or `pill` (radius 20 px). `block` makes the button full width. Height is 40 px, the esso is 20 px, horizontal padding is 12 px and the gap between the esso and the label is 10 px.

The label is always “Přihlásit přes Seznam” (English: “Sign in with Seznam”). `variant="auto"` (the config default) is `outline-red` and switches to `red` under `config('seznam-button.dark_selector')`, which defaults to `[data-theme=dark]`. Publish the config with `php artisan vendor:publish --tag=socialite-seznam-driver-config`.

| Variant | Background | Esso | Text |
|---|---|---|---|
| `red` | `#CC0000` | white | white |
| `outline-red` | white, border `#CC0000` | red | `#CC0000` |
| `black` | black | white | white |
| `outline-black` | white, black border | black | black |
| `white-red` | white with shadow | red | `#CC0000` |
| `white-black` | white with shadow | black | black |
| `auto` | `outline-red`, `red` under the dark selector | file switches with the theme | follows the variant |

`<x-seznam::icon>` is a 40×40 px mark with a 20 px red esso and `aria-label` “Přihlásit přes Seznam”.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

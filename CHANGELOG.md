# Changelog

All notable changes to `socialite-seznam-driver` will be documented in this file.

## [1.5.0] - 2026-12-17

- Blade components `<x-seznam::button>` and `<x-seznam::icon>` for the official “Přihlásit přes Seznam” / “Sign in with Seznam” button.
- Views, translations (`cs`, `en`) and the `seznam-button` config are registered. The Socialite driver is registered from `packageBooted()`, so those package files load.

## [1.4.0] - 2026-12-16

- Documented and tested PKCE (`enablePKCE()`, `S256`): `state`, `code_challenge`, `code_verifier` and a matching `redirect_uri` are covered by tests.
- An error response from the token endpoint now throws a `RuntimeException` instead of failing on missing keys.
- Fixed duplicated scopes in the authorization URL when `scopes()` is used.

## [1.3.2] - 2026-11-11

- Invalid OAuth state now throws `InvalidStateException`, matching Laravel Socialite.
- `illuminate/contracts` again allows only Laravel 12 and 13.

## [1.3.1] - 2026-07-31

- Added support for a custom OAuth scope separator via `services.seznam.scope_separator`.
- Added support for optional OAuth claims via `services.seznam.claims`.
- Updated documentation for Laravel 12/13 usage.

# Changelog

All notable changes to `socialite-seznam-driver` will be documented in this file.

## [1.3.2] - 2026-11-11

- Invalid OAuth state now throws `InvalidStateException`, matching Laravel Socialite.
- `illuminate/contracts` again allows only Laravel 12 and 13.

## [1.3.1] - 2026-07-31

- Added support for a custom OAuth scope separator via `services.seznam.scope_separator`.
- Added support for optional OAuth claims via `services.seznam.claims`.
- Updated documentation for Laravel 12/13 usage.

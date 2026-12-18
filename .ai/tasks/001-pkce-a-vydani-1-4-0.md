# 001 – PKCE a soulad s RFC 6749, vydání 1.4.0

Stav: done

## Cíl
Ovladač Seznamu prokazatelně podporuje PKCE `S256` (Socialite `enablePKCE()`) a dodržuje RFC 6749 v profilu OAuth 2.1: `state` vždy, `redirect_uri` při výměně kódu shodná, chyby jako výjimky. Vydat 1.4.0, aby ji ŘídímTo (142) a it-elektro (035) mohly použít.

## Kontext
- Rozhodnutí 16. 12. 2026 (OAuth) v `C:\laragon\www\ridimto\.ai\rozhodnuti.md`.
- Seznam podle dokumentace https://vyvojari.seznam.cz/oauth/doc podporuje volitelný `code_challenge` na `https://login.szn.cz/api/v1/oauth/auth` a `code_verifier` na `/oauth/token`. S PKCE nemusí posílat `client_secret`, my ho posíláme dál (důvěrný klient).
- Socialite přidá `code_challenge` v `getCodeFields()` a `code_verifier` v `getTokenFields()`, když je zapnuté `enablePKCE()`. Ovladač přepisuje `getAuthUrl()` (přidává `claims`) a `user()`, obojí přes metody Socialite, takže by PKCE měl fungovat. Testy to dnes nepokrývají.
- Testy jsou skripty v `tests/` (`exit(1)` při chybě). Drž stejný styl.

## Kroky
1. Testy: s `enablePKCE()` adresa autorizace obsahuje `state`, `code_challenge` (base64url SHA-256 z `code_verifier` v session) a `code_challenge_method=S256`, i když jsou zapnuté `claims` a vlastní oddělovač rozsahů.
2. Test (fake HTTP klient Guzzle): `user()` při výměně pošle `grant_type=authorization_code`, `code`, `redirect_uri` shodnou s autorizací a `code_verifier`. Bez `enablePKCE()` se `code_verifier` neposílá.
3. Test: odpověď Seznamu s `error` při výměně kódu vyhodí výjimku, ne uživatele s prázdnými údaji. Pokud dnes neprojde, oprav v `user()`.
4. Pokud něco z 1–3 nefunguje, oprav v ovladači a popiš v CHANGELOG.
5. README: sekce „PKCE“ s příkladem `Socialite::driver('seznam')->enablePKCE()->redirect()` a připomínkou, že stejné nastavení musí být i u `->user()`.
6. CHANGELOG `## [1.4.0] - 2026-12-…`, commit, push, tag `v1.4.0` a push tagu (Packagist se aktualizuje sám).

## Nedělat
- Neměnit výchozí rozsahy ani mapování uživatele. Nezapínat PKCE natvrdo (rozhodne aplikace).
- Nepřidávat závislosti.

## Hotovo, když
- Všechny testy v `tests/` projdou (`composer test` nebo skripty přímo).
- Tag `v1.4.0` je na GitHubu.

## Ruční kroky pro Petra
- Žádné, pokud Packagist nepotřebuje ruční aktualizaci (ověřit na packagist.org/packages/sloukapetr/socialite-seznam-driver).

## Po dokončení
- Stav v `.ai/tasks/README.md` na done, commit `001: PKCE a vydání 1.4.0`, push a tag.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Ovladač Seznamu prokazatelně podporuje PKCE S256 (Socialite enablePKCE()) a dodržuje RFC 6749 v profilu OAuth 2.1: state vždy, redirect_uri při výměně kódu shodná, chyby jako výjimky. Vydat 1.4.0, aby ji ŘídímTo (142) a it-elektro (035) mohly použít. Commity: 001: PKCE a vydání 1.4.0.
- **Odchylky:** neznámé (doplněno zpětně)
- **Commit:** e28d57d 001: PKCE a vydání 1.4.0

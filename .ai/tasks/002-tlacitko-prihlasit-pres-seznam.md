# 002 – Tlačítko „Přihlásit přes Seznam“, vydání 1.5.0

Stav: done | Pořadí: po 001 (1.4.0, hotovo)

## Cíl
Balíček dodá Blade komponenty `<x-seznam::button>` a `<x-seznam::icon>` s tlačítkem „Přihlásit přes Seznam“ přesně podle manuálu Seznamu. Aplikace (ŘídímTo, it-elektro) nemají vlastní kopie loga ani vlastní styl tlačítka.

## Kontext
- SVG esa jsou připravená v `resources/svg/seznam-esko-{red,white,black}.svg` (oficiální soubory Seznamu, viewBox 36×36). Neupravovat.
- Pravidla z manuálu „Přihlásit přes Seznam“ (Petr má PDF, shrnutí v dokumentu projektu „Loga a tlačítka – Seznam, Google, Comgate“):
  - barva #CC0000, černá, bílá (černou lze nahradit tmavě šedou při kontrastu AA);
  - esko min. 18 px, ochranná zóna kolem eska = polovina jeho velikosti; zakázaný obrys, stín, rotace, deformace, přechod, průhlednost, přebarvení, spojení esa s textem;
  - text vždy přesně „Přihlásit přes Seznam“ (en „Sign in with Seznam“);
  - 6 variant: `red` (pozadí #CC0000, bílé esko a text), `outline-red` (bílé, rámeček a esko a text #CC0000), `black` (černé, bílé esko a text), `outline-black` (bílé, černý rámeček, esko a text), `white-red` (bílé se stínem, červené esko a text), `white-black` (bílé se stínem, černé esko a text).
- Tlačítko stojí v aplikacích vedle tlačítka Google, které má výšku 40 px, rádius 4 px (`pill` 20 px), písmo 14/20 px 500. Google vyžaduje, aby obě byla stejně výrazná, proto stejné rozměry.
- Provider dnes přepisuje `boot()` bez `parent::boot()`, takže `configurePackage()` nic nenačte. Oprav (zavolej `parent::boot()` nebo registraci driveru přesuň do `packageBooted()`).

## Kroky
1. Provider: `$package->name('socialite-seznam-driver')->hasViews('seznam')->hasTranslations()->hasConfigFile('seznam-button')`, registrace driveru zachovaná.
2. Komponenta `button`: props `href` (bez něj `<button type="submit">`), `variant` (6 výše + `auto`), `shape` (`rect`|`pill`), `block` (bool). Ostatní atributy (`class`, `wire:*`, `data-*`) na kořenový prvek. Výška 40 px, esko 20 px, odsazení 12 px / 10 px mezi eskem a textem / 12 px, písmo 14/20 px 600 (`inherit` rodinu písma aplikace).
3. `variant="auto"`: `outline-red`, pod selektorem `config('seznam-button.dark_selector')` (výchozí `[data-theme=dark]`) `red`. Výchozí varianta v configu `auto`.
4. Komponenta `icon`: čtverec 40×40, esko 20 px, `aria-label` „Přihlásit přes Seznam“.
5. SVG inline přes malou třídu s cache v poli, esko se mění výběrem souboru, ne CSS. CSS s prefixem `szn-` v `@once <style>`, `:focus-visible` obrys 2 px, `:hover` jemné ztmavení pozadí. Žádný Tailwind ani daisyUI.
6. Překlady `cs`, `en`.
7. Testy (styl stávajících skriptů v `tests/`): každá varianta (barvy, správný soubor esa, text), `href` vs `<button>`, předání atributů, styl jen jednou při dvou tlačítkách, driver Socialite dál funguje.
8. README: sekce „Tlačítko“ s příkladem a tabulkou variant, odkaz na pravidla Seznamu. CHANGELOG `## [1.5.0]`.

## Nedělat
- Neměnit OAuth (001 a dřív), rozsahy ani mapování uživatele.
- Neupravovat SVG.

## Hotovo, když
- Všechny testy v `tests/` projdou, `composer validate --strict`.

## Ruční kroky pro Petra
- Žádné (Packagist se aktualizuje sám po tagu).

## Po dokončení
- Stav v `.ai/tasks/README.md` na done, commit `002: Tlačítko Přihlásit přes Seznam 1.5.0`, push, tag `v1.5.0` a push tagu.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Balíček dodá Blade komponenty <x-seznam::button> a <x-seznam::icon> s tlačítkem „Přihlásit přes Seznam“ přesně podle manuálu Seznamu. Aplikace (ŘídímTo, it-elektro) nemají vlastní kopie loga ani vlastní styl tlačítka. Commity: 002: Tlačítko Přihlásit přes Seznam 1.5.0.
- **Odchylky:** neznámé (doplněno zpětně)
- **Commit:** 38bb0c5 002: Tlačítko Přihlásit přes Seznam 1.5.0

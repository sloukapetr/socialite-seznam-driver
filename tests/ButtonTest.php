<?php

require __DIR__.'/../vendor/autoload.php';

use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Sloukapetr\SocialiteSeznamDriver\SocialiteSeznamDriverServiceProvider;
use Sloukapetr\SocialiteSeznamDriver\SocialiteSeznamProvider;
use Sloukapetr\SocialiteSeznamDriver\Support\SignInButton;
use Spatie\LaravelPackageTools\Package;

function fail(string $message): never
{
    fwrite(STDERR, $message."\n");
    exit(1);
}

function assertTrue(bool $condition, string $message): void
{
    if (! $condition) {
        fail($message);
    }
}

function assertContains(string $needle, string $haystack, string $message): void
{
    if (! str_contains($haystack, $needle)) {
        fail($message."\nMissing: {$needle}");
    }
}

function assertNotContains(string $needle, string $haystack, string $message): void
{
    if (str_contains($haystack, $needle)) {
        fail($message."\nUnexpected: {$needle}");
    }
}

if (! function_exists('config')) {
    function config($key = null, $default = null)
    {
        $values = $GLOBALS['seznam_config'] ?? [
            'seznam-button.variant' => 'auto',
            'seznam-button.dark_selector' => '[data-theme=dark]',
        ];

        if ($key === null) {
            return $values;
        }

        return $values[$key] ?? $default;
    }
}

if (! function_exists('__')) {
    function __($key = null, $replace = [], $locale = null)
    {
        $locale = $locale ?? ($GLOBALS['seznam_locale'] ?? 'cs');
        $lines = require dirname(__DIR__)."/resources/lang/{$locale}/button.php";

        return $lines['label'] ?? (string) $key;
    }
}

$labelCs = 'Přihlásit přes Seznam';
$labelEn = 'Sign in with Seznam';

$cs = require dirname(__DIR__).'/resources/lang/cs/button.php';
$en = require dirname(__DIR__).'/resources/lang/en/button.php';
assertTrue($cs['label'] === $labelCs, 'Czech label must be the official text.');
assertTrue($en['label'] === $labelEn, 'English label must be the official text.');

$redSource = file_get_contents(dirname(__DIR__).'/resources/svg/seznam-esko-red.svg');
assertTrue(is_string($redSource) && str_contains($redSource, '<metadata') && str_contains($redSource, 'fill="#C00"'), 'Official red esso file was modified.');

$variants = [
    'red' => ['fill="#FFF"', 'fill="#C00"'],
    'outline-red' => ['fill="#C00"', 'fill="#FFF"'],
    'black' => ['fill="#FFF"', 'fill="#000"'],
    'outline-black' => ['fill="#000"', 'fill="#FFF"'],
    'white-red' => ['fill="#C00"', 'fill="#FFF"'],
    'white-black' => ['fill="#000"', 'fill="#C00"'],
];

foreach ($variants as $variant => [$present, $absent]) {
    $html = SignInButton::html(null, $variant, 'rect', false, [], $labelCs);
    assertContains('szn-btn--'.$variant, $html, "Variant {$variant} class missing.");
    assertContains($present, $html, "Variant {$variant} uses the wrong esso file.");
    assertNotContains($absent, $html, "Variant {$variant} inlined the wrong esso file.");
    assertContains($labelCs, $html, "Variant {$variant} label missing.");
    assertContains('<button type="submit"', $html, "Variant {$variant} should render a submit button.");
    assertNotContains('<style', $html, 'Button markup must not embed the stylesheet.');
    assertNotContains('c2pa', $html, 'Inlined esso must not include the C2PA manifest.');
    assertContains('d="M1.787 36c', $html, "Variant {$variant} did not use the official esso path.");
    assertContains('width="20"', $html, "Variant {$variant} esso size.");
}

$auto = SignInButton::html('https://example.test/seznam', null, 'pill', true, [
    'class' => 'w-full',
    'wire:click' => 'start',
    'data-provider' => 'seznam',
], $labelCs);
assertContains('szn-btn--auto', $auto, 'Null variant should follow the config default auto.');
assertContains('szn-btn--pill', $auto, 'Pill shape missing.');
assertContains('szn-btn--block', $auto, 'Block modifier missing.');
assertContains('class="szn-btn szn-btn--auto szn-btn--pill szn-btn--block w-full"', $auto, 'Classes were not merged onto the root.');
assertContains('href="https://example.test/seznam"', $auto, 'Href missing.');
assertContains('<a ', $auto, 'Href should render an anchor.');
assertNotContains('<button', $auto, 'Href must not render a button.');
assertContains('wire:click="start"', $auto, 'wire:click was not forwarded.');
assertContains('data-provider="seznam"', $auto, 'data attribute was not forwarded.');
assertContains('szn-esso--for-light', $auto, 'Auto variant needs the light esso.');
assertContains('szn-esso--for-dark', $auto, 'Auto variant needs the dark esso.');
assertContains('fill="#C00"', $auto, 'Auto light esso must be the red file.');
assertContains('fill="#FFF"', $auto, 'Auto dark esso must be the white file.');

$typed = SignInButton::html(null, 'red', 'rect', false, ['type' => 'button'], $labelCs);
assertContains('<button type="button"', $typed, 'Explicit button type should win.');

$quoted = SignInButton::html(null, 'red', 'rect', false, ['data-label' => 'a"b'], $labelCs);
assertContains('data-label="a&quot;b"', $quoted, 'Attribute values must be escaped.');

try {
    SignInButton::html(null, 'blue', 'rect', false, [], $labelCs);
    fail('Unknown variant should throw.');
} catch (InvalidArgumentException) {
}

try {
    SignInButton::html(null, 'red', 'round', false, [], $labelCs);
    fail('Unknown shape should throw.');
} catch (InvalidArgumentException) {
}

$icon = SignInButton::icon(null, ['class' => 'mark', 'data-icon' => 'seznam'], $labelCs);
assertContains('role="img"', $icon, 'Icon without href should be an image.');
assertContains('class="szn-icon mark"', $icon, 'Icon classes were not merged.');
assertContains('aria-label="'.$labelCs.'"', $icon, 'Icon aria-label.');
assertContains('width="20"', $icon, 'Icon esso size.');
assertContains('fill="#C00"', $icon, 'Icon must use the red esso.');
assertContains('data-icon="seznam"', $icon, 'Icon attributes were not forwarded.');

$iconLink = SignInButton::icon('https://example.test/icon', [], $labelEn);
assertContains('<a href="https://example.test/icon"', $iconLink, 'Icon href should render an anchor.');
assertContains('aria-label="'.$labelEn.'"', $iconLink, 'English icon label.');

$css = SignInButton::styles();
assertContains('.szn-btn', $css, 'Styles need the szn- prefix.');
assertContains('height: 40px', $css, 'Button height.');
assertContains('font-size: 14px', $css, 'Font size.');
assertContains('font-weight: 600', $css, 'Font weight.');
assertContains('line-height: 20px', $css, 'Line height.');
assertContains('gap: 10px', $css, 'Gap between esso and text.');
assertContains('padding: 0 12px', $css, 'Horizontal padding.');
assertContains('border-radius: 4px', $css, 'Rect radius.');
assertContains('border-radius: 20px', $css, 'Pill radius.');
assertContains(':hover', $css, 'Hover state missing.');
assertContains(':focus-visible', $css, 'Focus outline missing.');
assertContains('outline: 2px solid currentColor', $css, 'Focus outline width.');
assertContains('[data-theme=dark] .szn-btn--auto', $css, 'Dark selector should switch the auto variant.');
assertContains('width: 40px', $css, 'Icon box.');
assertNotContains('tailwind', strtolower($css), 'Styles must not use Tailwind.');

$GLOBALS['seznam_config']['seznam-button.dark_selector'] = '[data-theme=night]';
assertContains('[data-theme=night] .szn-btn--auto', SignInButton::styles(), 'Custom dark selector.');
$GLOBALS['seznam_config']['seznam-button.dark_selector'] = '[data-theme=dark]';
$GLOBALS['seznam_config']['seznam-button.variant'] = 'black';
assertContains('szn-btn--black', SignInButton::html(null, null, 'rect', false, [], $labelCs), 'Config variant should be the default.');
$GLOBALS['seznam_config']['seznam-button.variant'] = 'auto';

$reflection = new ReflectionClass(SocialiteSeznamDriverServiceProvider::class);
$declared = [];
foreach ($reflection->getMethods() as $method) {
    if ($method->getDeclaringClass()->getName() === SocialiteSeznamDriverServiceProvider::class) {
        $declared[] = $method->getName();
    }
}
assertTrue(in_array('packageBooted', $declared, true), 'Driver registration belongs in packageBooted().');
assertTrue(! in_array('boot', $declared, true), 'boot() must not override PackageServiceProvider::boot().');

$provider = $reflection->newInstanceWithoutConstructor();
$package = new Package();
$provider->configurePackage($package);
assertTrue($package->hasViews === true && $package->viewNamespace === 'seznam', 'Views namespace must be seznam.');
assertTrue($package->hasTranslations === true, 'Translations were not registered.');
assertTrue($package->configFileNames === ['seznam-button'], 'Config file seznam-button was not registered.');
assertTrue(SocialiteSeznamProvider::IDENTIFIER === 'seznam', 'Socialite driver identifier changed.');

$filesystem = new Filesystem();
$cache = sys_get_temp_dir().DIRECTORY_SEPARATOR.'seznam-button-'.getmypid();
$filesystem->makeDirectory($cache, 0777, true, true);
$compiler = new BladeCompiler($filesystem, $cache);
$resolver = new EngineResolver();
$resolver->register('blade', fn () => new CompilerEngine($compiler, $filesystem));
$finder = new FileViewFinder($filesystem, [dirname(__DIR__).'/resources/views']);
$finder->addNamespace('seznam', dirname(__DIR__).'/resources/views');
$factory = new Factory($resolver, $finder, new Dispatcher());

$rendered = $factory->file(dirname(__DIR__).'/tests/fixtures/two-buttons.blade.php', [
    'withClass' => new ComponentAttributeBag([
        'class' => 'w-full',
        'wire:click' => 'start',
        'data-provider' => 'seznam',
    ]),
    'plain' => new ComponentAttributeBag([]),
    'iconAttributes' => new ComponentAttributeBag(['data-icon' => 'seznam']),
])->render();

assertTrue(substr_count($rendered, '<style') === 1, 'Styles must be printed once for two buttons and an icon.');
assertContains('href="https://example.test/one"', $rendered, 'Blade button href.');
assertContains('wire:click="start"', $rendered, 'Blade did not forward wire:click.');
assertContains('data-provider="seznam"', $rendered, 'Blade did not forward data attributes.');
assertContains('class="szn-btn szn-btn--red szn-btn--rect w-full"', $rendered, 'Blade class merge.');
assertContains('<button type="submit"', $rendered, 'Blade button without href.');
assertContains('szn-btn--pill', $rendered, 'Blade pill shape.');
assertContains('szn-btn--block', $rendered, 'Blade block modifier.');
assertContains($labelCs, $rendered, 'Blade Czech label.');
assertContains('aria-label="'.$labelCs.'"', $rendered, 'Blade icon label.');
assertContains('data-icon="seznam"', $rendered, 'Blade icon attributes.');
assertContains('[data-theme=dark] .szn-btn--auto', $rendered, 'Blade stylesheet dark selector.');

$GLOBALS['seznam_locale'] = 'en';
$english = $factory->make('seznam::components.button', [
    'href' => null,
    'variant' => null,
    'shape' => 'rect',
    'block' => false,
    'attributes' => new ComponentAttributeBag([]),
])->render();
assertContains($labelEn, $english, 'English button label.');
assertContains('szn-btn--auto', $english, 'Default blade variant is auto.');
assertContains('<button type="submit"', $english, 'Button without href is a submit button.');

$filesystem->deleteDirectory($cache);

fwrite(STDOUT, "Seznam button tests passed.\n");

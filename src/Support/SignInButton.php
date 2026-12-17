<?php

namespace Sloukapetr\SocialiteSeznamDriver\Support;

use InvalidArgumentException;

class SignInButton
{
    /**
     * @var list<string>
     */
    public const VARIANTS = [
        'red',
        'outline-red',
        'black',
        'outline-black',
        'white-red',
        'white-black',
        'auto',
    ];

    /**
     * @var list<string>
     */
    public const SHAPES = ['rect', 'pill'];

    /**
     * Esso file for a fixed variant. `auto` switches files in CSS.
     *
     * @var array<string, string>
     */
    private const ESSO = [
        'red' => 'white',
        'outline-red' => 'red',
        'black' => 'white',
        'outline-black' => 'black',
        'white-red' => 'red',
        'white-black' => 'black',
    ];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function html(
        ?string $href,
        ?string $variant,
        string $shape,
        bool $block,
        array $attributes,
        string $label,
    ): string {
        $variant = self::resolveVariant($variant);
        self::assertShape($shape);

        $class = self::classes([
            'szn-btn',
            'szn-btn--'.$variant,
            'szn-btn--'.$shape,
            $block ? 'szn-btn--block' : null,
            self::userClass($attributes),
        ]);

        unset($attributes['class'], $attributes['href']);

        $inner = self::essos($variant).'<span class="szn-btn__text">'.self::escape($label).'</span>';

        if (is_string($href) && $href !== '') {
            unset($attributes['type']);

            return '<a href="'.self::escape($href).'" class="'.self::escape($class).'"'.self::attributes($attributes).'>'.$inner.'</a>';
        }

        $type = isset($attributes['type']) ? (string) $attributes['type'] : 'submit';
        unset($attributes['type']);

        return '<button type="'.self::escape($type).'" class="'.self::escape($class).'"'.self::attributes($attributes).'>'.$inner.'</button>';
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function icon(?string $href, array $attributes, string $label): string
    {
        $class = self::classes([
            'szn-icon',
            self::userClass($attributes),
        ]);

        unset($attributes['class'], $attributes['href'], $attributes['aria-label']);

        $inner = '<span class="szn-esso">'.Esso::inline('red', 20).'</span>';
        $labelAttribute = ' aria-label="'.self::escape($label).'"';

        if (is_string($href) && $href !== '') {
            unset($attributes['type']);

            return '<a href="'.self::escape($href).'" class="'.self::escape($class).'"'.$labelAttribute.self::attributes($attributes).'>'.$inner.'</a>';
        }

        return '<span role="img" class="'.self::escape($class).'"'.$labelAttribute.self::attributes($attributes).'>'.$inner.'</span>';
    }

    public static function styles(): string
    {
        $selector = self::darkSelector();

        $css = <<<'CSS'
.szn-btn {
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    height: 40px;
    margin: 0;
    padding: 0 12px;
    border: 1px solid transparent;
    border-radius: 4px;
    background: transparent;
    color: inherit;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    line-height: 20px;
    letter-spacing: normal;
    text-decoration: none;
    white-space: nowrap;
    vertical-align: middle;
    cursor: pointer;
    appearance: none;
}
.szn-btn:focus {
    outline: none;
}
.szn-btn:focus-visible,
.szn-icon:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}
.szn-btn--pill {
    border-radius: 20px;
}
.szn-btn--block {
    display: flex;
    width: 100%;
}
.szn-btn__text {
    display: block;
}
.szn-esso {
    display: inline-flex;
    flex: 0 0 20px;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
}
.szn-esso svg {
    display: block;
    width: 20px;
    height: 20px;
}
.szn-btn--red {
    background: #CC0000;
    border-color: #CC0000;
    color: #FFFFFF;
}
.szn-btn--red:hover {
    background: #B80000;
    border-color: #B80000;
}
.szn-btn--outline-red,
.szn-btn--auto {
    background: #FFFFFF;
    border-color: #CC0000;
    color: #CC0000;
}
.szn-btn--outline-red:hover,
.szn-btn--auto:hover {
    background: #F3F3F3;
}
.szn-btn--black {
    background: #000000;
    border-color: #000000;
    color: #FFFFFF;
}
.szn-btn--black:hover {
    background: #000000;
    border-color: #000000;
}
.szn-btn--outline-black {
    background: #FFFFFF;
    border-color: #000000;
    color: #000000;
}
.szn-btn--outline-black:hover {
    background: #F3F3F3;
}
.szn-btn--white-red {
    background: #FFFFFF;
    border-color: transparent;
    color: #CC0000;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.16), 0 1px 3px rgba(0, 0, 0, 0.10);
}
.szn-btn--white-red:hover {
    background: #F3F3F3;
}
.szn-btn--white-black {
    background: #FFFFFF;
    border-color: transparent;
    color: #000000;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.16), 0 1px 3px rgba(0, 0, 0, 0.10);
}
.szn-btn--white-black:hover {
    background: #F3F3F3;
}
.szn-btn--auto .szn-esso--for-dark {
    display: none;
}
__DARK__ .szn-btn--auto {
    background: #CC0000;
    border-color: #CC0000;
    color: #FFFFFF;
}
__DARK__ .szn-btn--auto:hover {
    background: #B80000;
    border-color: #B80000;
}
__DARK__ .szn-btn--auto .szn-esso--for-light {
    display: none;
}
__DARK__ .szn-btn--auto .szn-esso--for-dark {
    display: inline-flex;
}
.szn-icon {
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    padding: 0;
    border: 0;
    background: transparent;
    color: inherit;
    text-decoration: none;
    vertical-align: middle;
}
.szn-icon:focus {
    outline: none;
}
CSS;

        return str_replace('__DARK__', $selector, $css);
    }

    private static function resolveVariant(?string $variant): string
    {
        if ($variant === null || $variant === '') {
            $variant = 'auto';

            if (function_exists('config')) {
                $configured = config('seznam-button.variant', 'auto');

                if (is_string($configured) && $configured !== '') {
                    $variant = $configured;
                }
            }
        }

        if (! in_array($variant, self::VARIANTS, true)) {
            throw new InvalidArgumentException("Unknown Seznam button variant [{$variant}].");
        }

        return $variant;
    }

    private static function assertShape(string $shape): void
    {
        if (! in_array($shape, self::SHAPES, true)) {
            throw new InvalidArgumentException("Unknown Seznam button shape [{$shape}].");
        }
    }

    private static function essos(string $variant): string
    {
        if ($variant === 'auto') {
            return '<span class="szn-esso szn-esso--for-light">'.Esso::inline('red', 20).'</span>'
                .'<span class="szn-esso szn-esso--for-dark">'.Esso::inline('white', 20).'</span>';
        }

        return '<span class="szn-esso">'.Esso::inline(self::ESSO[$variant], 20).'</span>';
    }

    private static function darkSelector(): string
    {
        $selector = '[data-theme=dark]';

        if (function_exists('config')) {
            $configured = config('seznam-button.dark_selector', $selector);

            if (is_string($configured) && self::isSafeSelector($configured)) {
                $selector = $configured;
            }
        }

        return $selector;
    }

    private static function isSafeSelector(string $selector): bool
    {
        if ($selector === '' || strlen($selector) > 200) {
            return false;
        }

        return preg_match('/[<>{}\\\\]|\/\*|\*\//', $selector) !== 1;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private static function userClass(array $attributes): ?string
    {
        if (! isset($attributes['class'])) {
            return null;
        }

        $class = $attributes['class'];

        if (is_array($class)) {
            $class = implode(' ', array_map(strval(...), $class));
        }

        $class = trim((string) $class);

        return $class === '' ? null : $class;
    }

    /**
     * @param  list<string|null>  $parts
     */
    private static function classes(array $parts): string
    {
        return implode(' ', array_values(array_filter($parts, fn (?string $part): bool => $part !== null && $part !== '')));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private static function attributes(array $attributes): string
    {
        $html = '';

        foreach ($attributes as $name => $value) {
            if (! is_string($name) || preg_match('/^[@a-zA-Z_:][-a-zA-Z0-9_:.\@]*$/', $name) !== 1) {
                continue;
            }

            if ($value === null || $value === false) {
                continue;
            }

            if ($value === true) {
                $html .= ' '.self::escape($name);

                continue;
            }

            if (is_array($value)) {
                $value = implode(' ', array_map(strval(...), $value));
            }

            $html .= ' '.self::escape($name).'="'.self::escape((string) $value).'"';
        }

        return $html;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

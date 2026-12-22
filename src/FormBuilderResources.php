<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder;

use RuntimeException;

/**
 * Static files shipped in resources/: the form stylesheet (built on the gouveatech/ui and design system
 * layers) and the optional ES modules. Serve them as external files, never inline, to keep a strict CSP.
 */
final class FormBuilderResources
{
    /** Logical module name => path relative to resources/. */
    public const MODULES = [
        'form' => 'js/form.mjs',
        'mask' => 'js/mask.mjs',
        'repeater' => 'js/repeater.mjs',
    ];

    public const STYLESHEET = 'css/gouveatech-form-builder.css';

    private function __construct()
    {
    }

    public static function root(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'resources';
    }

    public static function stylesheetPath(): string
    {
        return self::root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::STYLESHEET);
    }

    public static function modulePath(string $module): string
    {
        $relative = self::MODULES[$module] ?? throw new RuntimeException('Unknown form builder module.');

        return self::root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    /** The form stylesheet contents, for applications that do not use gouveatech/assets. */
    public static function stylesheet(): string
    {
        $css = file_get_contents(self::stylesheetPath());
        if ($css === false) {
            throw new RuntimeException('The form builder stylesheet is unreadable.');
        }

        return $css;
    }
}
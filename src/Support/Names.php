<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Support;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * Naming rules shared by forms, fields and repeaters.
 *
 * Field names are also HTML control names and element-id fragments, so they are restricted to lowercase ASCII:
 * no dots (paths), brackets (PHP arrays), leading underscore (reserved protocol fields) or uppercase letters.
 *
 * @internal
 */
final class Names
{
    public const FORM_PATTERN = '/\A[a-z][a-z0-9-]{0,47}\z/D';
    public const FIELD_PATTERN = '/\A[a-z][a-z0-9_]{0,63}\z/D';
    public const ACTION_PATTERN = '/\A[a-z][a-z0-9_-]{0,31}\z/D';

    /** Protocol fields written by the renderer and read by the processor; never usable as field names. */
    public const FORM_FIELD = '_fb';
    public const TOKEN_FIELD = '_token';
    public const METHOD_FIELD = '_method';
    public const SUBMIT_FIELD = '_fb_submit';
    public const ACTION_FIELD = '_fb_action';

    private function __construct()
    {
    }

    public static function assertForm(string $name): void
    {
        if (preg_match(self::FORM_PATTERN, $name) !== 1) {
            throw new InvalidDefinitionException('Form names must be 1-48 lowercase letters, digits or "-", starting with a letter.');
        }
    }

    public static function assertField(string $name): void
    {
        if (preg_match(self::FIELD_PATTERN, $name) !== 1) {
            throw new InvalidDefinitionException('Field names must be 1-64 lowercase letters, digits or "_", starting with a letter: "' . self::describe($name) . '".');
        }
    }

    public static function assertAction(string $name): void
    {
        if (preg_match(self::ACTION_PATTERN, $name) !== 1) {
            throw new InvalidDefinitionException('Action names must be 1-32 lowercase letters, digits, "-" or "_", starting with a letter.');
        }
    }

    /** Element id of a field path ("contatos.0.email" -> "fb-cliente-contatos-0-email"). */
    public static function elementId(string $form, string $path): string
    {
        return 'fb-' . $form . '-' . str_replace('.', '-', $path);
    }

    /** HTML control name of a path ("contatos.0.email" -> "contatos[0][email]"). */
    public static function controlName(string $path): string
    {
        $parts = explode('.', $path);
        $name = array_shift($parts);
        foreach ($parts as $part) {
            $name .= '[' . $part . ']';
        }

        return $name;
    }

    /** Path pattern used for access decisions and messages ("contatos.0.email" -> "contatos.*.email"). */
    public static function pattern(string $path): string
    {
        return (string) preg_replace('/(?<=\.|^)[0-9]+(?=\.|$)/', '*', $path);
    }

    public static function describe(string $value): string
    {
        return preg_match('/\A[\x20-\x7e]{0,64}\z/D', $value) === 1 ? $value : '(invalid name)';
    }
}

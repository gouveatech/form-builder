<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Definition;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\Ui\Html\UrlPolicy;

/**
 * A button of the form footer: a submit button (its name is reported by SubmissionResult::action()) or a link
 * that leaves the form (cancel, back). Links are checked by the gouveatech/ui URL policy.
 */
final class Action
{
    public const SUBMIT = 'submit';
    public const LINK = 'link';

    private function __construct(
        public readonly string $kind,
        public readonly string $name,
        public readonly Text $label,
        public readonly bool $primary,
        public readonly ?string $href,
    ) {
    }

    /** Primary submit button. */
    public static function submit(string $name, string|Text $label): self
    {
        Names::assertAction($name);

        return new self(self::SUBMIT, $name, Text::from($label), true, null);
    }

    /** Secondary submit button (save draft, save and continue...). */
    public static function secondary(string $name, string|Text $label): self
    {
        Names::assertAction($name);

        return new self(self::SUBMIT, $name, Text::from($label), false, null);
    }

    /** A link styled as a secondary button, such as "Cancel". */
    public static function link(string $name, string|Text $label, string $href): self
    {
        Names::assertAction($name);
        if (!UrlPolicy::isAllowed($href)) {
            throw new InvalidDefinitionException('The action link URL is not allowed by the gouveatech/ui URL policy.');
        }

        return new self(self::LINK, $name, Text::from($label), false, $href);
    }

    public function isSubmit(): bool
    {
        return $this->kind === self::SUBMIT;
    }
}
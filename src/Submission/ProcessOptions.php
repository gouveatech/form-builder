<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Security\FieldAccess;
use GouveaTech\FormBuilder\Security\FieldAccessInterface;

/** Per-request options of FormProcessor::process(). Immutable. */
final class ProcessOptions
{
    /**
     * @param array<mixed> $initial
     * @param array<string, string|array<string, string>> $validatorMessages
     */
    private function __construct(
        public readonly string $locale,
        public readonly FieldAccessInterface $access,
        public readonly array $initial,
        public readonly array $validatorMessages,
    ) {
        if (preg_match('/\A[a-z]{2,3}(?:[_-][A-Za-z0-9]{2,8}){0,2}\z/D', $locale) !== 1) {
            throw new InvalidDefinitionException('Locales look like "en" or "pt_BR".');
        }
    }

    public static function defaults(): self
    {
        return new self('en', FieldAccess::allowAll(), [], []);
    }

    public function withLocale(string $locale): self
    {
        return new self($locale, $this->access, $this->initial, $this->validatorMessages);
    }

    public function withFieldAccess(FieldAccessInterface $access): self
    {
        return new self($this->locale, $access, $this->initial, $this->validatorMessages);
    }

    /**
     * Current application data, used for read-only and disabled fields (and conditions depending on them)
     * because their submitted values are ignored.
     *
     * @param array<mixed> $initial
     */
    public function withInitialData(array $initial): self
    {
        return new self($this->locale, $this->access, $initial, $this->validatorMessages);
    }

    /**
     * Messages handed to gouveatech/validator (for example the catalog of gouveatech/i18n's ValidatorMessages).
     *
     * @param array<mixed> $messages rule => message, or field path => (rule => message)
     */
    public function withValidatorMessages(array $messages): self
    {
        $checked = [];
        foreach ($messages as $key => $message) {
            if (is_string($message)) {
                $checked[(string) $key] = $message;
                continue;
            }
            if (!is_array($message)) {
                throw new InvalidDefinitionException('Validator messages are strings or arrays of rule => message.');
            }
            $field = [];
            foreach ($message as $rule => $text) {
                if (!is_string($text)) {
                    throw new InvalidDefinitionException('Validator messages are strings or arrays of rule => message.');
                }
                $field[(string) $rule] = $text;
            }
            $checked[(string) $key] = $field;
        }

        return new self($this->locale, $this->access, $this->initial, $checked);
    }
}
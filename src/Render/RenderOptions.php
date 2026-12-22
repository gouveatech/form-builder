<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Security\FieldAccess;
use GouveaTech\FormBuilder\Security\FieldAccessInterface;

/** Per-request options of FormRenderer. Immutable. */
final class RenderOptions
{
    private function __construct(
        public readonly string $locale,
        public readonly FieldAccessInterface $access,
        public readonly ?string $csrfToken,
        public readonly int $headingLevel,
        public readonly bool $header,
    ) {
        if (preg_match('/\A[a-z]{2,3}(?:[_-][A-Za-z0-9]{2,8}){0,2}\z/D', $locale) !== 1) {
            throw new InvalidDefinitionException('Locales look like "en" or "pt_BR".');
        }
        if ($headingLevel < 1 || $headingLevel > 6) {
            throw new InvalidDefinitionException('The form heading level is 1 to 6.');
        }
        if ($csrfToken !== null && preg_match('/\A[\x21-\x7e]{16,512}\z/D', $csrfToken) !== 1) {
            throw new InvalidDefinitionException('The CSRF token must be the printable token issued by CsrfProtector::issueToken().');
        }
    }

    public static function defaults(): self
    {
        return new self('en', FieldAccess::allowAll(), null, 2, true);
    }

    public function withLocale(string $locale): self
    {
        return new self($locale, $this->access, $this->csrfToken, $this->headingLevel, $this->header);
    }

    /** Use the same FieldAccessInterface as the processor, so what is shown is what is accepted. */
    public function withFieldAccess(FieldAccessInterface $access): self
    {
        return new self($this->locale, $access, $this->csrfToken, $this->headingLevel, $this->header);
    }

    /** Token from CsrfProtector::issueToken(); required by forms that change state. */
    public function withCsrfToken(string $token): self
    {
        return new self($this->locale, $this->access, $token, $this->headingLevel, $this->header);
    }

    /** Heading level of the form title (sections use the levels below it). */
    public function withHeadingLevel(int $level): self
    {
        return new self($this->locale, $this->access, $this->csrfToken, $level, $this->header);
    }

    /** Leave out the title and description (a card or dialog already shows them). */
    public function withoutHeader(): self
    {
        return new self($this->locale, $this->access, $this->csrfToken, $this->headingLevel, false);
    }
}
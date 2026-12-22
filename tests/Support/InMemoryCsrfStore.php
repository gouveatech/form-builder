<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Support;

use GouveaTech\Security\Csrf\CsrfTokenStoreInterface;

/** CSRF token store for tests: one per test, nothing shared. */
final class InMemoryCsrfStore implements CsrfTokenStoreInterface
{
    /** @var array<string, int> */
    private array $tokens = [];

    public function all(): array
    {
        return $this->tokens;
    }

    public function add(string $token, int $expiresAt, int $now, int $maximum): void
    {
        foreach ($this->tokens as $stored => $expiry) {
            if ($expiry <= $now) {
                unset($this->tokens[$stored]);
            }
        }
        $this->tokens[$token] = $expiresAt;
        while (count($this->tokens) > $maximum) {
            array_shift($this->tokens);
        }
    }

    public function clear(): void
    {
        $this->tokens = [];
    }
}
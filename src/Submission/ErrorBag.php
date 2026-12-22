<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Errors of a submission by concrete field path, in form order. Errors of the whole form (cross-field
 * validators without a field) use the path "". Immutable.
 *
 * @implements IteratorAggregate<int, FieldError>
 */
final class ErrorBag implements Countable, IteratorAggregate
{
    /** @param array<string, list<FieldError>> $errors */
    private function __construct(private readonly array $errors)
    {
    }

    public static function none(): self
    {
        return new self([]);
    }

    public function with(FieldError $error): self
    {
        $errors = $this->errors;
        $errors[$error->path][] = $error;

        return new self($errors);
    }

    public function has(string $path): bool
    {
        return isset($this->errors[$path]);
    }

    public function first(string $path): ?FieldError
    {
        return $this->errors[$path][0] ?? null;
    }

    /** @return list<FieldError> */
    public function for(string $path): array
    {
        return $this->errors[$path] ?? [];
    }

    /** @return array<string, list<FieldError>> */
    public function all(): array
    {
        return $this->errors;
    }

    /** @return array<string, list<string>> path => messages, handy for JSON responses */
    public function messages(): array
    {
        $messages = [];
        foreach ($this->errors as $path => $list) {
            $messages[$path] = array_map(static fn (FieldError $e): string => $e->message, $list);
        }

        return $messages;
    }

    /**
     * First error of each path, for the error summary.
     *
     * @return list<FieldError>
     */
    public function firsts(): array
    {
        $firsts = [];
        foreach ($this->errors as $list) {
            $firsts[] = $list[0];
        }

        return $firsts;
    }

    public function isEmpty(): bool
    {
        return $this->errors === [];
    }

    public function count(): int
    {
        return count($this->errors);
    }

    public function getIterator(): Traversable
    {
        $all = [];
        foreach ($this->errors as $list) {
            foreach ($list as $error) {
                $all[] = $error;
            }
        }

        return new ArrayIterator($all);
    }
}
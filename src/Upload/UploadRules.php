<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Upload;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Http\UploadedFile;

/**
 * What a file field accepts: an explicit list of content types, a maximum size and, for several files, a maximum
 * count. There is no "any type" default: every file field declares what it accepts.
 */
final class UploadRules
{
    public const SAMPLE_BYTES = 8192;

    /** @param list<FileType> $types */
    private function __construct(
        public readonly array $types,
        public readonly int $maxBytes,
        public readonly int $maxFiles,
    ) {
    }

    public static function accept(FileType ...$types): self
    {
        if ($types === []) {
            throw new InvalidDefinitionException('Declare at least one accepted file type.');
        }
        $ids = [];
        foreach ($types as $type) {
            if (isset($ids[$type->id])) {
                throw new InvalidDefinitionException('A file type is listed twice.');
            }
            $ids[$type->id] = true;
        }

        return new self(array_values($types), 5_000_000, 5);
    }

    public function maxBytes(int $bytes): self
    {
        if ($bytes < 1 || $bytes > 2_147_483_647) {
            throw new InvalidDefinitionException('The maximum file size is between 1 byte and 2 GiB.');
        }

        return new self($this->types, $bytes, $this->maxFiles);
    }

    public function maxFiles(int $files): self
    {
        if ($files < 1 || $files > 100) {
            throw new InvalidDefinitionException('Between 1 and 100 files.');
        }

        return new self($this->types, $this->maxBytes, $files);
    }

    /**
     * The accepted type of a received file: its content has the type's signature and its client extension is one
     * of the type's extensions. Null when no accepted type qualifies.
     */
    public function detect(UploadedFile $file): ?FileType
    {
        $head = $file->head(self::SAMPLE_BYTES);
        $extension = $file->clientExtension();
        foreach ($this->types as $type) {
            if (in_array($extension, $type->extensions, true) && $type->matches($head)) {
                return $type;
            }
        }

        return null;
    }

    public function acceptAttribute(): string
    {
        return implode(',', array_map(static fn (FileType $type): string => $type->acceptTokens(), $this->types));
    }

    /** Human description of the accepted types ("PDF, PNG"). */
    public function typeNames(): string
    {
        return implode(', ', array_map(static fn (FileType $type): string => strtoupper($type->extensions[0]), $this->types));
    }

    /** Human size ("5 MB", "500 KB"), decimal units. */
    public function sizeLabel(): string
    {
        if ($this->maxBytes >= 1_000_000) {
            $tenths = intdiv($this->maxBytes, 100_000);

            return intdiv($tenths, 10) . ($tenths % 10 === 0 ? '' : '.' . $tenths % 10) . ' MB';
        }
        if ($this->maxBytes >= 1000) {
            return (string) intdiv($this->maxBytes, 1000) . ' KB';
        }

        return $this->maxBytes . ' B';
    }
}

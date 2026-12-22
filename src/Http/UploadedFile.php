<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Http;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Upload\FileType;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * A file received in a request. Nothing here is persisted: the application decides where the content goes
 * (gouveatech/storage, a database...) after the submission is valid.
 *
 * The client file name and media type are untrusted hints. The size is measured on the received content, and the
 * type accepted by a file field is the one detected from the content (detectedType()).
 */
final class UploadedFile
{
    private function __construct(
        private readonly int $error,
        private readonly int $size,
        private readonly string $clientName,
        private readonly string $clientMediaType,
        private readonly ?string $path,
        private readonly ?UploadedFileInterface $psr,
        private readonly ?FileType $detected = null,
    ) {
    }

    /**
     * A file uploaded through the PHP SAPI ($_FILES). The temporary path must be a genuine upload
     * (is_uploaded_file()), otherwise the file is treated as a failed upload: a spoofed path is never read.
     */
    public static function fromSapi(int $error, string $tmpName, string $clientName, string $clientMediaType): self
    {
        if ($error === UPLOAD_ERR_OK && ($tmpName === '' || !is_uploaded_file($tmpName))) {
            $error = UPLOAD_ERR_NO_TMP_DIR;
        }
        $size = $error === UPLOAD_ERR_OK ? (int) filesize($tmpName) : 0;

        return new self($error, $size, self::cleanName($clientName), self::cleanMediaType($clientMediaType), $error === UPLOAD_ERR_OK ? $tmpName : null, null);
    }

    /**
     * A file the application already holds on disk, e.g. in tests or after its own upload handling. The path is
     * trusted by the caller; it is never derived from request data by this library.
     */
    public static function fromTrustedPath(string $path, string $clientName, string $clientMediaType = 'application/octet-stream'): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidDefinitionException('The trusted upload path is not a readable file.');
        }

        return new self(UPLOAD_ERR_OK, (int) filesize($path), self::cleanName($clientName), self::cleanMediaType($clientMediaType), $path, null);
    }

    /** A failed or missing upload with its UPLOAD_ERR_* code. */
    public static function failed(int $error, string $clientName = ''): self
    {
        return new self($error === UPLOAD_ERR_OK ? UPLOAD_ERR_NO_FILE : $error, 0, self::cleanName($clientName), '', null, null);
    }

    /**
     * A PSR-7 uploaded file; its size is measured on the stream, not on the client claim. A non-seekable stream is
     * refused because content-type inspection must not consume bytes that the application will later store.
     */
    public static function fromPsr(UploadedFileInterface $file): self
    {
        $error = $file->getError();
        $size = 0;
        if ($error === UPLOAD_ERR_OK) {
            try {
                $stream = $file->getStream();
                if (!$stream->isSeekable()) {
                    $error = UPLOAD_ERR_CANT_WRITE;
                } else {
                    $size = $stream->getSize() ?? self::measure($stream);
                }
            } catch (\RuntimeException) {
                $error = UPLOAD_ERR_CANT_WRITE;
            }
        }

        return new self($error, $size, self::cleanName((string) $file->getClientFilename()), self::cleanMediaType((string) $file->getClientMediaType()), null, $error === UPLOAD_ERR_OK ? $file : null);
    }

    public function error(): int
    {
        return $this->error;
    }

    public function isOk(): bool
    {
        return $this->error === UPLOAD_ERR_OK;
    }

    public function isMissing(): bool
    {
        return $this->error === UPLOAD_ERR_NO_FILE;
    }

    /** Bytes of the received content. */
    public function size(): int
    {
        return $this->size;
    }

    /** Client file name reduced to a safe base name (no path, no control characters). Untrusted. */
    public function clientName(): string
    {
        return $this->clientName;
    }

    /** Lowercase extension of the client name, without the dot, or "". Untrusted. */
    public function clientExtension(): string
    {
        $dot = strrpos($this->clientName, '.');

        return $dot === false ? '' : strtolower(substr($this->clientName, $dot + 1));
    }

    /** Media type claimed by the client. Untrusted: never used to accept a file. */
    public function clientMediaType(): string
    {
        return $this->clientMediaType;
    }

    /** Type detected from the content by the field that accepted the file, or null before validation. */
    public function detectedType(): ?FileType
    {
        return $this->detected;
    }

    public function withDetectedType(FileType $type): self
    {
        return new self($this->error, $this->size, $this->clientName, $this->clientMediaType, $this->path, $this->psr, $type);
    }

    /** Local path of the content when the file is on disk (SAPI or trusted path), or null for PSR-7 streams. */
    public function path(): ?string
    {
        return $this->path;
    }

    /** The original PSR-7 object, to move it with the application's storage. */
    public function psrFile(): ?UploadedFileInterface
    {
        return $this->psr;
    }

    /** At most $bytes from the start of the content ("" when unreadable). */
    public function head(int $bytes): string
    {
        if (!$this->isOk() || $bytes < 1) {
            return '';
        }
        if ($this->path !== null) {
            $handle = @fopen($this->path, 'rb');
            if ($handle === false) {
                return '';
            }
            $data = fread($handle, $bytes);
            fclose($handle);

            return $data === false ? '' : $data;
        }
        if ($this->psr !== null) {
            try {
                $stream = $this->psr->getStream();
                if (!$stream->isSeekable()) {
                    return '';
                }
                $stream->rewind();
                $data = $stream->read($bytes);
                $stream->rewind();

                return $data;
            } catch (\RuntimeException) {
                return '';
            }
        }

        return '';
    }

    private static function measure(StreamInterface $stream): int
    {
        if (!$stream->isSeekable()) {
            throw new \RuntimeException('The upload size cannot be measured.');
        }
        $stream->rewind();
        $size = 0;
        while (!$stream->eof()) {
            $size += strlen($stream->read(65536));
        }
        $stream->rewind();

        return $size;
    }

    private static function cleanName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = (string) preg_replace('/[\x00-\x1f\x7f]+/', '', $name);
        if (preg_match('//u', $name) !== 1) {
            $name = (string) preg_replace('/[\x80-\xff]+/', '', $name);
        }

        return substr($name, 0, 255);
    }

    private static function cleanMediaType(string $type): string
    {
        return preg_match('/\A[a-z0-9!#$&^_.+-]{1,64}\/[a-z0-9!#$&^_.+-]{1,64}\z/iD', $type) === 1 ? strtolower($type) : '';
    }
}

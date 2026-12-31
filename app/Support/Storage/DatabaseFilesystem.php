<?php

namespace App\Support\Storage;

use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use League\MimeTypeDetection\FinfoMimeTypeDetector;

/**
 * Files in the stored_files table. For servers without object storage: the queue worker that captures an image and the
 * web server that shows it often have separate disks, and a deployment may start with an empty one. They always share
 * the database. Meant for the app's own small images (at most 20 MB each); everything in it is private.
 */
final class DatabaseFilesystem implements FilesystemAdapter
{
    /** @param Closure(): ConnectionInterface $connection */
    public function __construct(private readonly Closure $connection) {}

    private function files(): Builder
    {
        return ($this->connection)()->table('stored_files');
    }

    private function inside(string $directory): Builder
    {
        $prefix = trim($directory, '/');

        return $prefix === '' ? $this->files() : $this->files()->whereRaw('starts_with(path, ?)', [$prefix.'/']);
    }

    public function fileExists(string $path): bool
    {
        return $this->files()->where('path', $path)->exists();
    }

    public function directoryExists(string $path): bool
    {
        return $this->inside($path)->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $mime = $config->get('mimetype') ?: (new FinfoMimeTypeDetector)->detectMimeType($path, $contents) ?: 'application/octet-stream';
        try {
            // Sent as base64 because a bound string must be valid text; stored as plain bytes.
            ($this->connection)()->statement(
                "insert into stored_files (path, mime, size, contents, updated_at) values (?, ?, ?, decode(?, 'base64'), now())
                 on conflict (path) do update set mime = excluded.mime, size = excluded.size, contents = excluded.contents, updated_at = excluded.updated_at",
                [$path, $mime, strlen($contents), base64_encode($contents)],
            );
        } catch (\PDOException) {
            // The exception's own message would put the whole file in the log.
            throw UnableToWriteFile::atLocation($path, 'the database refused it');
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $encoded = $this->files()->where('path', $path)->selectRaw("encode(contents, 'base64') as body")->value('body');

        return $encoded === null ? throw UnableToReadFile::fromLocation($path, 'no such file') : (string) base64_decode($encoded);
    }

    public function readStream(string $path)
    {
        $stream = tmpfile() ?: throw UnableToReadFile::fromLocation($path, 'no temporary file');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->files()->where('path', $path)->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $this->inside($path)->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Directories exist as soon as a file is in them.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        if ($visibility !== 'private') {
            throw UnableToSetVisibility::atLocation($path, 'files in the database are always private');
        }
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'private');
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_MIME_TYPE);
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_LAST_MODIFIED);
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_FILE_SIZE);
    }

    private function attributes(string $path, string $wanted): FileAttributes
    {
        $file = $this->files()->where('path', $path)->first(['path', 'mime', 'size', 'updated_at'])
            ?? throw UnableToRetrieveMetadata::create($path, $wanted, 'no such file');

        return $this->describe($file);
    }

    private function describe(object $file): FileAttributes
    {
        return new FileAttributes($file->path, (int) $file->size, 'private', (int) strtotime($file->updated_at), $file->mime);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $start = trim($path, '/') === '' ? 0 : strlen(trim($path, '/')) + 1;
        foreach ($this->inside($path)->orderBy('path')->get(['path', 'mime', 'size', 'updated_at']) as $file) {
            if ($deep || ! str_contains(substr($file->path, $start), '/')) {
                yield $this->describe($file);
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        if ($source !== $destination) {
            $this->delete($source);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $copied = ($this->connection)()->affectingStatement(
            'insert into stored_files (path, mime, size, contents, updated_at) select ?, mime, size, contents, now() from stored_files where path = ?
             on conflict (path) do update set mime = excluded.mime, size = excluded.size, contents = excluded.contents, updated_at = excluded.updated_at',
            [$destination, $source],
        );
        if ($copied === 0) {
            throw UnableToCopyFile::fromLocationTo($source, $destination);
        }
    }
}

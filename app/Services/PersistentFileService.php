<?php

namespace App\Services;

use App\Models\StoredFile;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class PersistentFileService
{
    /**
     * Store an uploaded file on the target Laravel disk and mirror its contents
     * into the `stored_files` table so files survive ephemeral container restarts.
     */
    public function store(UploadedFile $file, string $directory, string $disk = 'public', string $errorMessage = 'Không thể lưu tệp vào bộ nhớ.'): string
    {
        $path = $file->store($directory, $disk);

        if ($path === false) {
            throw new RuntimeException($errorMessage);
        }

        $binary = $this->readUploadedContents($file, $disk, $path);
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream';

        $this->persistBinary($disk, $path, $binary, $mimeType);

        return $path;
    }

    /**
     * Return the public URL for a stored path on the specified disk.
     */
    public function url(string $path, string $disk = 'public'): string
    {
        return Storage::disk($disk)->url($path);
    }

    /**
     * Persist raw bytes into the database-backed file mirror.
     */
    public function persistBinary(string $disk, string $path, string $binary, ?string $mimeType = null): void
    {
        $normalized = $this->normalizeRelativePath($path);
        if ($normalized === null || ! $this->hasStorageTable()) {
            return;
        }

        StoredFile::query()->updateOrCreate(
            [
                'disk' => $disk,
                'path' => $normalized,
            ],
            [
                'mime_type' => $mimeType ?: 'application/octet-stream',
                'size' => strlen($binary),
                'contents' => base64_encode($binary),
            ],
        );
    }

    /**
     * Remove a file from both the filesystem disk and the database mirror.
     */
    public function delete(?string $path, string $disk = 'public', string $warningMessage = 'Could not delete stored file.'): bool
    {
        $normalized = $path !== null ? $this->normalizeRelativePath($path) : null;
        if ($normalized === null) {
            return false;
        }

        $diskInstance = Storage::disk($disk);
        $deleted = true;

        if ($diskInstance->exists($normalized)) {
            $deleted = $diskInstance->delete($normalized);
            if (! $deleted) {
                Log::warning($warningMessage, ['disk' => $disk, 'path' => $normalized]);
            }
        }

        if ($this->hasStorageTable()) {
            StoredFile::query()
                ->where('disk', $disk)
                ->where('path', $normalized)
                ->delete();
        }

        return $deleted;
    }

    /**
     * Extract a managed `/storage/...` path from a stored URL and remove it when permitted.
     */
    public function deleteManagedUrl(
        ?string $url,
        string $allowedPathPattern,
        string $disk = 'public',
        string $warningMessage = 'Could not delete replaced file.',
    ): void {
        if ($url === null || $url === '') {
            return;
        }

        $parsedPath = parse_url($url, PHP_URL_PATH) ?? $url;
        $relativePath = ltrim((string) preg_replace('#^/storage/#', '', (string) $parsedPath), '/');

        if (! preg_match($allowedPathPattern, $relativePath)) {
            return;
        }

        $this->delete($relativePath, $disk, $warningMessage);
    }

    /**
     * Restore a missing local file from the database mirror when the container disk resets.
     */
    public function ensureAvailableOnDisk(?string $path, string $disk = 'local'): bool
    {
        $normalized = $path !== null ? $this->normalizeRelativePath($path) : null;
        if ($normalized === null) {
            return false;
        }

        $diskInstance = Storage::disk($disk);
        if ($diskInstance->exists($normalized)) {
            return true;
        }

        if (! $this->hasStorageTable()) {
            return false;
        }

        $record = StoredFile::query()
            ->where('disk', $disk)
            ->where('path', $normalized)
            ->first();

        if (! $record instanceof StoredFile) {
            return false;
        }

        $binary = base64_decode($record->contents, true);
        if ($binary === false) {
            return false;
        }

        try {
            return $diskInstance->put($normalized, $binary);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Serve a public `/storage/...` file from disk or restore it transparently from TiDB.
     */
    public function servePublicFile(string $path): Response|BinaryFileResponse
    {
        $normalized = $this->normalizeRelativePath($path);
        if ($normalized === null) {
            abort(404);
        }

        $basePath = realpath(storage_path('app/public'));
        $fullPath = $basePath !== false ? realpath($basePath.DIRECTORY_SEPARATOR.$normalized) : false;

        if (
            $basePath !== false
            && $fullPath !== false
            && str_starts_with($fullPath, $basePath.DIRECTORY_SEPARATOR)
            && is_file($fullPath)
        ) {
            return response()->file($fullPath, $this->publicHeaders());
        }

        $publicDisk = Storage::disk('public');
        if ($publicDisk->exists($normalized)) {
            $binary = $publicDisk->get($normalized);
            if (is_string($binary)) {
                $mimeType = $publicDisk->mimeType($normalized) ?: 'application/octet-stream';

                return response($binary, 200, $this->publicHeaders($mimeType));
            }
        }

        if (! $this->hasStorageTable()) {
            abort(404);
        }

        $record = StoredFile::query()
            ->where('disk', 'public')
            ->where('path', $normalized)
            ->first();

        if (! $record instanceof StoredFile) {
            abort(404);
        }

        $binary = base64_decode($record->contents, true);
        if ($binary === false) {
            abort(404);
        }

        try {
            // Re-hydrate warm container disk cache so subsequent requests serve directly from disk.
            $publicDisk->put($normalized, $binary);
        } catch (Throwable) {
            // Serving the response directly from DB remains safe even if disk cache write fails.
        }

        return response($binary, 200, $this->publicHeaders($record->mime_type));
    }

    private function readUploadedContents(UploadedFile $file, string $disk, string $path): string
    {
        $realPath = $file->getRealPath();
        if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
            $raw = file_get_contents($realPath);
            if (is_string($raw)) {
                return $raw;
            }
        }

        $contents = Storage::disk($disk)->get($path);
        if (! is_string($contents)) {
            throw new RuntimeException('Không thể đọc nội dung tệp vừa tải lên.');
        }

        return $contents;
    }

    private function normalizeRelativePath(string $path): ?string
    {
        $trimmed = ltrim(str_replace('\\', '/', $path), '/');

        if ($trimmed === '' || str_contains($trimmed, "\0")) {
            return null;
        }

        $segments = explode('/', $trimmed);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return implode('/', $segments);
    }

    private function hasStorageTable(): bool
    {
        return Schema::hasTable('stored_files');
    }

    /**
     * @return array<string, string>
     */
    private function publicHeaders(?string $mimeType = null): array
    {
        $headers = [
            'Cache-Control' => 'public, max-age=86400',
            'Access-Control-Allow-Origin' => '*',
        ];

        if (is_string($mimeType) && $mimeType !== '') {
            $headers['Content-Type'] = $mimeType;
        }

        return $headers;
    }
}

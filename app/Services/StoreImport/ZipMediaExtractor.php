<?php

declare(strict_types=1);

namespace App\Services\StoreImport;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use ZipArchive;

/**
 * Safely validates and extracts image archives for bulk store media imports,
 * enforcing zip-bomb limits, path-traversal guards, and real MIME checks.
 */
final class ZipMediaExtractor
{
    public const MAX_ZIP_BYTES = 52_428_800; // 50 MB

    public const MAX_ENTRIES = 300;

    public const MAX_IMAGE_BYTES = 5_242_880; // 5 MB

    public const MAX_TOTAL_UNCOMPRESSED_BYTES = 125_829_120; // 120 MB

    /** @var array<string, string> */
    public const ALLOWED_MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @return array{
     *     files: list<array{originalName: string, stem: string, extension: string, tempPath: string}>,
     *     skipped: list<array{file: string, reason: string}>
     * }
     */
    public function extractSafeImages(UploadedFile $zipFile, ?string $preferredFolder = null): array
    {
        $extension = strtolower($zipFile->getClientOriginalExtension());
        if ($extension !== 'zip') {
            throw new InvalidArgumentException('Only .zip archives are accepted.');
        }

        if ($zipFile->getSize() > self::MAX_ZIP_BYTES) {
            throw new InvalidArgumentException('ZIP archive exceeds the 50 MB size limit.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile->getRealPath()) !== true) {
            throw new InvalidArgumentException('Could not open the uploaded ZIP archive.');
        }

        $files = [];
        $skipped = [];
        $totalUncompressed = 0;

        try {
            $numFiles = $zip->numFiles;
            $otherFolder = match ($preferredFolder) {
                'products' => 'categories',
                'categories' => 'products',
                default => null,
            };

            $hasPreferredFolder = $this->hasFolderPrefix($zip, $numFiles, $preferredFolder);

            for ($i = 0; $i < $numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $entryName = $stat['name'];
                if ($entryName === '' || str_ends_with($entryName, '/')) {
                    continue;
                }

                if (str_contains($entryName, '__MACOSX/') || str_starts_with(basename($entryName), '.')) {
                    continue;
                }

                $normalizedEntry = ltrim(str_replace('\\', '/', $entryName), '/');
                if ($hasPreferredFolder && $otherFolder !== null && str_starts_with(strtolower($normalizedEntry), $otherFolder.'/')) {
                    continue;
                }

                if (str_contains($entryName, '..') || str_starts_with($entryName, '/') || str_starts_with($entryName, '\\')) {
                    $skipped[] = ['file' => basename($entryName), 'reason' => 'Unsafe archive path rejected.'];

                    continue;
                }

                if (count($files) >= self::MAX_ENTRIES) {
                    $skipped[] = ['file' => basename($entryName), 'reason' => 'Maximum limit of '.self::MAX_ENTRIES.' images per ZIP reached.'];

                    continue;
                }

                $baseName = basename($entryName);
                $entryExt = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
                if (! in_array($entryExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    if ($entryExt !== 'txt') {
                        $skipped[] = ['file' => $baseName, 'reason' => 'Unsupported file type (only PNG, JPEG, WebP allowed).'];
                    }

                    continue;
                }

                $uncompressedSize = $stat['size'];
                if ($uncompressedSize <= 0 || $uncompressedSize > self::MAX_IMAGE_BYTES) {
                    $skipped[] = ['file' => $baseName, 'reason' => 'Image size must be between 1 byte and 5 MB.'];

                    continue;
                }

                $totalUncompressed += $uncompressedSize;
                if ($totalUncompressed > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                    throw new InvalidArgumentException('Uncompressed archive contents exceed the 120 MB safety limit.');
                }

                $stream = $zip->getStream($entryName);
                if ($stream === false) {
                    $skipped[] = ['file' => $baseName, 'reason' => 'Could not read file from ZIP archive.'];

                    continue;
                }

                $tempPath = tempnam(sys_get_temp_dir(), 'tiqnia-zip-img-');
                if ($tempPath === false) {
                    fclose($stream);

                    continue;
                }

                $contents = stream_get_contents($stream, self::MAX_IMAGE_BYTES + 1);
                fclose($stream);

                if (! is_string($contents) || strlen($contents) > self::MAX_IMAGE_BYTES) {
                    @unlink($tempPath);
                    $skipped[] = ['file' => $baseName, 'reason' => 'Image exceeded 5 MB limit when extracted.'];

                    continue;
                }

                file_put_contents($tempPath, $contents);

                $imageInfo = @getimagesize($tempPath);
                $mime = is_array($imageInfo) ? strtolower($imageInfo['mime']) : '';

                if (! array_key_exists($mime, self::ALLOWED_MIME_TO_EXT)) {
                    @unlink($tempPath);
                    $skipped[] = ['file' => $baseName, 'reason' => 'File is not a valid PNG, JPEG, or WebP image.'];

                    continue;
                }

                $files[] = [
                    'originalName' => $baseName,
                    'stem' => pathinfo($baseName, PATHINFO_FILENAME),
                    'extension' => self::ALLOWED_MIME_TO_EXT[$mime],
                    'tempPath' => $tempPath,
                ];
            }
        } finally {
            $zip->close();
        }

        usort($files, static fn (array $a, array $b): int => strnatcasecmp($a['originalName'], $b['originalName']));

        return [
            'files' => $files,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  list<array{originalName: string, stem: string, extension: string, tempPath: string}>  $files
     */
    public function cleanupTempFiles(array $files): void
    {
        foreach ($files as $entry) {
            if (is_file($entry['tempPath'])) {
                @unlink($entry['tempPath']);
            }
        }
    }

    public function stagingDirectory(string $token): string
    {
        $safeToken = preg_replace('/[^a-zA-Z0-9-]/', '', $token) ?: 'session';

        return storage_path('app/private/zip-reviews/'.$safeToken);
    }

    public function pruneStaleStagingDirs(): void
    {
        $baseDir = storage_path('app/private/zip-reviews');
        if (! is_dir($baseDir)) {
            return;
        }

        $cutoff = time() - 7200;
        foreach (File::directories($baseDir) as $dir) {
            $mtime = @filemtime($dir);
            if ($mtime !== false && $mtime < $cutoff) {
                File::deleteDirectory($dir);
            }
        }
    }

    public function createPreviewDataUri(string $filePath): ?string
    {
        $raw = @file_get_contents($filePath);
        if (! is_string($raw) || $raw === '' || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return null;
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);

        $scale = min(120 / $srcW, 90 / $srcH, 1.0);
        $newW = max(1, (int) round($srcW * $scale));
        $newH = max(1, (int) round($srcH * $scale));

        $thumb = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($thumb, 255, 255, 255);
        if ($white !== false) {
            imagefill($thumb, 0, 0, $white);
        }
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

        ob_start();
        imagejpeg($thumb, null, 72);
        $bytes = (string) ob_get_clean();

        imagedestroy($thumb);
        imagedestroy($source);

        return $bytes !== '' ? 'data:image/jpeg;base64,'.base64_encode($bytes) : null;
    }

    public function safeFilename(string $base, string $extension): string
    {
        $clean = preg_replace('/[^a-z0-9-]+/i', '-', strtolower($base));
        $clean = trim((string) $clean, '-');

        return ($clean !== '' ? $clean : 'store-image').'.'.$extension;
    }

    public function extendExecutionTimeLimit(): void
    {
        $current = (int) ini_get('max_execution_time');
        if ($current > 0 && $current < 300 && function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
    }

    private function hasFolderPrefix(ZipArchive $zip, int $numFiles, ?string $preferredFolder): bool
    {
        if ($preferredFolder === null) {
            return false;
        }

        for ($i = 0; $i < $numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (! is_array($stat)) {
                continue;
            }

            $normPath = ltrim(str_replace('\\', '/', $stat['name']), '/');
            if (str_starts_with(strtolower($normPath), $preferredFolder.'/')) {
                return true;
            }
        }

        return false;
    }
}

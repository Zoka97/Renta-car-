<?php

namespace App\Support;

/**
 * Application log files, newest first. Covers both the "single" channel (laravel.log)
 * and the "daily" channel (laravel-YYYY-MM-DD.log), so monitoring works with either LOG_CHANNEL.
 */
class LogFiles
{
    /** @return list<string> */
    public static function recent(int $limit = 3): array
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        $files = array_values(array_filter($files, 'is_file'));
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a) ?: strcmp($b, $a));

        return array_slice($files, 0, $limit);
    }

    public static function latest(): ?string
    {
        return self::recent(1)[0] ?? null;
    }

    /** Last $bytes of a file. */
    public static function tailBytes(string $file, int $bytes): string
    {
        $size = (int) filesize($file);
        $fh = fopen($file, 'r');
        if (! $fh) {
            return '';
        }
        fseek($fh, max(0, $size - $bytes));
        $data = (string) stream_get_contents($fh);
        fclose($fh);

        return $data;
    }
}

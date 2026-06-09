<?php

namespace App\Shared\Support\Web;

use Illuminate\Support\Facades\File;

final class OperationalLogReader
{
    /**
     * @return list<string>
     */
    public function recentLines(int $maxLines = 250, int $maxFiles = 5): array
    {
        $lines = [];

        foreach ($this->logFiles($maxFiles) as $path) {
            $fileLines = file($path) ?: [];
            foreach (array_reverse($fileLines) as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }

                $lines[] = $trimmed;
                if (count($lines) >= $maxLines) {
                    return $lines;
                }
            }
        }

        return $lines;
    }

    public function logPathLabel(): string
    {
        return storage_path('logs/laravel*.log');
    }

    /**
     * @return list<string>
     */
    private function logFiles(int $maxFiles): array
    {
        $candidates = File::glob(storage_path('logs/laravel*.log')) ?: [];
        usort($candidates, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return array_values(array_filter(array_slice($candidates, 0, $maxFiles), fn (string $path): bool => File::exists($path)));
    }
}

<?php

namespace App\Shared\Application;

use Illuminate\Database\Eloquent\Model;

final class GenerateDocumentCode
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public function handle(string $modelClass, string $column, string $prefix): string
    {
        $dailyPrefix = $prefix.'-'.now()->format('Ymd').'-';
        $latestCode = $modelClass::query()
            ->where($column, 'like', $dailyPrefix.'%')
            ->orderByDesc($column)
            ->value($column);
        $sequence = $latestCode === null
            ? 1
            : ((int) substr((string) $latestCode, -4)) + 1;

        return sprintf('%s%04d', $dailyPrefix, $sequence);
    }
}
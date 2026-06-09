<?php

namespace App\Shared\Application;

use App\Models\OperationalEvent;
use Illuminate\Support\Facades\Context;

final class OperationalEventRecorder
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $event,
        array $context = [],
        string $level = 'INFO',
        ?string $message = null,
    ): void {
        OperationalEvent::query()->create([
            'event' => $event,
            'module' => str_contains($event, '.') ? explode('.', $event, 2)[0] : 'system',
            'level' => strtoupper($level),
            'actor' => $this->resolveActor($context),
            'message' => $message ?? $event,
            'request_id' => Context::get('request_id'),
            'context' => $context,
            'occurred_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolveActor(array $context): ?string
    {
        foreach (['email', 'user_email', 'user_id', 'created_by', 'reviewed_by', 'uploaded_by', 'closed_by', 'updated_by'] as $key) {
            if (! array_key_exists($key, $context) || $context[$key] === null || $context[$key] === '') {
                continue;
            }

            return (string) $context[$key];
        }

        return null;
    }
}

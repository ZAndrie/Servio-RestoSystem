<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SecurityLogger
{
    /**
     * Record a structured security/auth event to the dedicated security log channel.
     * Never pass plaintext passwords, bearer tokens, or secret keys in $context.
     *
     * @param  array<string, mixed>  $context
     */
    public static function record(string $event, ?Request $request = null, array $context = [], string $level = 'info'): void
    {
        $payload = array_merge([
            'event' => $event,
            'ip' => $request?->ip(),
            'method' => $request?->method(),
            'path' => $request?->path(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 160) : null,
        ], $context);

        $logger = Log::channel('security');

        match ($level) {
            'warning' => $logger->warning($event, $payload),
            'error' => $logger->error($event, $payload),
            default => $logger->info($event, $payload),
        };
    }
}

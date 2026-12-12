<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var list<string> */
    private array $redactedKeys = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        '_token', 'csrf_token', 'token', 'api_token', 'access_token', 'refresh_token',
        'secret', 'client_secret', 'server_key', 'signature_key', 'signature',
        'authorization', 'cookie', 'cookies', 'session', 'remember_token',
        'ktp', 'whatsapp', 'marriage', 'email',
        'visitor_name', 'user_name', 'ktp_name', 'message', 'history', 'session_id',
    ];

    public function up(): void
    {
        DB::table('activity_logs')->orderBy('id')->chunkById(500, function ($logs): void {
            foreach ($logs as $log) {
                $decoded = json_decode((string) $log->properties, true);

                if (! is_array($decoded)) {
                    continue;
                }

                $scrubbed = $this->scrub($decoded);

                if (
                    is_array($scrubbed['visitor'] ?? null)
                    && array_key_exists('name', $scrubbed['visitor'])
                ) {
                    $scrubbed['visitor']['name'] = '[REDACTED]';
                }

                if ($scrubbed === $decoded) {
                    continue;
                }

                $encoded = json_encode($scrubbed);

                if (! is_string($encoded)) {
                    continue;
                }

                DB::table('activity_logs')->where('id', $log->id)->update([
                    'properties' => $encoded,
                ]);
            }
        });
    }

    /** Reversing a privacy scrub cannot restore redacted values. */
    public function down(): void {}

    private function scrub(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $result = [];

        foreach ($value as $key => $item) {
            $normalizedKey = is_string($key) ? strtolower($key) : $key;

            if (is_string($normalizedKey) && $this->isRedactedKey($normalizedKey)) {
                $result[$key] = '[REDACTED]';

                continue;
            }

            $result[$key] = $this->scrub($item);
        }

        return $result;
    }

    private function isRedactedKey(string $key): bool
    {
        foreach ($this->redactedKeys as $needle) {
            if ($key === $needle || str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
};

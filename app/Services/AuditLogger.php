<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AuditLogger
{
    /** @var array<int, string> */
    private const REDACT_KEYS = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        '_token', 'csrf_token', 'token', 'api_token', 'access_token', 'refresh_token',
        'secret', 'client_secret', 'server_key', 'signature_key', 'signature',
        'authorization', 'cookie', 'cookies', 'session', 'remember_token',
        // PII tamu (dicocokkan substring): ktp_number, ktp_name, visitor_whatsapp,
        // visitor_email, whatsapp_number, marriage_certificate_number, dsb.
        // Email staf tetap terbaca di subject_label/description audit user.
        'ktp', 'whatsapp', 'marriage', 'email',
        'visitor_name', 'user_name', 'ktp_name', 'message', 'history', 'session_id',
    ];

    /**
     * @param  array<string, mixed>  $properties
     * @param  array<string, mixed>|UploadedFile|null  $file
     */
    public static function log(
        string $event,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?Request $request = null,
        UploadedFile|array|null $file = null,
        ?string $subjectLabel = null,
    ): ?ActivityLog {
        try {
            $request ??= request();
            $user = $request?->user();
            $fileMeta = self::fileMeta($file);

            $data = [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_role' => $user?->role,
                'event' => $event,
                'description' => $description,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $subjectLabel ?? self::subjectLabel($subject),
                'request_id' => $request?->attributes->get('audit_request_id'),
                'ip' => (string) ($request?->ip() ?? ''),
                'method' => $request?->method() ?? 'SYS',
                'path' => Str::limit($request?->path() ?? '', 500),
                'route' => $request?->route()?->getName(),
                'status' => 200,
                'properties' => self::sanitize($properties),
                'file_name' => $fileMeta['file_name'] ?? null,
                'file_mime' => $fileMeta['file_mime'] ?? null,
                'file_size' => $fileMeta['file_size'] ?? null,
                'file_path' => $fileMeta['file_path'] ?? null,
                'file_hash' => $fileMeta['file_hash'] ?? null,
                'user_agent' => $request?->userAgent(),
            ];

            $log = ActivityLog::create($data);

            // Alert keamanan ke Telegram admin (fire-and-forget — tidak boleh
            // memengaruhi alur utama maupun kegagalan audit itu sendiri).
            self::securityAlert($event, $description, $subject, $properties, $user, $request);

            return $log;
        } catch (Throwable $e) {
            try {
                Log::warning('Audit log gagal', ['event' => $event, 'error' => $e->getMessage()]);
            } catch (Throwable) {
            }

            return null;
        }
    }

    /**
     * Event keamanan yang memicu notifikasi Telegram ke chat admin:
     * login admin, 2FA dimatikan/direset, reset password oleh admin, dan
     * void transaksi di atas ambang (Setting void_alert_threshold, default 100rb).
     *
     * @param  array<string, mixed>  $properties
     */
    private static function securityAlert(
        string $event,
        ?string $description,
        ?Model $subject,
        array $properties,
        ?User $actor,
        ?Request $request,
    ): void {
        try {
            $message = match ($event) {
                'auth.login.success' => ($actor?->role === User::ROLE_ADMIN)
                    ? self::loginAlert($description, $properties, $actor, $request)
                    : null,
                'auth.login.failed' => self::bruteForceAlert($request),
                'auth.2fa.disabled' => self::accountActionAlert(
                    '🔓 <b>2FA DIMATIKAN</b>',
                    (string) ($properties['email'] ?? $subject?->email ?? '-'),
                    $actor,
                    $request,
                ),
                'user.2fa_reset' => self::accountActionAlert(
                    '🔑 <b>RESET 2FA OLEH ADMIN</b>',
                    (string) ($properties['email'] ?? $subject?->email ?? '-'),
                    $actor,
                    $request,
                ),
                'user.password_reset' => self::accountActionAlert(
                    '🔄 <b>RESET PASSWORD OLEH ADMIN</b>',
                    (string) ($properties['email'] ?? $subject?->email ?? '-'),
                    $actor,
                    $request,
                ),
                'pos.transaction_voided' => $subject instanceof PosTransaction
                    && (float) $subject->total_amount >= self::voidAlertThreshold()
                    ? self::voidAlert(
                        'POS-'.str_pad((string) $subject->id, 5, '0', STR_PAD_LEFT),
                        (float) $subject->total_amount,
                        (string) ($properties['reason'] ?? '-'),
                        $actor,
                        $request,
                    )
                    : null,
                'payment.transaction_voided' => $subject instanceof Reservation
                    && (float) $subject->total_price >= self::voidAlertThreshold()
                    ? self::voidAlert(
                        (string) $subject->order_code,
                        (float) $subject->total_price,
                        (string) ($properties['reason'] ?? '-'),
                        $actor,
                        $request,
                    )
                    : null,
                default => null,
            };

            if ($message === null) {
                return;
            }

            $telegram = app(TelegramBotService::class);

            if ($telegram->isConfigured()) {
                $telegram->sendMessage($message);
            }
        } catch (Throwable) {
            // Alert keamanan tidak boleh melempar exception ke alur utama.
        }
    }

    private static function voidAlertThreshold(): float
    {
        return max(0, (float) Setting::get('void_alert_threshold', '100000'));
    }

    /**
     * Alert brute-force: N kali login gagal dari IP yang sama dalam 15 menit
     * (ambang Setting login_failure_alert_threshold, default 10). Email tidak
     * dipakai (PII ter-redaksi di audit) — penghitungan per IP. Anti-spam:
     * maksimal satu alert per IP per jam (Cache marker).
     */
    private static function bruteForceAlert(?Request $request): ?string
    {
        $threshold = max(1, (int) Setting::get('login_failure_alert_threshold', '10'));
        $ip = (string) ($request?->ip() ?? '');

        if ($ip === '') {
            return null;
        }

        $recent = ActivityLog::query()
            ->where('event', 'auth.login.failed')
            ->where('ip', $ip)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        if ($recent < $threshold) {
            return null;
        }

        $marker = 'login_failure_alert:'.$ip;
        if (Cache::has($marker)) {
            return null;
        }

        Cache::put($marker, 1, now()->addHour());

        return "🚨 <b>BRUTE-FORCE LOGIN TERDETEKSI</b>\n\n"
            ."IP: <code>{$ip}</code>\n"
            ."{$recent} percobaan login gagal dalam 15 menit terakhir (ambang {$threshold}).\n"
            .'Pertimbangkan memblokir IP ini di firewall bila mencurigakan.'
            ."\n🕒 ".now('Asia/Jakarta')->format('d/m/Y H:i').' WIB';
    }

    private static function loginAlert(?string $description, array $properties, ?User $actor, ?Request $request): string
    {
        $twoFactor = (bool) ($properties['two_factor'] ?? false);
        $trusted = (bool) ($properties['trusted_device'] ?? false);

        $mode = match (true) {
            $twoFactor && $trusted => 'password saja (perangkat terpercaya — 2FA dilewati 7 hari)',
            $twoFactor => 'password + kode 2FA',
            default => 'password saja (tanpa 2FA)',
        };

        return "🔐 <b>LOGIN ADMIN — SIRESTEDUH</b>\n\n"
            .($description ?? 'Login admin berhasil.')
            ."\n🕒 ".now('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
            ."\n📱 {$mode}"
            ."\n🌐 IP: ".($request?->ip() ?? '-');
    }

    private static function accountActionAlert(string $title, string $account, ?User $actor, ?Request $request): string
    {
        return "{$title}\n\n"
            ."Akun: <code>{$account}</code>\n"
            .'Oleh: '.($actor ? $actor->name.' ('.$actor->email.')' : 'sistem')
            ."\n🕒 ".now('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
            ."\n🌐 IP: ".($request?->ip() ?? '-');
    }

    private static function voidAlert(string $reference, float $amount, string $reason, ?User $actor, ?Request $request): string
    {
        return "🧾 <b>VOID TRANSAKSI NILAI BESAR</b>\n\n"
            ."Ref: <code>{$reference}</code>\n"
            .'Nilai: Rp '.number_format($amount, 0, ',', '.')
            ."\nAlasan: {$reason}\n"
            .'Oleh: '.($actor ? $actor->name.' ('.$actor->email.')' : 'sistem')
            ."\n🕒 ".now('Asia/Jakarta')->format('d/m/Y H:i').' WIB';
    }

    public static function subjectLabel(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }
        foreach (['order_code', 'name', 'email', 'title', 'code'] as $key) {
            $val = $subject->getAttribute($key);
            if (is_string($val) && $val !== '') {
                return Str::limit($val, 120);
            }
        }

        return class_basename($subject).'#'.$subject->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 6) {
            return '[truncated]';
        }
        if ($value instanceof UploadedFile) {
            return self::fileMeta($value);
        }
        if ($value instanceof Model) {
            return ['id' => $value->getKey(), 'type' => class_basename($value)];
        }
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $key = is_string($k) ? strtolower($k) : $k;
                if (is_string($key) && self::isRedactedKey($key)) {
                    $out[$k] = '[REDACTED]';

                    continue;
                }
                $out[$k] = self::sanitize($v, $depth + 1);
            }

            return $out;
        }
        if (is_string($value) && strlen($value) > 2000) {
            return Str::limit($value, 2000);
        }

        return $value;
    }

    private static function isRedactedKey(string $key): bool
    {
        foreach (self::REDACT_KEYS as $needle) {
            if ($key === $needle || str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>|UploadedFile|null  $file
     * @return array<string, mixed>
     */
    public static function fileMeta(UploadedFile|array|null $file): array
    {
        if ($file === null) {
            return [];
        }
        if ($file instanceof UploadedFile) {
            $path = $file->getRealPath();

            return array_filter([
                'file_name' => $file->getClientOriginalName(),
                'file_mime' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize() ?: null,
                'file_hash' => ($path && is_file($path)) ? hash_file('sha256', $path) : null,
            ], fn ($v) => $v !== null && $v !== '');
        }

        return Arr::only($file, ['file_name', 'file_mime', 'file_size', 'file_path', 'file_hash']);
    }
}

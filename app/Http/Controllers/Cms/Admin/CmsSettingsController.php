<?php

namespace App\Http\Controllers\Cms\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengaturan media sosial CMS — tautan Instagram & TikTok resmi dikelola
 * role admin/konten; tampil di footer publik & kartu kontak beranda.
 * Input nama akun singkat ("teduhglamping" / "@teduhglamping") dinormalkan
 * menjadi URL platform; host di luar instagram.com/tiktok.com ditolak.
 */
class CmsSettingsController extends Controller
{
    private const PLATFORM_HOSTS = [
        'instagram' => ['instagram.com', 'www.instagram.com'],
        'tiktok' => ['tiktok.com', 'www.tiktok.com'],
    ];

    public function edit(): View
    {
        $links = Setting::socialLinks();
        $embeds = Setting::socialEmbeds();

        return view('cms.admin.settings', [
            'instagram' => $links['instagram'],
            'tiktok' => $links['tiktok'],
            'instagram_embed' => $embeds['instagram'],
            'tiktok_embed' => $embeds['tiktok'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'instagram' => ['nullable', 'string', 'max:255'],
            'tiktok' => ['nullable', 'string', 'max:255'],
            'instagram_embed' => ['nullable', 'string', 'max:255'],
            'tiktok_embed' => ['nullable', 'string', 'max:255'],
        ]);

        $errors = [];
        $links = [];

        foreach (['instagram', 'tiktok'] as $platform) {
            $raw = trim((string) ($validated[$platform] ?? ''));
            $links[$platform] = $this->normalizePlatformUrl($raw, $platform);

            if ($raw !== '' && $links[$platform] === null) {
                $errors[$platform] = 'Gunakan URL https '.ucfirst($platform).' atau nama akun (mis. '.($platform === 'tiktok' ? '@teduhglamping' : 'teduhglamping').').';
            }
        }

        // Konten yang disematkan di beranda: URL postingan IG (/p/ atau
        // /reel/) & URL video TikTok (harus punya ID video untuk embed).
        $igEmbed = trim((string) ($validated['instagram_embed'] ?? ''));
        $tiktokEmbed = trim((string) ($validated['tiktok_embed'] ?? ''));

        if ($igEmbed !== '' && ! $this->isValidInstagramPostUrl($igEmbed)) {
            $errors['instagram_embed'] = 'Gunakan URL postingan Instagram, mis. https://www.instagram.com/p/XXXXXXXXXXX/.';
        }

        if ($tiktokEmbed !== '' && Setting::tiktokEmbedId($this->normalizePlatformUrl($tiktokEmbed, 'tiktok')) === null) {
            $errors['tiktok_embed'] = 'Gunakan URL video TikTok, mis. https://www.tiktok.com/@akun/video/1234567890123.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        Setting::set('social_instagram_url', $links['instagram']);
        Setting::set('social_tiktok_url', $links['tiktok']);
        Setting::set('social_instagram_embed_url', $igEmbed === '' ? null : $igEmbed);
        Setting::set('social_tiktok_embed_url', $tiktokEmbed === '' ? null : $tiktokEmbed);

        AuditLogger::log(
            'cms.settings.social_updated',
            'Tautan media sosial CMS diperbarui (IG: '.($links['instagram'] ?? '-').', TikTok: '.($links['tiktok'] ?? '-').')',
            null,
            [
                'instagram' => $links['instagram'],
                'tiktok' => $links['tiktok'],
                'instagram_embed' => $igEmbed === '' ? null : $igEmbed,
                'tiktok_embed' => $tiktokEmbed === '' ? null : $tiktokEmbed,
            ],
            $request
        );

        return redirect()->route('cms.settings.edit')->with('success', 'Tautan media sosial tersimpan.');
    }

    /**
     * URL postingan/reel Instagram resmi: https + host platform +
     * path /p/{kode} atau /reel/{kode}.
     */
    private function isValidInstagramPostUrl(string $value): bool
    {
        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');
        $scheme = strtolower($parts['scheme'] ?? '');
        $path = $parts['path'] ?? '';

        if ($scheme !== 'https' || ! in_array($host, self::PLATFORM_HOSTS['instagram'], true)) {
            return false;
        }

        return (bool) preg_match('#^/(p|reel)/[A-Za-z0-9_-]+#', $path);
    }

    /**
     * Normalkan input menjadi URL platform penuh; null bila kosong atau
     * host/skema di luar platform (validasi ditangani pemanggil).
     */
    private function normalizePlatformUrl(string $value, string $platform): ?string
    {
        if ($value === '') {
            return null;
        }

        // Nama akun singkat: "teduh" / "@teduh" → URL platform resmi.
        if (! str_contains($value, '://')) {
            $username = ltrim($value, '@');
            $value = $platform === 'tiktok'
                ? 'https://www.tiktok.com/@'.$username
                : 'https://www.instagram.com/'.$username;
        }

        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');
        $scheme = strtolower($parts['scheme'] ?? '');

        if ($scheme !== 'https' || ! in_array($host, self::PLATFORM_HOSTS[$platform], true)) {
            return null;
        }

        return $value;
    }
}

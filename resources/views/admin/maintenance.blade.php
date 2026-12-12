@extends('layouts.admin')
@section('page-title', 'Mode Maintenance')

@section('content')
<div x-data="maintenancePage()" x-init="load()" class="max-w-3xl mx-auto space-y-6">

    {{-- Toast --}}
    <div x-show="toast.message" x-cloak x-transition
         :class="toast.isError ? 'bg-red-700' : 'bg-green-700'"
         class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-50 max-w-[calc(100vw-2rem)] text-white text-sm font-semibold rounded-xl shadow-xl px-5 py-3.5">
        <span x-text="toast.message"></span>
    </div>

    {{-- Status banner --}}
    <div data-scroll-reveal class="card-hover-lift rounded-xl border p-4 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-5"
         :class="enabled ? 'bg-yellow-50 border-yellow-300' : 'bg-green-50 border-green-200'">
        <div class="shrink-0">
            <svg x-show="enabled" x-cloak class="w-12 h-12 sm:w-14 sm:h-14 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <svg x-show="!enabled" x-cloak class="w-12 h-12 sm:w-14 sm:h-14 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div>
            <p class="text-xs font-bold text-gray-500">Status Sistem</p>
            <p class="text-2xl font-extrabold" :class="enabled ? 'text-yellow-700' : 'text-green-800'" x-text="enabled ? 'SEDANG DALAM PERBAIKAN' : 'SISTEM AKTIF NORMAL'"></p>
            <p class="text-xs text-gray-500 mt-1" x-show="enabled">Hanya admin yang dapat login & mengakses aplikasi.</p>
        </div>
    </div>

    {{-- Toggle --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Aktifkan / Nonaktifkan</h2>
        <p class="text-xs text-gray-400 mt-1">Saat AKTIF, publik &amp; staf non-admin akan melihat halaman "Sedang dalam Perbaikan". Admin tetap bisa login dan bekerja penuh.</p>
        <button @click="toggle()" :disabled="saving"
                :class="enabled ? 'bg-yellow-500 hover:bg-yellow-400 text-yellow-950' : 'bg-yellow-600 hover:bg-yellow-500 text-white'"
                class="mt-4 w-full sm:w-auto font-extrabold px-8 py-4 rounded-xl transition text-base">
            <span x-show="!saving" x-text="enabled ? 'Matikan Maintenance (Aktifkan Sistem)' : 'Aktifkan Maintenance'"></span>
            <span x-show="saving" x-cloak>Menyimpan...</span>
        </button>
    </div>

    {{-- Message --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Pesan yang Ditampilkan</h2>
        <p class="text-xs text-gray-400 mt-1">Pesan ini yang tampil di halaman "Sedang dalam Perbaikan".</p>
        <textarea x-model="message" rows="3" maxlength="500"
                  class="mt-3 w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-600"></textarea>
        <div class="flex items-center justify-between gap-3 mt-3">
            <p class="text-[11px] text-gray-400"><span x-text="message.length"></span>/500 karakter</p>
            <button @click="saveMessage()" :disabled="saving"
                    :class="saving ? 'bg-gray-300 cursor-wait' : 'bg-green-700 hover:bg-green-800'"
                    class="text-sm font-bold text-white rounded-xl px-5 py-2.5 transition">Simpan Pesan</button>
        </div>
    </div>

    {{-- Credentials: Midtrans --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Midtrans Payment Gateway</h2>
        <p class="text-xs text-gray-400 mt-1">Atur kredensial Midtrans untuk pembayaran online (QRIS, e-wallet, transfer bank).</p>
        <div class="mt-4 space-y-3">
            <div class="flex items-center gap-3">
                <input type="checkbox" x-model="credentials.midtrans.enabled" id="midtrans-enabled"
                       class="w-5 h-5 cursor-pointer">
                <label for="midtrans-enabled" class="text-sm font-semibold text-gray-700 cursor-pointer">Aktifkan Midtrans</label>
            </div>
            <div x-show="credentials.midtrans.enabled" x-cloak class="space-y-3 pl-8 border-l-2 border-gray-200">
                <div>
                    <label class="text-xs font-semibold text-gray-600">Server Key</label>
                    <input type="text" x-model="credentials.midtrans.server_key" placeholder="Contoh: SB-Mid-server-xxxxx"
                           class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-600">Client Key</label>
                    <input type="text" x-model="credentials.midtrans.client_key" placeholder="Contoh: SB-Mid-client-xxxxx"
                           class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
                </div>
                <div class="flex items-center gap-3">
                    <input type="checkbox" x-model="credentials.midtrans.is_production" id="midtrans-prod"
                           class="w-5 h-5 cursor-pointer">
                    <label for="midtrans-prod" class="text-sm text-gray-700 cursor-pointer">Mode Production (jangan aktifkan tanpa persiapan)</label>
                </div>
            </div>
        </div>
    </div>

    {{-- Credentials: Fonnte WhatsApp --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Fonnte WhatsApp API</h2>
        <p class="text-xs text-gray-400 mt-1">Token API Fonnte untuk mengirim pesan WhatsApp ke tamu (notifikasi booking, pengingat check-in, dll).</p>
        <div class="mt-3">
            <label class="text-xs font-semibold text-gray-600">API Token</label>
            <input type="text" x-model="credentials.fonnte.token" placeholder="Dapatkan dari dashboard Fonnte"
                   class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            <p class="text-[11px] text-gray-500 mt-1">Token ini diperlukan untuk fitur notifikasi WhatsApp. Biarkan kosong jika tidak ingin menggunakan.</p>
        </div>
    </div>

    {{-- Credentials: Telegram --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Telegram Bot</h2>
        <p class="text-xs text-gray-400 mt-1">Atur bot token & chat ID untuk notifikasi Telegram ke owner (laporan harian, error alerts, backup status).</p>
        <div class="mt-3 space-y-3">
            <div>
                <label class="text-xs font-semibold text-gray-600">Bot Token</label>
                <input type="text" x-model="credentials.telegram.bot_token" placeholder="Dapatkan dari @BotFather di Telegram"
                       class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
                <p class="text-[11px] text-gray-500 mt-1">Format: <code class="bg-gray-100 px-1.5 py-0.5 rounded">1234567890:ABCDefGHIjklmnoPQRstUvwxyz</code></p>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-600">Chat ID Admin</label>
                <input type="text" x-model="credentials.telegram.chat_id" placeholder="Contoh: -1001234567890 atau 987654321"
                       class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
                <p class="text-[11px] text-gray-500 mt-1">ID chat Telegram personal atau group admin untuk menerima notifikasi. Dapatkan dari <code class="bg-gray-100 px-1.5 py-0.5 rounded">@userinfobot</code></p>
            </div>
        </div>
    </div>

    {{-- Save Credentials Button --}}
    <button @click="saveCredentials()" :disabled="credentialsSaving"
            :class="credentialsSaving ? 'bg-gray-300 cursor-wait' : 'bg-green-700 hover:bg-green-800'"
            class="w-full font-bold text-white rounded-xl px-5 py-3 transition text-base">
        <span x-text="credentialsSaving ? 'Menyimpan Credentials...' : 'Simpan Semua Credentials'"></span>
    </button>

    {{-- Bank Payment Settings --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Pembayaran Manual (Transfer Bank)</h2>
        <p class="text-xs text-gray-400 mt-1">Atur nomor rekening bank untuk pembayaran manual tamu. Jika tidak diisi, pembayaran manual akan menampilkan QR code yang sudah disiapkan. Jika kedua-duanya kosong, akan tampilkan "Hubungi Admin".</p>
        <div class="mt-4 space-y-3">
            <div>
                <label class="text-xs font-semibold text-gray-600">Nama Bank</label>
                <input type="text" x-model="bankSettings.bank_name" placeholder="Contoh: BCA, Mandiri, BNI"
                       class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-600">Nomor Rekening</label>
                <input type="text" x-model="bankSettings.account_number" placeholder="Contoh: 1234567890123"
                       class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-600">Nama Pemilik Rekening</label>
                <input type="text" x-model="bankSettings.account_holder" placeholder="Contoh: BUMDes Wisata Teduh"
                       class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
        </div>
        <button @click="saveBankSettings()" :disabled="bankSettingsSaving"
                :class="bankSettingsSaving ? 'bg-gray-300 cursor-wait' : 'bg-green-700 hover:bg-green-800'"
                class="mt-4 w-full font-bold text-white rounded-xl px-5 py-2.5 transition text-sm">
            <span x-text="bankSettingsSaving ? 'Menyimpan...' : 'Simpan Pengaturan Bank'"></span>
        </button>
    </div>

    {{-- Manual Payment QR Code --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">QR Code Pembayaran Manual</h2>
        <p class="text-xs text-gray-400 mt-1">Unggah QR code QRIS atau QR code bank untuk pembayaran manual. Digunakan jika nomor rekening bank TIDAK diisi. Format: jpg/png/webp, maks 2 MB.</p>
        <div class="mt-3 flex flex-col sm:flex-row items-start gap-4">
            <div class="shrink-0">
                <img x-show="bankSettings.manual_payment_qr_url" x-cloak :src="bankSettings.manual_payment_qr_url" alt="Payment QR"
                     class="w-32 h-32 object-contain rounded-xl border border-gray-200 bg-white p-1.5">
                <div x-show="!bankSettings.manual_payment_qr_url" x-cloak
                     class="w-32 h-32 rounded-xl border-2 border-dashed border-gray-200 flex items-center justify-center text-[10px] text-gray-400 text-center px-2">
                    Belum ada QR code
                </div>
            </div>
            <div class="flex-1 space-y-2">
                <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadBankQr($event)"
                       class="w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-green-700 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-green-800 file:cursor-pointer file:transition">
                <button type="button" x-show="bankSettings.manual_payment_qr_url" x-cloak @click="removeBankQr()" :disabled="bankQrUploading"
                        class="text-xs font-bold text-red-600 border border-red-200 rounded-lg px-3 py-1.5 hover:bg-red-50 active:scale-95 transition disabled:opacity-50">
                    Hapus QR code pembayaran
                </button>
                <p x-show="bankQrUploading" x-cloak class="text-[11px] text-gray-500">Mengunggah…</p>
            </div>
        </div>
    </div>

    {{-- QRIS Kasir (Digital) --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">QRIS Kasir (Digital)</h2>
        <p class="text-xs text-gray-400 mt-1">Unggah gambar QRIS statis (jpg/png/webp, maks 2 MB). Gambar otomatis tampil di layar checkout kasir saat metode QRIS dipilih — pelanggan scan langsung dari layar.</p>
        <div class="mt-3 flex flex-col sm:flex-row items-start gap-4">
            <div class="shrink-0">
                <img x-show="qrisUrl" x-cloak :src="qrisUrl" alt="QRIS Kasir"
                     class="w-32 h-32 object-contain rounded-xl border border-gray-200 bg-white p-1.5">
                <div x-show="!qrisUrl" x-cloak
                     class="w-32 h-32 rounded-xl border-2 border-dashed border-gray-200 flex items-center justify-center text-[10px] text-gray-400 text-center px-2">
                    Belum ada gambar QRIS
                </div>
            </div>
            <div class="flex-1 space-y-2">
                <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadQris($event)"
                       class="w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-green-700 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-green-800 file:cursor-pointer file:transition">
                <button type="button" x-show="qrisUrl" x-cloak @click="removeQris()" :disabled="qrisUploading"
                        class="text-xs font-bold text-red-600 border border-red-200 rounded-lg px-3 py-1.5 hover:bg-red-50 active:scale-95 transition disabled:opacity-50">
                    Hapus gambar QRIS
                </button>
                <p x-show="qrisUploading" x-cloak class="text-[11px] text-gray-500">Mengunggah…</p>
            </div>
        </div>
    </div>

    {{-- Jam Operasional --}}
    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="font-bold text-gray-800">Jam Operasional</h2>
        <p class="text-xs text-gray-400 mt-1">Tampil di footer semua halaman publik &amp; kartu "Jam Operasional" di beranda. Default: 08.00–22.00 (hari kerja) &amp; 07.00–23.00 (akhir pekan).</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label class="text-xs font-semibold text-gray-500">Hari Kerja (Senin–Jumat)</label>
                <input type="text" x-model="hours.weekday" maxlength="30" placeholder="08.00 - 22.00"
                       class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500">Akhir Pekan (Sabtu–Minggu)</label>
                <input type="text" x-model="hours.weekend" maxlength="30" placeholder="07.00 - 23.00"
                       class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
        </div>
        <button type="button" @click="saveHours()" :disabled="hoursSaving"
                :class="hoursSaving ? 'bg-gray-300 cursor-wait' : 'bg-green-700 hover:bg-green-800'"
                class="mt-3 text-sm font-bold text-white rounded-xl px-5 py-2.5 transition">
            <span x-text="hoursSaving ? 'Menyimpan…' : 'Simpan Jam Operasional'"></span>
        </button>
    </div>

    {{-- Help --}}
    <div data-scroll-reveal class="bg-blue-50 border border-blue-200 rounded-xl p-5 text-sm text-blue-900">
        <p class="font-bold">ℹ️ Yang terjadi saat maintenance AKTIF:</p>
        <ul class="list-disc list-inside mt-2 space-y-1 text-blue-800">
            <li>Publik (home, checkout, pembayaran) melihat halaman "Sedang dalam Perbaikan"</li>
            <li>Login: <strong>hanya role admin</strong> yang berhasil masuk; Kasir &amp; Check-in ditolak</li>
            <li>API publik mengembalikan <code>HTTP 503</code></li>
            <li>Halaman admin tetap bisa diakses admin dengan normal</li>
        </ul>
        <a href="{{ route('home') }}" target="_blank" class="inline-flex items-center gap-1.5 mt-3 text-xs font-bold text-blue-800 hover:underline inline-flex items-center gap-1.5"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg> Pratinjau halaman publik (buka di tab baru)</a>
    </div>

</div>

<script>
function maintenancePage() {
    return {
        enabled: false,
        message: '',
        saving: false,
        qrisUrl: '',
        qrisUploading: false,
        hours: { weekday: '08.00 - 22.00', weekend: '07.00 - 23.00' },
        hoursSaving: false,
        credentials: {
            midtrans: { enabled: false, server_key: '', client_key: '', is_production: false },
            fonnte: { token: '' },
            telegram: { bot_token: '', chat_id: '' },
        },
        credentialsSaving: false,
        bankSettings: {
            bank_name: '',
            account_number: '',
            account_holder: '',
            manual_payment_qr_url: '',
        },
        bankSettingsSaving: false,
        bankQrUploading: false,
        toast: { message: '', isError: false },

        async load() {
            try {
                const res = await fetch('/api/admin/maintenance', { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.enabled = !!data.enabled;
                this.message = data.message || '';
            } catch (e) {
                this.showToast('Gagal memuat status maintenance.', true);
            }
            await this.loadQris();
            await this.loadHours();
            await this.loadCredentials();
            await this.loadBankSettings();
        },

        async loadCredentials() {
            try {
                const res = await fetch('/api/admin/settings/credentials', { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.credentials = data;
                }
            } catch (e) {
                console.error('Gagal memuat credentials:', e);
            }
        },

        async saveCredentials() {
            this.credentialsSaving = true;
            try {
                const res = await fetch('/api/admin/settings/credentials', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify(this.credentials),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.showToast(data.message || 'Credentials tersimpan.');
                } else {
                    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.showToast(first ?? data.message ?? 'Gagal menyimpan credentials.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.credentialsSaving = false;
            }
        },

        async loadBankSettings() {
            try {
                const res = await fetch('/api/admin/settings/bank', { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.bankSettings = data;
                }
            } catch (e) {
                console.error('Gagal memuat bank settings:', e);
            }
        },

        async saveBankSettings() {
            this.bankSettingsSaving = true;
            try {
                const res = await fetch('/api/admin/settings/bank', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({
                        bank_name: this.bankSettings.bank_name,
                        account_number: this.bankSettings.account_number,
                        account_holder: this.bankSettings.account_holder,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.bankSettings = data;
                    this.showToast(data.message || 'Pengaturan bank tersimpan.');
                } else {
                    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.showToast(first ?? data.message ?? 'Gagal menyimpan pengaturan bank.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.bankSettingsSaving = false;
            }
        },

        async uploadBankQr(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.bankQrUploading = true;
            try {
                const body = new FormData();
                body.append('qr', file);
                const res = await fetch('/api/admin/settings/bank-qr', {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body,
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.bankSettings.manual_payment_qr_url = data.url || '';
                    this.showToast('QR code pembayaran tersimpan.');
                } else {
                    this.showToast(data.message ?? 'Gagal mengunggah QR code.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.bankQrUploading = false;
                event.target.value = '';
            }
        },

        async removeBankQr() {
            if (!confirm('Hapus QR code pembayaran manual?')) return;
            try {
                const res = await fetch('/api/admin/settings/bank-qr', {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.bankSettings.manual_payment_qr_url = '';
                    this.showToast('QR code pembayaran dihapus.');
                } else {
                    this.showToast(data.message ?? 'Gagal menghapus QR code.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        async loadHours() {
            try {
                const res = await fetch('/api/admin/settings/opening-hours', { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.hours = data.opening_hours || this.hours;
                }
            } catch (e) {}
        },

        async saveHours() {
            this.hoursSaving = true;
            try {
                const res = await fetch('/api/admin/settings/opening-hours', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ weekday: this.hours.weekday, weekend: this.hours.weekend }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.hours = data.opening_hours || this.hours;
                    this.showToast(data.message || 'Jam operasional tersimpan.');
                } else {
                    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.showToast(first ?? data.message ?? 'Gagal menyimpan jam operasional.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.hoursSaving = false;
            }
        },

        async loadQris() {
            try {
                const res = await fetch('/api/admin/settings/qris', { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.qrisUrl = data.url || '';
                }
            } catch (e) {}
        },

        async uploadQris(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.qrisUploading = true;
            try {
                const body = new FormData();
                body.append('qris', file);
                const res = await fetch('/api/admin/settings/qris', {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body,
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.qrisUrl = data.url || '';
                    this.showToast('QRIS kasir tersimpan — tampil di layar checkout saat metode QRIS dipilih.');
                } else {
                    this.showToast(data.message ?? 'Gagal mengunggah QRIS.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.qrisUploading = false;
                event.target.value = '';
            }
        },

        async removeQris() {
            if (!confirm('Hapus gambar QRIS kasir?')) return;
            try {
                const res = await fetch('/api/admin/settings/qris', {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.qrisUrl = '';
                    this.showToast('Gambar QRIS dihapus.');
                } else {
                    this.showToast(data.message ?? 'Gagal menghapus QRIS.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        },

        async toggle() {
            this.saving = true;
            try {
                const res = await fetch('/api/admin/maintenance', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ enabled: !this.enabled, message: this.message }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.enabled = data.enabled;
                    this.message = data.message;
                    this.showToast(this.enabled ? 'Maintenance AKTIF — hanya admin yang bisa akses.' : 'Maintenance dimatikan — sistem kembali normal.');
                } else {
                    this.showToast(data.message ?? 'Gagal mengubah status.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.saving = false;
            }
        },

        async saveMessage() {
            this.saving = true;
            try {
                const res = await fetch('/api/admin/maintenance', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ enabled: this.enabled, message: this.message }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.message = data.message;
                    this.showToast('Pesan maintenance tersimpan.');
                } else {
                    this.showToast(data.message ?? 'Gagal menyimpan pesan.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.saving = false;
            }
        },

        showToast(message, isError = false) {
            this.toast = { message, isError };
            setTimeout(() => { this.toast = { message: '', isError: false }; }, 4000);
        },
    };
}
</script>
@endsection

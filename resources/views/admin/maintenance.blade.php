@extends('layouts.admin')
@section('page-title', 'Pengaturan & Maintenance')

@section('content')
<div x-data="maintenancePage()" x-init="load()" class="max-w-6xl mx-auto pb-12">

    {{-- Toast Notification --}}
    <div x-show="toast.message" x-cloak x-transition
         class="fixed top-20 left-1/2 -translate-x-1/2 z-50 w-full max-w-md px-4">
        <div :class="toast.isError ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'"
             class="relative rounded-xl px-4 py-3 border shadow-lg flex items-center justify-between">
            <span x-text="toast.message" class="text-sm font-semibold"></span>
            <button @click="toast.message = ''" class="text-xl leading-none opacity-60 hover:opacity-100">×</button>
        </div>
    </div>

    {{-- Page Header --}}
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-900">Pengaturan & Maintenance</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola konfigurasi sistem, kredensial gateway, dan mode maintenance aplikasi.</p>
    </div>

    {{-- Tab Navigation --}}
    <div class="flex gap-2 mb-6 overflow-x-auto pb-2 -mx-4 px-4 lg:mx-0 lg:px-0">
        <button @click="activeTab = 'maintenance'" :class="activeTab === 'maintenance' ? 'bg-emerald-700 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:border-slate-300'"
                class="shrink-0 px-4 py-2.5 rounded-lg font-semibold text-sm transition">
            <svg class="w-4 h-4 inline-block mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /></svg>
            Maintenance
        </button>
        <button @click="activeTab = 'payments'" :class="activeTab === 'payments' ? 'bg-emerald-700 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:border-slate-300'"
                class="shrink-0 px-4 py-2.5 rounded-lg font-semibold text-sm transition">
            <svg class="w-4 h-4 inline-block mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
            Pembayaran
        </button>
        <button @click="activeTab = 'notifications'" :class="activeTab === 'notifications' ? 'bg-emerald-700 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:border-slate-300'"
                class="shrink-0 px-4 py-2.5 rounded-lg font-semibold text-sm transition">
            <svg class="w-4 h-4 inline-block mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
            Notifikasi
        </button>
        <button @click="activeTab = 'info'" :class="activeTab === 'info' ? 'bg-emerald-700 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:border-slate-300'"
                class="shrink-0 px-4 py-2.5 rounded-lg font-semibold text-sm transition">
            <svg class="w-4 h-4 inline-block mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            Info
        </button>
    </div>

    {{-- TAB: MAINTENANCE --}}
    <div x-show="activeTab === 'maintenance'" x-cloak class="space-y-6">

        {{-- Status Banner --}}
        <div :class="enabled ? 'bg-yellow-50 border-yellow-200' : 'bg-emerald-50 border-emerald-200'"
             class="rounded-xl border p-5 flex items-start gap-4">
            <div class="shrink-0 mt-0.5">
                <svg x-show="enabled" x-cloak class="w-6 h-6 text-yellow-600" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                <svg x-show="!enabled" x-cloak class="w-6 h-6 text-emerald-600" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <div class="flex-1">
                <p class="text-sm text-slate-600 font-medium">Status Sistem</p>
                <p class="text-xl font-bold mt-1" :class="enabled ? 'text-yellow-700' : 'text-emerald-700'" x-text="enabled ? '🔧 Maintenance Aktif' : '✓ Sistem Normal'"></p>
                <p class="text-xs text-slate-600 mt-2" x-show="enabled">Hanya admin yang dapat login. Publik & staf akan melihat halaman perbaikan.</p>
                <p class="text-xs text-slate-600 mt-2" x-show="!enabled">Aplikasi berjalan normal. Publik dapat mengakses semua fitur.</p>
            </div>
        </div>

        {{-- Toggle Button --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="font-bold text-slate-900">Mode Maintenance</h3>
                    <p class="text-sm text-slate-600 mt-1">Aktifkan untuk menampilkan halaman perbaikan kepada publik & staf (admin tetap bisa akses).</p>
                </div>
                <button @click="toggle()" :disabled="saving"
                        :class="enabled ? 'bg-yellow-500 hover:bg-yellow-600' : 'bg-slate-200 hover:bg-slate-300'"
                        class="shrink-0 relative inline-flex h-7 w-12 items-center rounded-full transition disabled:opacity-50">
                    <span :class="enabled ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-5 w-5 transform bg-white rounded-full shadow-lg transition"></span>
                </button>
            </div>
        </div>

        {{-- Message --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Pesan Maintenance</h3>
            <p class="text-sm text-slate-600 mt-1">Pesan yang ditampilkan saat maintenance aktif. Biarkan kosong untuk pesan default.</p>
            <textarea x-model="message" rows="4" maxlength="500" placeholder="Contoh: Sistem sedang dalam perbaikan. Kami akan kembali dalam 2 jam."
                      class="mt-3 w-full border border-slate-200 rounded-lg px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent"></textarea>
            <div class="flex items-center justify-between gap-3 mt-3">
                <p class="text-xs text-slate-500"><span x-text="message.length"></span> / 500 karakter</p>
                <button @click="saveMessage()" :disabled="saving"
                        :class="saving ? 'bg-slate-300 cursor-wait' : 'bg-emerald-700 hover:bg-emerald-800'"
                        class="font-semibold text-white px-4 py-2 rounded-lg text-sm transition">
                    <span x-text="saving ? 'Menyimpan…' : 'Simpan Pesan'"></span>
                </button>
            </div>
        </div>

        {{-- Operating Hours --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Jam Operasional</h3>
            <p class="text-sm text-slate-600 mt-1">Tampil di footer & kartu "Jam Operasional" di halaman publik.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-xs font-semibold text-slate-700">Hari Kerja (Senin–Jumat)</label>
                    <input type="text" x-model="hours.weekday" placeholder="08.00 - 22.00" maxlength="30"
                           class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-700">Akhir Pekan (Sabtu–Minggu)</label>
                    <input type="text" x-model="hours.weekend" placeholder="07.00 - 23.00" maxlength="30"
                           class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>
            <button @click="saveHours()" :disabled="hoursSaving"
                    :class="hoursSaving ? 'bg-slate-300 cursor-wait' : 'bg-emerald-700 hover:bg-emerald-800'"
                    class="mt-4 font-semibold text-white px-4 py-2 rounded-lg text-sm transition">
                <span x-text="hoursSaving ? 'Menyimpan…' : 'Simpan Jam Operasional'"></span>
            </button>
        </div>

    </div>

    {{-- TAB: PAYMENTS --}}
    <div x-show="activeTab === 'payments'" x-cloak class="space-y-6">

        {{-- Midtrans --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="font-bold text-slate-900">Midtrans Payment Gateway</h3>
                    <p class="text-sm text-slate-600 mt-1">Pembayaran online: QRIS, e-wallet, transfer bank instan.</p>
                </div>
                <div class="shrink-0">
                    <input type="checkbox" x-model="credentials.midtrans.enabled" id="midtrans-toggle"
                           class="w-5 h-5 cursor-pointer">
                </div>
            </div>
            <div x-show="credentials.midtrans.enabled" x-cloak class="mt-4 pt-4 border-t border-slate-200 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Server Key</label>
                        <input type="password" x-model="credentials.midtrans.server_key" placeholder="SB-Mid-server-xxxxx"
                               class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Client Key</label>
                        <input type="password" x-model="credentials.midtrans.client_key" placeholder="SB-Mid-client-xxxxx"
                               class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <input type="checkbox" x-model="credentials.midtrans.is_production" id="midtrans-prod" class="w-4 h-4">
                    <label for="midtrans-prod" class="text-sm text-slate-700 cursor-pointer">Mode Production (hanya jika sudah live)</label>
                </div>
            </div>
        </div>

        {{-- Bank Account --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Transfer Bank Manual</h3>
            <p class="text-sm text-slate-600 mt-1">Nomor rekening untuk pembayaran manual. Jika kosong, akan tampilkan QR code atau "Hubungi Admin".</p>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="text-xs font-semibold text-slate-700">Nama Bank</label>
                    <input type="text" x-model="bankSettings.bank_name" placeholder="BCA, Mandiri, BNI, dsb"
                           class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Nomor Rekening</label>
                        <input type="text" x-model="bankSettings.account_number" placeholder="1234567890123"
                               class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Atas Nama</label>
                        <input type="text" x-model="bankSettings.account_holder" placeholder="BUMDes Wisata Teduh"
                               class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>
            </div>
            <button @click="saveBankSettings()" :disabled="bankSettingsSaving"
                    :class="bankSettingsSaving ? 'bg-slate-300 cursor-wait' : 'bg-emerald-700 hover:bg-emerald-800'"
                    class="mt-4 font-semibold text-white px-4 py-2 rounded-lg text-sm transition">
                <span x-text="bankSettingsSaving ? 'Menyimpan…' : 'Simpan Data Bank'"></span>
            </button>
        </div>

        {{-- Payment QR Code --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">QR Code Pembayaran</h3>
            <p class="text-sm text-slate-600 mt-1">QRIS atau QR bank untuk pembayaran manual. Digunakan jika nomor rekening kosong.</p>
            <div class="mt-4 flex flex-col sm:flex-row gap-6">
                <div class="shrink-0">
                    <div x-show="bankSettings.manual_payment_qr_url" x-cloak
                         class="w-40 h-40 rounded-lg border border-slate-200 bg-white p-2 flex items-center justify-center">
                        <img :src="bankSettings.manual_payment_qr_url" alt="QR" class="max-w-full max-h-full">
                    </div>
                    <div x-show="!bankSettings.manual_payment_qr_url" x-cloak
                         class="w-40 h-40 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center text-xs text-slate-400 text-center">
                        Belum ada QR
                    </div>
                </div>
                <div class="flex-1">
                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadBankQr($event)"
                           class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-emerald-800 file:cursor-pointer file:transition">
                    <p class="text-xs text-slate-500 mt-2">JPG, PNG, atau WebP • Maks 2 MB</p>
                    <button type="button" x-show="bankSettings.manual_payment_qr_url" x-cloak @click="removeBankQr()" :disabled="bankQrUploading"
                            class="mt-3 text-xs font-bold text-red-600 border border-red-300 rounded-lg px-3 py-1.5 hover:bg-red-50 transition disabled:opacity-50">
                        Hapus QR Code
                    </button>
                </div>
            </div>
        </div>

        {{-- POS QRIS --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">QRIS Kasir (Layar Checkout)</h3>
            <p class="text-sm text-slate-600 mt-1">Gambar QRIS statis untuk POS. Tampil otomatis di layar kasir saat metode QRIS dipilih.</p>
            <div class="mt-4 flex flex-col sm:flex-row gap-6">
                <div class="shrink-0">
                    <div x-show="qrisUrl" x-cloak
                         class="w-40 h-40 rounded-lg border border-slate-200 bg-white p-2 flex items-center justify-center">
                        <img :src="qrisUrl" alt="QRIS" class="max-w-full max-h-full">
                    </div>
                    <div x-show="!qrisUrl" x-cloak
                         class="w-40 h-40 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center text-xs text-slate-400 text-center">
                        Belum ada gambar
                    </div>
                </div>
                <div class="flex-1">
                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadQris($event)"
                           class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-emerald-800 file:cursor-pointer file:transition">
                    <p class="text-xs text-slate-500 mt-2">JPG, PNG, atau WebP • Maks 2 MB</p>
                    <button type="button" x-show="qrisUrl" x-cloak @click="removeQris()" :disabled="qrisUploading"
                            class="mt-3 text-xs font-bold text-red-600 border border-red-300 rounded-lg px-3 py-1.5 hover:bg-red-50 transition disabled:opacity-50">
                        Hapus Gambar
                    </button>
                </div>
            </div>
        </div>

        {{-- Save Credentials --}}
        <button @click="saveCredentials()" :disabled="credentialsSaving"
                :class="credentialsSaving ? 'bg-slate-300 cursor-wait' : 'bg-emerald-700 hover:bg-emerald-800'"
                class="w-full font-bold text-white px-4 py-3 rounded-lg text-base transition">
            <span x-text="credentialsSaving ? 'Menyimpan…' : 'Simpan Semua Pengaturan Pembayaran'"></span>
        </button>

    </div>

    {{-- TAB: NOTIFICATIONS --}}
    <div x-show="activeTab === 'notifications'" x-cloak class="space-y-6">

        {{-- Fonnte WhatsApp --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Fonnte WhatsApp API</h3>
            <p class="text-sm text-slate-600 mt-1">Untuk notifikasi booking, pengingat check-in, dan update pembayaran via WhatsApp.</p>
            <div class="mt-4">
                <label class="text-xs font-semibold text-slate-700">API Token</label>
                <input type="password" x-model="credentials.fonnte.token" placeholder="Dapatkan dari dashboard.fonnte.com"
                       class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <p class="text-xs text-slate-500 mt-2">Token akan dienkripsi. Biarkan kosong jika tidak ingin menggunakan WhatsApp.</p>
            </div>
        </div>

        {{-- Telegram Bot --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Telegram Bot</h3>
            <p class="text-sm text-slate-600 mt-1">Untuk laporan harian, error alerts, dan notifikasi penting ke admin.</p>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="text-xs font-semibold text-slate-700">Bot Token</label>
                    <input type="password" x-model="credentials.telegram.bot_token" placeholder="Format: 1234567890:ABCDefGHIjklmnoPQRstUvwxyz"
                           class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-xs text-slate-500 mt-1">Dapatkan dari <code class="bg-slate-100 px-1.5 py-0.5 rounded text-xs">@BotFather</code></p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-700">Chat ID Admin</label>
                    <input type="text" x-model="credentials.telegram.chat_id" placeholder="Contoh: -1001234567890 atau 987654321"
                           class="mt-2 w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-xs text-slate-500 mt-1">ID chat personal atau group admin. Dapatkan dari <code class="bg-slate-100 px-1.5 py-0.5 rounded text-xs">@userinfobot</code></p>
                </div>
            </div>
        </div>

        {{-- Save --}}
        <button @click="saveCredentials()" :disabled="credentialsSaving"
                :class="credentialsSaving ? 'bg-slate-300 cursor-wait' : 'bg-emerald-700 hover:bg-emerald-800'"
                class="w-full font-bold text-white px-4 py-3 rounded-lg text-base transition">
            <span x-text="credentialsSaving ? 'Menyimpan…' : 'Simpan Kredensial Notifikasi'"></span>
        </button>

    </div>

    {{-- TAB: INFO --}}
    <div x-show="activeTab === 'info'" x-cloak class="space-y-6">

        {{-- What Happens --}}
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6">
            <h3 class="font-bold text-blue-900 flex items-center gap-2">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                Saat Maintenance Aktif
            </h3>
            <ul class="mt-3 space-y-2 text-sm text-blue-800">
                <li class="flex gap-2">
                    <span class="shrink-0">📱</span>
                    <span><strong>Publik & Staf</strong> → Melihat halaman "Sedang dalam Perbaikan"</span>
                </li>
                <li class="flex gap-2">
                    <span class="shrink-0">🔐</span>
                    <span><strong>Login</strong> → Hanya admin yang berhasil masuk; kasir & check-in ditolak</span>
                </li>
                <li class="flex gap-2">
                    <span class="shrink-0">⚙️</span>
                    <span><strong>Admin</strong> → Akses penuh ke semua fitur admin</span>
                </li>
                <li class="flex gap-2">
                    <span class="shrink-0">📡</span>
                    <span><strong>API Publik</strong> → Mengembalikan HTTP 503 Service Unavailable</span>
                </li>
            </ul>
        </div>

        {{-- Integration Guide --}}
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-6">
            <h3 class="font-bold text-emerald-900">📚 Panduan Integrasi</h3>
            <div class="mt-3 space-y-3 text-sm text-emerald-800">
                <details class="cursor-pointer">
                    <summary class="font-semibold hover:text-emerald-900">Bagaimana cara mendapatkan token Fonnte?</summary>
                    <p class="mt-2 text-emerald-700">Kunjungi <a href="https://dashboard.fonnte.com" target="_blank" class="underline">dashboard.fonnte.com</a>, login, buka "Integrations" → "API" dan salin token API Anda.</p>
                </details>
                <details class="cursor-pointer">
                    <summary class="font-semibold hover:text-emerald-900">Bagaimana cara membuat Telegram Bot?</summary>
                    <p class="mt-2 text-emerald-700">Chat dengan <code class="bg-white px-1.5 py-0.5 rounded">@BotFather</code> di Telegram, ketik <code class="bg-white px-1.5 py-0.5 rounded">/newbot</code>, ikuti instruksi untuk mendapatkan token.</p>
                </details>
                <details class="cursor-pointer">
                    <summary class="font-semibold hover:text-emerald-900">Di mana mencari Midtrans credentials?</summary>
                    <p class="mt-2 text-emerald-700">Login ke <a href="https://midtrans.com" target="_blank" class="underline">midtrans.com</a>, buka Dashboard → Settings → API Keys untuk mendapatkan Server Key & Client Key.</p>
                </details>
            </div>
        </div>

        {{-- Test Connections --}}
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-6">
            <h3 class="font-bold text-slate-900">🧪 Uji Koneksi</h3>
            <p class="text-sm text-slate-600 mt-2">Fitur uji koneksi akan tersedia di versi mendatang untuk memvalidasi semua kredensial yang telah disimpan.</p>
        </div>

    </div>

</div>

<script>
function maintenancePage() {
    return {
        activeTab: 'maintenance',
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

        showToast(msg, isError = false) {
            this.toast = { message: msg, isError };
            setTimeout(() => { this.toast.message = ''; }, 4000);
        },

        async toggle() {
            this.saving = true;
            try {
                const res = await fetch('/api/admin/maintenance', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ enabled: !this.enabled }),
                });
                if (res.ok) {
                    this.enabled = !this.enabled;
                    this.showToast(this.enabled ? 'Maintenance diaktifkan.' : 'Maintenance dimatikan.');
                } else {
                    this.showToast('Gagal mengubah status maintenance.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.saving = false;
        },

        async saveMessage() {
            this.saving = true;
            try {
                const res = await fetch('/api/admin/maintenance', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ message: this.message }),
                });
                if (res.ok) {
                    this.showToast('Pesan maintenance berhasil disimpan.');
                } else {
                    this.showToast('Gagal menyimpan pesan.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.saving = false;
        },

        async saveHours() {
            this.hoursSaving = true;
            try {
                const res = await fetch('/api/admin/settings/operating-hours', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify(this.hours),
                });
                if (res.ok) {
                    this.showToast('Jam operasional berhasil disimpan.');
                } else {
                    this.showToast('Gagal menyimpan jam operasional.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.hoursSaving = false;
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
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify(this.credentials),
                });
                if (res.ok) {
                    this.showToast('Kredensial berhasil disimpan.');
                } else {
                    this.showToast('Gagal menyimpan kredensial.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.credentialsSaving = false;
        },

        async loadBankSettings() {
            try {
                const res = await fetch('/api/admin/settings/bank', { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    this.bankSettings = await res.json();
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
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify(this.bankSettings),
                });
                if (res.ok) {
                    this.showToast('Data bank berhasil disimpan.');
                } else {
                    this.showToast('Gagal menyimpan data bank.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.bankSettingsSaving = false;
        },

        async uploadBankQr(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                this.showToast('Ukuran file tidak boleh lebih dari 2 MB.', true);
                return;
            }
            this.bankQrUploading = true;
            const form = new FormData();
            form.append('qr_code', file);
            try {
                const res = await fetch('/api/admin/settings/bank/upload-qr', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: form,
                });
                if (res.ok) {
                    const data = await res.json();
                    this.bankSettings.manual_payment_qr_url = data.qr_code_url;
                    this.showToast('QR code berhasil diunggah.');
                    event.target.value = '';
                } else {
                    this.showToast('Gagal mengunggah QR code.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.bankQrUploading = false;
        },

        async removeBankQr() {
            if (!confirm('Hapus QR code pembayaran?')) return;
            try {
                const res = await fetch('/api/admin/settings/bank/delete-qr', {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                if (res.ok) {
                    this.bankSettings.manual_payment_qr_url = '';
                    this.showToast('QR code berhasil dihapus.');
                } else {
                    this.showToast('Gagal menghapus QR code.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
        },

        async loadQris() {
            try {
                const res = await fetch('/api/admin/settings/qris', { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.qrisUrl = data.qris_url || '';
                }
            } catch (e) {
                console.error('Gagal memuat QRIS:', e);
            }
        },

        async uploadQris(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                this.showToast('Ukuran file tidak boleh lebih dari 2 MB.', true);
                return;
            }
            this.qrisUploading = true;
            const form = new FormData();
            form.append('qris_image', file);
            try {
                const res = await fetch('/api/admin/settings/upload-qris', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: form,
                });
                if (res.ok) {
                    const data = await res.json();
                    this.qrisUrl = data.qris_url;
                    this.showToast('QRIS kasir berhasil diunggah.');
                    event.target.value = '';
                } else {
                    this.showToast('Gagal mengunggah QRIS.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
            this.qrisUploading = false;
        },

        async removeQris() {
            if (!confirm('Hapus gambar QRIS kasir?')) return;
            try {
                const res = await fetch('/api/admin/settings/delete-qris', {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                if (res.ok) {
                    this.qrisUrl = '';
                    this.showToast('QRIS kasir berhasil dihapus.');
                } else {
                    this.showToast('Gagal menghapus QRIS.', true);
                }
            } catch (e) {
                this.showToast('Error: ' + e.message, true);
            }
        },
    };
}
</script>
@endsection

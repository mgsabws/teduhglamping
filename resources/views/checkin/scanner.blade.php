<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Scanner Check-in &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body class="bg-teal-950 min-h-screen text-gray-100 antialiased">

<div x-data="scannerPage()" x-init="init()" class="min-h-screen flex flex-col">

    {{-- Notifikasi scan --}}
    <div x-show="toast.show" x-cloak x-transition
         :class="toast.type === 'success' ? 'bg-green-600 border-green-400 text-white' : 'bg-red-600 border-red-400 text-white'"
         class="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-[calc(100%-2rem)] max-w-lg border rounded-xl px-4 py-3 shadow-2xl">
        <div class="flex items-start gap-3">
            <div class="leading-none"><x-icon name="check-circle" x-show="toast.type === 'success'" x-cloak class="w-6 h-6 text-green-400" /><x-icon name="x-circle" x-show="toast.type !== 'success'" x-cloak class="w-6 h-6 text-red-400" /></div>
            <div class="min-w-0">
                <p class="font-extrabold text-sm sm:text-base" x-text="toast.title"></p>
                <p class="text-xs sm:text-sm opacity-95 mt-0.5" x-text="toast.message"></p>
            </div>
        </div>
    </div>

    {{-- Top bar --}}
    <header class="bg-teal-900/60 border-b border-teal-800 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30 backdrop-blur">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-teal-500 text-teal-950 rounded-xl flex items-center justify-center"><x-icon name="camera" class="w-5 h-5" /></div>
            <div>
                <p class="font-extrabold leading-tight">Scanner Check-in</p>
                <p class="text-[11px] text-teal-300">SIRESTEDUH &middot; Petugas</p>
            </div>
        </div>
        <div class="flex items-center gap-3 text-sm">
            <span class="hidden sm:block text-teal-200">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-red-300 hover:text-red-100 font-semibold transition">Keluar</button>
            </form>
        </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5 sm:py-8 space-y-4">
        {{-- Widget status hari ini --}}
        <section class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <div class="rounded-xl border border-teal-800 bg-teal-900/40 p-3 shadow-sm">
                <p class="text-[10px] font-semibold text-teal-300">Check-in Hari Ini</p>
                <p class="mt-0.5 text-xl font-extrabold tabular-nums text-green-400" x-text="checkedInToday">0</p>
                <p class="text-[10px] text-teal-500">tiket tervalidasi</p>
            </div>
            <div class="rounded-xl border border-teal-800 bg-teal-900/40 p-3 shadow-sm">
                <p class="text-[10px] font-semibold text-teal-300">Berhasil (Sesi)</p>
                <p class="mt-0.5 text-xl font-extrabold tabular-nums text-teal-100" x-text="successCount">0</p>
                <p class="text-[10px] text-teal-500">scan sukses</p>
            </div>
            <div class="rounded-xl border border-teal-800 bg-teal-900/40 p-3 shadow-sm">
                <p class="text-[10px] font-semibold text-teal-300">Gagal (Sesi)</p>
                <p class="mt-0.5 text-xl font-extrabold tabular-nums text-red-300" x-text="failCount">0</p>
                <p class="text-[10px] text-teal-500">scan gagal</p>
            </div>
            <div class="rounded-xl border border-teal-800 bg-teal-900/40 p-3 shadow-sm">
                <p class="text-[10px] font-semibold text-teal-300">Tiket Terjual Hari Ini</p>
                <p class="mt-0.5 text-xl font-extrabold tabular-nums text-amber-300" x-text="ticketsSoldToday">0</p>
                <p class="text-[10px] text-teal-500 truncate">POS + online · pesanan: <a href="{{ route('checkin.officer.pesanan') }}" class="text-teal-300 underline">antrean</a></p>
            </div>
        </section>

        <div class="grid lg:grid-cols-2 gap-5 items-start">
        {{-- ===== LEFT: Camera ===== --}}
        <section class="bg-teal-900/40 border border-teal-800 rounded-xl overflow-hidden shadow-2xl">
            <div class="px-5 pt-5 pb-4 flex items-center justify-between">
                <div>
                    <h1 class="font-bold text-lg">Scan QR Tiket</h1>
                    <p class="text-xs text-teal-300">Arahkan kamera ke QR code pada e-tiket tamu.</p>
                </div>
                <span class="flex items-center gap-1.5 text-[11px] font-bold rounded-full px-3 py-1"
                      :class="cameraState === 'running' ? 'bg-green-500/15 text-green-300' : (cameraState === 'error' ? 'bg-red-500/15 text-red-300' : 'bg-yellow-500/15 text-yellow-300')">
                    <span class="w-2 h-2 rounded-full" :class="cameraState === 'running' ? 'bg-green-400 animate-pulse' : (cameraState === 'error' ? 'bg-red-400' : 'bg-yellow-400 animate-pulse')"></span>
                    <span x-text="cameraState === 'running' ? 'KAMERA AKTIF' : (cameraState === 'error' ? 'KAMERA ERROR' : 'MENYIAPKAN...')"></span>
                </span>
            </div>

            {{-- Camera viewport --}}
            <div class="relative mx-5 mb-4 rounded-xl overflow-hidden bg-black border border-teal-800">
                <div id="reader" class="w-full min-h-56 sm:min-h-72 lg:min-h-80 [&_video]:w-full [&_video]:rounded-xl"></div>
                <div class="pointer-events-none absolute inset-6">
                    <div class="absolute top-0 left-0 w-8 h-8 border-t-4 border-l-4 border-teal-400 rounded-tl-lg"></div>
                    <div class="absolute top-0 right-0 w-8 h-8 border-t-4 border-r-4 border-teal-400 rounded-tr-lg"></div>
                    <div class="absolute bottom-0 left-0 w-8 h-8 border-b-4 border-l-4 border-teal-400 rounded-bl-lg"></div>
                    <div class="absolute bottom-0 right-0 w-8 h-8 border-b-4 border-r-4 border-teal-400 rounded-br-lg"></div>
                </div>
            </div>

            <div x-show="cameraState === 'error'" x-cloak class="mx-5 mb-4 rounded-xl border border-red-500/40 bg-red-950/40 px-4 py-3 text-sm text-red-100">
                <p class="font-semibold text-red-200">Kamera tidak bisa digunakan</p>
                <p class="mt-1 text-xs leading-relaxed text-red-100/90" x-text="cameraError"></p>
            </div>

            <div class="px-5 pb-5 flex items-center gap-2">
                <button x-show="cameras.length > 1" @click="switchCamera()"
                        class="bg-teal-800 text-teal-100 text-sm font-semibold rounded-xl px-4 py-3 min-h-[44px] hover:bg-teal-700 transition">
                    Ganti Kamera
                </button>
                <p class="text-[11px] text-teal-400 leading-snug">Scanner aktif otomatis. Jika izin kamera gagal, gunakan input kode manual di bawah.</p>
            </div>

            <div class="border-t border-teal-800 px-5 py-4">
                <label for="manual_hash" class="text-[11px] font-semibold text-teal-300">Kode Order (SIRES-XXXX) atau kode tiket 64 karakter</label>
                <form @submit.prevent="validate(manualHash)" class="flex gap-2 mt-1.5">
                    <input id="manual_hash" type="text" x-model="manualHash" placeholder="e.g. SIRES-XXXXX atau 9f3a1b... (64 karakter)"
                           autocomplete="off" spellcheck="false"
                           class="flex-1 bg-teal-950/60 border border-teal-800 rounded-xl px-3 py-2.5 text-sm font-mono placeholder-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-400">
                    <button type="submit" :disabled="!manualHash.trim() || loading"
                            class="bg-teal-600 disabled:bg-teal-800 disabled:text-teal-600 text-white text-sm font-bold rounded-xl px-4 py-3 min-h-[44px] hover:bg-teal-500 transition">
                        Validasi
                    </button>
                </form>
                <label class="mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-teal-700 bg-teal-900/40 px-3 py-2.5 text-[11px] font-bold text-teal-300 transition hover:bg-teal-900 sm:w-auto">
                    📷 Scan dari Foto QR
                    <input type="file" accept="image/*" capture="environment" class="hidden" @change="scanPhoto($event)">
                </label>
                <p class="text-[10px] text-teal-500 mt-1.5">Foto QR tiket (kamera HP/gallery) — jalan walau kamera live diblokir browser/HTTP.</p>
                <p x-show="gunMode" x-cloak class="text-[10px] text-teal-400 mt-2">
                    🔫 Scanner gun USB terdeteksi — dekap kode di halaman ini (tanpa klik input), Enter memvalidasi otomatis.
                </p>
            </div>
        </section>

        {{-- ===== RIGHT: Result + history ===== --}}
        <section class="space-y-5">
            <div class="bg-teal-900/40 border border-teal-800 rounded-xl p-5 shadow-2xl min-h-64">
                <template x-if="!scanResult">
                    <div class="h-full flex flex-col items-center justify-center text-center py-8">
                        <div class="mb-4 opacity-60"><x-icon name="ticket" class="w-14 h-14 mx-auto" /></div>
                        <p class="font-bold text-lg text-teal-100">Menunggu Scan...</p>
                        <p class="text-sm text-teal-400 mt-1 max-w-xs">Arahkan QR tiket ke kamera, atau tempel kode manual.</p>
                    </div>
                </template>

                <template x-if="scanResult?.success">
                    <div class="text-center py-2">
                        <div class="w-20 h-20 bg-green-500 rounded-full flex items-center justify-center text-4xl mx-auto mb-4 shadow-lg shadow-green-500/30"><svg class="w-10 h-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
                        <h2 class="text-2xl font-extrabold text-green-300">Check-in Berhasil</h2>
                        <p class="text-sm text-green-100 mt-1">Tiket valid — tamu berhasil check-in.</p>
                        <p class="text-teal-100 font-semibold mt-2" x-text="scanResult.reservation?.visitor_name"></p>
                        <dl class="mt-4 grid grid-cols-2 gap-2 text-left text-sm bg-green-950/30 border border-green-700/50 rounded-xl p-4">
                            <div>
                                <dt class="text-[10px] text-green-300/80 font-semibold">Order Code</dt>
                                <dd class="font-mono font-bold text-green-50" x-text="scanResult.reservation?.order_code"></dd>
                            </div>
                            <div>
                                <dt class="text-[10px] text-green-300/80 font-semibold">Unit</dt>
                                <dd class="font-semibold text-green-50" x-text="scanResult.reservation?.unit_name ?? 'Tiket Masuk'"></dd>
                            </div>
                            <div>
                                <dt class="text-[10px] text-green-300/80 font-semibold">Check-in</dt>
                                <dd class="text-green-50" x-text="scanResult.reservation?.check_in_date + (scanResult.reservation?.check_in_time ? ' ' + scanResult.reservation.check_in_time : '')"></dd>
                            </div>
                            <div>
                                <dt class="text-[10px] text-green-300/80 font-semibold">Check-out</dt>
                                <dd class="text-green-50" x-text="scanResult.reservation?.check_out_date + (scanResult.reservation?.check_out_time ? ' ' + scanResult.reservation.check_out_time : '')"></dd>
                            </div>
                        </dl>
                        <p class="mt-4 text-xs text-teal-300">Scanner lanjut otomatis...</p>
                    </div>
                </template>

                <template x-if="scanResult && !scanResult.success">
                    <div class="text-center py-2">
                        <div class="w-20 h-20 bg-red-600 rounded-full flex items-center justify-center text-4xl mx-auto mb-4 shadow-lg shadow-red-500/30"><svg class="w-10 h-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></div>
                        <h2 class="text-2xl font-extrabold text-red-300" x-text="scanResult.status === 'used' ? 'Tiket Sudah Digunakan' : 'Tiket Tidak Valid'"></h2>
                        <p class="text-sm text-red-100 mt-1" x-text="scanResult.message ?? 'Tiket tidak valid.'"></p>
                        <template x-if="scanResult.reservation">
                            <dl class="mt-4 grid grid-cols-2 gap-2 text-left text-sm bg-red-950/40 border border-red-700/50 rounded-xl p-4">
                                <div>
                                    <dt class="text-[10px] text-red-200/80 font-semibold">Order Code</dt>
                                    <dd class="font-mono font-bold text-red-50" x-text="scanResult.reservation?.order_code"></dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] text-red-200/80 font-semibold">Nama</dt>
                                    <dd class="font-semibold text-red-50" x-text="scanResult.reservation?.visitor_name ?? '-'"></dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="text-[10px] text-red-200/80 font-semibold">Unit</dt>
                                    <dd class="text-red-50" x-text="scanResult.reservation?.unit_name ?? '-'"></dd>
                                </div>
                            </dl>
                        </template>
                        <p class="text-[11px] text-red-200/80 mt-3" x-text="scanResult.status === 'used' ? 'Tiket ini sudah pernah dipakai untuk check-in.' : 'Periksa kembali QR/kode tiket.'"></p>
                        <p class="mt-4 text-xs text-teal-300">Scanner lanjut otomatis...</p>
                    </div>
                </template>
            </div>

            <div class="bg-teal-900/40 border border-teal-800 rounded-xl p-5">
                <h2 class="font-bold text-sm text-teal-300 mb-2">Riwayat Sesi Ini</h2>
                <p x-show="history.length === 0" class="text-sm text-teal-500 py-3">Belum ada tiket dipindai.</p>
                <ul class="divide-y divide-teal-800 max-h-52 overflow-y-auto">
                    <template x-for="item in history" :key="item.id">
                        <li class="py-2.5 flex items-center gap-3">
                            <x-icon name="check-circle" x-show="item.success" x-cloak class="w-4 h-4 shrink-0 text-green-400" /><x-icon name="x-circle" x-show="!item.success" x-cloak class="w-4 h-4 shrink-0 text-red-400" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold truncate" x-text="item.order_code ?? '—'"></p>
                                <p class="text-[11px] text-teal-400 truncate" x-text="item.label + ' · ' + item.time"></p>
                            </div>
                            <button type="button" x-show="item.success && item.order_code" x-cloak @click="undoCheckin(item)"
                                    title="Batalkan check-in (scan salah)"
                                    class="shrink-0 rounded-lg border border-red-500/40 px-2 py-1 text-[10px] font-bold text-red-300 hover:bg-red-500/10 active:scale-95 transition">
                                ↩ Undo
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </section>
        </div>
    </main>

    @include('checkin.partials.bottomnav')
    <div class="h-16 shrink-0"></div>
</div>

<script>
function scannerPage() {
    return {
        scanResult: null,
        isError: false,
        manualHash: '',
        loading: false,
        cameraState: 'starting',
        cameraError: '',
        cameras: [],
        activeCameraId: null,
        scanner: null,
        history: [],
        checkedInToday: 0,
        ticketsSoldToday: 0,
        toast: { show: false, type: 'success', title: '', message: '' },
        resetTimer: null,
        statsTimer: null,
        audioCtx: null,
        // Scanner gun USB (keyboard wedge): buffer ketukan cepat + Enter = validasi.
        gunBuffer: '',
        gunLastKey: 0,
        gunMode: false,
        wakeLockSentinel: null,

        init() {
            this.$nextTick(() => this.startCamera());
            this.loadStats();
            this.requestWakeLock();
            document.addEventListener('keydown', this.onGunKeydown);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') this.requestWakeLock();
            });
            if (!this.statsTimer) {
                this.statsTimer = setInterval(() => {
                    if (!document.hidden) this.loadStats();
                }, 15000);
            }
        },

        get successCount() { return this.history.filter((h) => h.success).length; },
        get failCount() { return this.history.filter((h) => !h.success).length; },

        // Layar tetap menyala selama gerbang dipakai (re-akuisisi saat tab kembali aktif).
        async requestWakeLock() {
            try {
                if ('wakeLock' in navigator) {
                    this.wakeLockSentinel = await navigator.wakeLock.request('screen');
                }
            } catch (e) {}
        },

        // Scanner gun USB mengetik sangat cepat diakhiri Enter — bedakan dari
        // ketukan manusia (>150 ms jeda = reset buffer; <8 karakter = abaikan).
        onGunKeydown(event) {
            const tag = (event.target?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            const now = Date.now();
            if (now - this.gunLastKey > 150) this.gunBuffer = '';
            this.gunLastKey = now;

            if (event.key === 'Enter') {
                const code = this.gunBuffer.trim();
                this.gunBuffer = '';
                if (code.length >= 8 && !this.loading) {
                    this.gunMode = true;
                    this.validate(code);
                }
                return;
            }

            if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                this.gunBuffer += event.key;
                if (this.gunBuffer.length > 80) this.gunBuffer = this.gunBuffer.slice(-80);
            }
        },

        async undoCheckin(item) {
            if (!item.order_code || this.loading) return;
            if (!confirm('Batalkan check-in ' + item.order_code + '? Tiket kembali bisa discan.')) return;

            try {
                const res = await fetch('/api/checkin/undo', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                    },
                    body: JSON.stringify({ order_code: item.order_code }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    item.success = false;
                    item.label = 'Dibatalkan oleh petugas';
                    this.checkedInToday = Math.max(0, this.checkedInToday - 1);
                    this.toast = { show: true, type: 'success', title: 'Check-in Dibatalkan', message: data.message || '' };
                } else {
                    this.toast = { show: true, type: 'danger', title: 'Gagal Membatalkan', message: data.message || 'Coba lagi.' };
                }
                setTimeout(() => { this.toast.show = false; }, 3200);
                this.loadStats();
            } catch (e) {
                this.toast = { show: true, type: 'danger', title: 'Koneksi Gagal', message: 'Periksa jaringan petugas.' };
                setTimeout(() => { this.toast.show = false; }, 3200);
            }
        },

        async loadStats() {
            // Angka gerbang dari /api/checkin/stats (jumlah tiket & check-in —
            // bukan omzet; keuangan adalah wilayah admin/kasir).
            try {
                const sRes = await fetch('/api/checkin/stats', { headers: { 'Accept': 'application/json' } });
                if (sRes.ok) {
                    const sd = await sRes.json();
                    this.checkedInToday = sd.checked_in_today ?? 0;
                    this.ticketsSoldToday = sd.tickets_sold_today ?? 0;
                }
            } catch (e) {}
        },

        async startCamera() {
            this.cameraState = 'starting';
            this.cameraError = '';

            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                this.cameraState = 'error';
                this.cameraError = 'Browser Android memblokir kamera pada alamat HTTP (tidak aman). Gunakan HTTPS/tunnel (mis. cloudflared/ngrok) ke server ini, atau di Chrome Android buka chrome://flags → aktifkan "Insecure origins treated as secure" lalu tambahkan ' + window.location.origin + ' dan restart Chrome. Sementara itu gunakan input kode manual di bawah.';
                return;
            }

            if (typeof Html5Qrcode === 'undefined') {
                this.cameraState = 'error';
                this.cameraError = 'Pustaka scanner gagal dimuat (cek koneksi internet). Gunakan input kode manual di bawah.';
                return;
            }

            try {
                this.cameras = await Html5Qrcode.getCameras();
            } catch (e) {
                this.cameras = [];
            }

            if (!this.scanner) {
                this.scanner = new Html5Qrcode('reader', { verbose: false });
            }

            const cameraConfig = this.activeCameraId
                ? { deviceId: { exact: this.activeCameraId } }
                : { facingMode: 'environment' };

            try {
                await this.scanner.start(
                    cameraConfig,
                    { fps: 10, qrbox: { width: 240, height: 240 }, aspectRatio: 1.0 },
                    (decodedText) => this.onScan(decodedText),
                    () => {}
                );
                this.cameraState = 'running';
            } catch (e) {
                this.cameraState = 'error';
                const msg = (e && (e.name || e.message)) ? String(e.name || e.message) : '';
                if (/NotAllowed|Permission/i.test(msg)) {
                    this.cameraError = 'Izin kamera ditolak. Izinkan akses kamera untuk situs ini di pengaturan browser, lalu muat ulang halaman.';
                    return;
                }
                this.cameraError = 'Tidak bisa mengakses kamera. Periksa izin browser (atau gunakan input manual).';
                setTimeout(() => { if (this.cameraState === 'error') this.startCamera(); }, 4000);
            }
        },

        async switchCamera() {
            if (this.cameras.length < 2) return;
            const currentIndex = this.cameras.findIndex(c => c.id === this.activeCameraId);
            const next = this.cameras[(currentIndex + 1) % this.cameras.length];
            this.activeCameraId = next.id;
            try { await this.scanner.stop(); } catch (e) {}
            await this.startCamera();
        },

        onScan(decodedText) {
            if (this.scanResult || this.loading) return;
            try { this.scanner.pause(true); } catch (e) {}
            this.validate(decodedText);
        },

        // Fallback saat kamera live diblokir (HTTP/challenge browser): decode
        // QR langsung dari foto tiket (kamera OS-native / galeri) — html5-qrcode
        // scanFile() bekerja tanpa getUserMedia.
        async scanPhoto(event) {
            const file = event.target.files && event.target.files[0];
            event.target.value = '';
            if (!file || this.scanResult || this.loading) return;

            if (typeof Html5Qrcode === 'undefined') {
                this.cameraState = 'error';
                this.cameraError = 'Pustaka scanner gagal dimuat (cek koneksi internet). Gunakan input kode manual di bawah.';
                return;
            }

            this.cameraState = 'starting';
            this.cameraError = '';
            try {
                const decoder = new Html5Qrcode('reader', { verbose: false });
                const text = await decoder.scanFile(file, false);
                this.onScan((text || '').trim());
            } catch (e) {
                this.cameraState = 'error';
                this.cameraError = 'QR tidak terbaca dari foto tersebut — coba foto lebih dekat/tajam, atau ketik kode manual di bawah.';
            }
        },

        async validate(code) {
            code = (code || '').trim();
            if (!code || this.loading) return;

            // GuardQR: yang discan bukan tiket — arahkan dengan jelas.
            // Check-in HANYA menerima QR tiket (hash 64 heks) / order code;
            // QR produk (/produk/) & URL lain = QR pembelian, bukan tiket.
            if (/\/produk\//.test(code) || /^https?:\/\//i.test(code)) {
                const data = {
                    success: false,
                    status: 'invalid',
                    message: /\/produk\//.test(code)
                        ? 'Ini QR PRODUK — untuk pembelian di kasir, bukan check-in. Silakan scan QR tiket reservasi atau ketik order code (SIRES-XXXX).'
                        : 'Ini QR tautan web — check-in hanya menerima QR tiket reservasi atau order code (SIRES-XXXX).',
                };
                this.scanResult = data;
                this.isError = true;
                this.pushHistory(data);
                this.showScanToast(data);
                this.playScanSound(false);
                if (navigator.vibrate) navigator.vibrate([250, 100, 250]);
                this.scheduleReset(3500);
                this.manualHash = '';
                return;
            }

            // 64 heksadesimal = hash tiket (scan QR); selain itu = order code (SIRES-XXXX).
            const isHash = /^[a-fA-F0-9]{64}$/.test(code);
            const payload = isHash ? { hash: code } : { order_code: code };

            this.loading = true;
            try {
                const res = await fetch('/api/checkin/validate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                this.scanResult = data;
                this.isError = !data.success;
                this.pushHistory(data);
                this.showScanToast(data);
                this.playScanSound(!!data.success);
                if (data.success) {
                    this.checkedInToday++;
                    if (navigator.vibrate) navigator.vibrate([80, 50, 80]);
                } else if (navigator.vibrate) {
                    navigator.vibrate([250, 100, 250]);
                }
                this.scheduleReset(data.success ? 2800 : 3500);
            } catch (e) {
                const data = { success: false, status: 'error', message: 'Koneksi gagal. Periksa jaringan petugas.' };
                this.scanResult = data;
                this.isError = true;
                this.pushHistory(data);
                this.showScanToast(data);
                this.playScanSound(false);
                this.scheduleReset(3500);
            } finally {
                this.loading = false;
                this.manualHash = '';
            }
        },

        showScanToast(data) {
            if (data.success) {
                const name = data.reservation?.visitor_name ? ` - ${data.reservation.visitor_name}` : '';
                this.toast = { show: true, type: 'success', title: 'Check-in Berhasil', message: `Tiket valid${name}.` };
            } else if (data.status === 'used') {
                const who = data.reservation?.visitor_name || data.reservation?.order_code || 'Tiket ini';
                this.toast = { show: true, type: 'danger', title: 'Tiket Sudah Digunakan', message: `${who} sudah pernah dipakai check-in.` };
            } else {
                this.toast = { show: true, type: 'danger', title: 'Tiket Tidak Valid', message: data.message || 'Tiket tidak ditemukan atau tidak valid.' };
            }
            setTimeout(() => { this.toast.show = false; }, 3200);
        },

        scheduleReset(ms) {
            if (this.resetTimer) clearTimeout(this.resetTimer);
            this.resetTimer = setTimeout(() => this.resetScan(), ms);
        },

        ensureAudio() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return null;
                if (!this.audioCtx) this.audioCtx = new Ctx();
                if (this.audioCtx.state === 'suspended') this.audioCtx.resume();
                return this.audioCtx;
            } catch (e) {
                return null;
            }
        },

        playScanSound(success) {
            const ctx = this.ensureAudio();
            if (!ctx) return;
            try {
                const now = ctx.currentTime;
                const tones = success
                    ? [[880, 0, 0.14], [1174.66, 0.12, 0.22]]
                    : [[220, 0, 0.18], [185, 0.22, 0.28]];
                tones.forEach(([freq, delay, dur]) => {
                    const o = ctx.createOscillator();
                    const g = ctx.createGain();
                    o.type = success ? 'sine' : 'triangle';
                    o.frequency.value = freq;
                    g.gain.setValueAtTime(0.001, now + delay);
                    g.gain.exponentialRampToValueAtTime(success ? 0.09 : 0.08, now + delay + 0.02);
                    g.gain.exponentialRampToValueAtTime(0.001, now + delay + dur);
                    o.connect(g);
                    g.connect(ctx.destination);
                    o.start(now + delay);
                    o.stop(now + delay + dur);
                });
            } catch (e) {}
        },

        pushHistory(data) {
            this.history.unshift({
                id: Date.now(),
                success: !!data.success,
                order_code: data.reservation?.order_code ?? null,
                label: data.success ? (data.reservation?.visitor_name ?? 'Tamu') : (data.message ?? 'Gagal'),
                time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
            });
            this.history = this.history.slice(0, 10);
        },

        resetScan() {
            if (this.resetTimer) { clearTimeout(this.resetTimer); this.resetTimer = null; }
            this.scanResult = null;
            this.isError = false;
            try { this.scanner?.resume(); } catch (e) {}
        },

    };
}
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Status Reservasi &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        html, body { height: 100%; }

        /* ===== Animasi bergerak ala robot/chatbot ===== */
        @keyframes robot-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-7px); }
        }
        @keyframes robot-tilt {
            0%, 100% { transform: rotate(0deg); }
            33% { transform: rotate(-6deg); }
            66% { transform: rotate(6deg); }
        }
        @keyframes qr-scan {
            0% { top: 6%; opacity: 0; }
            12% { opacity: 1; }
            88% { opacity: 1; }
            100% { top: 94%; opacity: 0; }
        }
        @keyframes bubble-in {
            0% { transform: scale(0.6) translateY(8px); opacity: 0; }
            60% { transform: scale(1.06) translateY(-2px); }
            100% { transform: scale(1) translateY(0); opacity: 1; }
        }
        @keyframes anim-rise {
            0% { transform: translateY(16px); opacity: 0; }
            100% { transform: translateY(0); opacity: 1; }
        }
        @keyframes anim-pop {
            0% { transform: scale(0.85); opacity: 0; }
            65% { transform: scale(1.04); }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes dot-pulse {
            0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55); }
            70% { box-shadow: 0 0 0 9px rgba(22, 163, 74, 0); }
            100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }
        @keyframes glow-soft {
            0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.0); }
            50% { box-shadow: 0 0 22px 2px rgba(16, 185, 129, 0.28); }
        }

        .robot-float { animation: robot-float 2.6s ease-in-out infinite; }
        .robot-face.robot-think { animation: robot-tilt 1.1s ease-in-out infinite; }
        .bubble-in { animation: bubble-in 0.45s cubic-bezier(0.34, 1.56, 0.64, 1) both; }
        .anim-rise { animation: anim-rise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .anim-pop { animation: anim-pop 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) both; }
        .qr-scan-line {
            position: absolute;
            left: 10%;
            right: 10%;
            height: 3px;
            border-radius: 999px;
            background: linear-gradient(90deg, transparent, #22c55e 30%, #a3e635 50%, #22c55e 70%, transparent);
            box-shadow: 0 0 12px rgba(34, 197, 94, 0.65);
            animation: qr-scan 2.4s ease-in-out infinite;
            pointer-events: none;
        }
        .step-dot-active { animation: dot-pulse 1.6s ease-out infinite; }
        .glow-soft { animation: glow-soft 2.4s ease-in-out infinite; }

        @media (prefers-reduced-motion: reduce) {
            .robot-float, .robot-face.robot-think, .bubble-in, .anim-rise, .anim-pop,
            .qr-scan-line, .step-dot-active, .glow-soft { animation: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">

<div class="max-w-xl mx-auto px-4 py-8 sm:py-12" x-data="statusSearch()">
    {{-- ===== Mascot robot + gelembung bicara ===== --}}
    <div class="flex items-center gap-3 mb-7">
        <div class="shrink-0 relative">
            <div class="robot-float w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-gradient-to-br from-green-600 to-teal-600 ring-2 ring-lime-300/50 shadow-lg shadow-green-700/30 flex items-center justify-center p-1.5">
                <div class="robot-face w-full h-full select-none" :class="searching ? 'robot-think' : ''">
                    <x-bot-mascot size="w-full h-full" />
                </div>
            </div>
            <span x-show="searching" class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-lime-400 ring-2 ring-white animate-ping"></span>
        </div>
        <div class="flex-1 min-w-0">
            <template x-for="bubble in [robotMessage]" :key="bubble">
                <div class="bubble-in inline-block max-w-full bg-white border border-green-100 rounded-xl rounded-bl-md px-4 py-2.5 shadow-sm">
                    <p class="text-sm text-gray-700 leading-snug" x-text="bubble"></p>
                </div>
            </template>
            <div x-show="searching" class="flex gap-1.5 mt-2 ml-1">
                <span class="w-2 h-2 rounded-full bg-green-500 animate-bounce"></span>
                <span class="w-2 h-2 rounded-full bg-green-500 animate-bounce [animation-delay:150ms]"></span>
                <span class="w-2 h-2 rounded-full bg-green-500 animate-bounce [animation-delay:300ms]"></span>
            </div>
        </div>
    </div>

    <div data-scroll-reveal class="text-center mb-6">
        <span class="inline-flex items-center gap-2 text-[10px] sm:text-[11px] font-bold text-green-700 bg-white ring-1 ring-green-100 rounded-full px-3 py-1.5 mb-3 shadow-sm">
            <span class="tech-dot w-2 h-2 rounded-full bg-green-500"></span>
            Lacak Order Code
        </span>
        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-green-900">Status Reservasi</h1>
        <p class="text-gray-500 mt-1 text-sm">Cari order code untuk melihat status pembayaran &amp; check-in</p>
    </div>

    <div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        {{-- ===== Form pencarian ===== --}}
        <div x-show="!found" x-cloak>
            <div class="mb-4">
                <label for="order_code" class="block text-xs font-semibold text-gray-500 mb-1">Order Code *</label>
                <input id="order_code" type="text" x-model="orderCode" @keydown.enter="search()"
                       placeholder="Gunakan order code hasil checkout (mis. SIRES-XXXXX)"
                       class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-green-600 focus:outline-none text-sm">
            </div>
            <button @click="search()"
                    :disabled="!orderCode.trim() || searching"
                    class="w-full bg-green-700 text-white font-semibold py-3 rounded-xl hover:bg-green-800 active:scale-95 transition-all duration-200 disabled:opacity-50 disabled:translate-y-0 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <span x-show="!searching" class="inline-flex items-center gap-1.5"><x-icon name="search" class="w-4 h-4" /> Cari Status</span>
                <template x-if="searching">
                    <span class="inline-flex items-center gap-1.5">
                        Mencari
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-bounce"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-bounce [animation-delay:150ms]"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-bounce [animation-delay:300ms]"></span>
                    </span>
                </template>
            </button>
            <div x-show="error" x-cloak class="mt-4 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm anim-pop" x-text="error"></div>
        </div>

        {{-- ===== Hasil: animasi naik bertahap ala panel chatbot ===== --}}
        <div x-show="found" x-cloak class="space-y-5 border-t border-gray-100 pt-5">

            {{-- Timeline proses bergerak --}}
            <div class="anim-rise anim-delay-40">
                <div class="flex items-center">
                    <template x-for="(step, i) in steps" :key="step.label">
                        <div class="flex-1 flex flex-col items-center relative">
                            <template x-if="i > 0">
                                <div class="absolute top-[13px] left-[-50%] w-full h-0.5 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-green-500 transition-all duration-700"
                                         :style="step.done ? 'width: 100%' : (step.reached ? 'width: 55%' : 'width: 0%')"></div>
                                </div>
                            </template>
                            <div class="relative z-10 w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-bold transition-all duration-300"
                                 :class="step.done ? 'bg-green-600 text-white' : (step.reached ? 'bg-lime-400 text-green-950 step-dot-active' : 'bg-gray-200 text-gray-400')">
                                <span x-text="step.done ? '✓' : (i + 1)"></span>
                            </div>
                            <span class="mt-1.5 text-[10px] sm:text-[11px] font-semibold text-center leading-tight px-1"
                                  :class="step.done || step.reached ? 'text-green-800' : 'text-gray-400'"
                                  x-text="step.label"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Badge status --}}
            <div class="anim-rise flex flex-wrap items-center gap-x-3 gap-y-1.5 anim-delay-120">
                <span class="inline-flex items-center gap-2 text-sm px-3 py-1.5 rounded-full" :class="statusBadgeClass">
                    <span class="inline-flex items-center" x-html="statusIcon"></span>
                    <span x-text="statusLabel"></span>
                </span>
                <span class="text-xs text-gray-500">Update terakhir: <span class="font-semibold text-gray-700" x-text="statusAtHuman"></span></span>
            </div>

            {{-- Sukses pembatalan mandiri (tetap tampil setelah status berubah) --}}
            <div x-show="cancelSuccess" x-cloak class="anim-rise bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
                ✓ <span x-text="cancelSuccess"></span>
            </div>

            {{-- Detail pesanan --}}
            <div class="anim-rise grid gap-2.5 text-sm bg-gray-50 border border-gray-100 rounded-xl p-4 anim-delay-200">
                <div class="flex justify-between"><span class="text-gray-500">Order Code</span><span class="font-mono font-semibold text-gray-800" x-text="reservation.order_code"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Nama Tamu</span><span class="text-gray-800 text-right" x-text="reservation.visitor?.name ?? '-'"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Unit</span><span class="text-gray-800 text-right" x-text="reservation.unit?.name ?? '-'"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Check-in</span><span class="text-gray-800" x-text="formatDateTime(reservation.check_in_date, reservation.check_in_time)"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Check-out</span><span class="text-gray-800" x-text="formatDateTime(reservation.check_out_date, reservation.check_out_time)"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Total</span><span class="font-bold text-green-800" x-text="formatIDR(reservation.total_price)"></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Status Pembayaran</span><span :class="fmtStatusClass(payment?.status)" x-text="paymentLabel"></span></div>
            </div>

            {{-- Bukti pembayaran --}}
            <div x-show="proofUrl" class="anim-rise bg-white border border-gray-200 rounded-xl p-3 anim-delay-280">
                <img :src="proofUrl" class="max-w-full h-auto max-h-48 rounded border" alt="Bukti pembayaran">
            </div>

            <template x-if="payment?.status === 'pending'">
                <div class="anim-rise bg-yellow-50 border border-yellow-200 rounded-xl px-4 py-3 text-sm text-yellow-800 glow-soft">
                    ⏳ Menunggu verifikasi pembayaran. Tim kami akan memverifikasi dalam 1x24 jam.
                </div>
            </template>

            {{-- Batal mandiri (hanya reservasi pending / belum membayar) --}}
            <template x-if="reservation?.status === 'pending'">
                <div class="anim-rise bg-gray-50 border border-gray-200 rounded-xl p-4 anim-delay-280">
                    <p class="text-sm text-gray-600 mb-3">
                        Belum membayar? Reservasi bisa <b>dibatalkan sendiri</b> di sini — slot langsung dilepas.
                        Setelah membayar (unggah bukti), pembatalan harus melalui admin.
                    </p>
                    <button @click="cancelReservation()"
                            :disabled="cancelling"
                            class="w-full sm:w-auto bg-white border border-red-300 text-red-700 text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-red-50 active:scale-95 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!cancelling">✕ Batalkan Reservasi</span>
                        <span x-show="cancelling" x-cloak>Membatalkan…</span>
                    </button>
                    <div x-show="cancelError" x-cloak class="mt-3 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm" x-text="cancelError"></div>

                    <div class="mt-3 border-t border-gray-200 pt-3">
                        <p class="text-sm text-gray-600 mb-2">
                            <b>Ingin geser tanggal?</b> Durasi &amp; harga tetap sama — slot tanggal baru dicek ulang otomatis.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="date" x-model="rescheduleDate" :min="todayISO()"
                                   class="flex-1 border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none bg-white">
                            <button @click="reschedule()"
                                    :disabled="rescheduling || !rescheduleDate"
                                    class="sm:w-auto bg-green-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-green-800 active:scale-95 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-show="!rescheduling">📅 Geser Tanggal</span>
                                <span x-show="rescheduling" x-cloak>Menggeser…</span>
                            </button>
                        </div>
                        <div x-show="rescheduleError" x-cloak class="mt-3 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm" x-text="rescheduleError"></div>
                        <div x-show="rescheduleSuccess" x-cloak class="mt-3 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm" x-text="rescheduleSuccess"></div>
                    </div>
                </div>
            </template>

            <template x-if="payment?.status === 'verified' || reservation?.status === 'paid'">
                <div class="space-y-3">
                    <div class="anim-rise bg-green-50 border border-green-200 rounded-xl px-4 py-3 text-sm text-green-800 glow-soft anim-delay-320">
                        <x-icon name="check-circle" class="w-4 h-4 inline-block align-[-3px] mr-0.5 text-green-600" /> Pembayaran sudah diverifikasi. E-ticket dikirim ke WhatsApp &amp; QR di bawah bisa langsung dipakai.
                    </div>

                    <template x-if="ticket && !ticket.is_used">
                        <div class="anim-pop relative bg-white border-2 border-dashed border-green-300 rounded-xl p-4 text-center overflow-hidden anim-delay-400">
                            <p class="text-[10px] font-bold text-green-700 mb-2"><x-icon name="ticket" class="w-3.5 h-3.5 inline-block align-[-2px] mr-0.5" /> E-Ticket &middot; QR Check-in</p>
                            <div class="relative inline-block">
                                <img :src="'/e-ticket/' + ticket.unique_hash_sha256 + '/qr.png'" alt="QR E-Ticket"
                                     class="mx-auto w-44 h-44 bg-white rounded-xl border border-green-200 p-1.5">
                                <span class="qr-scan-line"></span>
                            </div>
                            <p class="text-[11px] text-green-700 mt-2 leading-snug">Tunjukkan QR ini kepada petugas di gerbang check-in.</p>
                            <div class="grid grid-cols-2 gap-2 mt-3">
                                <a :href="'/e-ticket/' + ticket.unique_hash_sha256 + '/qr.png?download=1'"
                                   class="bg-green-700 text-white text-xs font-bold py-2.5 rounded-xl hover:bg-green-800 active:scale-95 transition-all duration-200"><x-icon name="download" class="w-3.5 h-3.5 inline-block align-[-2px] mr-0.5" /> Unduh QR</a>
                                <a :href="'/e-ticket/' + ticket.unique_hash_sha256 + '/qr.png'" target="_blank"
                                   class="border border-green-300 text-green-800 text-xs font-bold py-2.5 rounded-xl hover:bg-green-100 active:scale-95 transition-all duration-200"><x-icon name="eye" class="w-3.5 h-3.5 inline-block align-[-2px] mr-0.5" /> Perbesar</a>
                            </div>
                        </div>
                    </template>

                    <template x-if="ticket && ticket.is_used">
                        <div class="anim-rise bg-gray-100 border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-600 anim-delay-400">
                            <x-icon name="ticket" class="w-4 h-4 inline-block align-[-3px] mr-0.5" /> Tiket sudah digunakan untuk check-in.
                        </div>
                    </template>

                    <template x-if="!ticket">
                        <div class="anim-rise bg-yellow-50 border border-yellow-200 rounded-xl px-4 py-3 text-sm text-yellow-800 anim-delay-400">
                            <x-icon name="clock" class="w-4 h-4 inline-block align-[-3px] mr-0.5" /> E-ticket sedang diproses. Muat ulang pencarian beberapa saat lagi.
                        </div>
                    </template>
                </div>
            </template>

            {{-- ===== Ulasan (setelah kunjungan) ===== --}}
            <template x-if="review">
                <div class="anim-rise bg-amber-50 border border-amber-200 rounded-xl p-4">
                    <p class="text-xs font-bold text-amber-800 mb-1">⭐ Ulasanmu untuk order ini</p>
                    <p class="text-lg leading-none text-amber-500" x-text="'★'.repeat(review.rating) + '☆'.repeat(5 - review.rating)"></p>
                    <p x-show="review.comment" x-cloak class="mt-2 text-sm text-gray-700 italic" x-text="review.comment"></p>
                    <p class="mt-2 text-[10px] text-amber-700/70">Terima kasih atas masukanmu! 🙏</p>
                </div>
            </template>

            <template x-if="canReview && !review">
                <div class="anim-rise bg-white border border-amber-200 rounded-xl p-4">
                    <p class="text-sm font-bold text-gray-800">⭐ Bagaimana kunjunganmu di Wisata Teduh?</p>
                    <p class="text-[11px] text-gray-500 mb-3">Ceritakan pengalamanmu — masukanmu membantu kami berkembang.</p>
                    <div class="flex gap-1.5 mb-3">
                        <template x-for="n in 5" :key="n">
                            <button type="button" @click="reviewRating = n"
                                    :class="n <= reviewRating ? 'text-amber-400 scale-110' : 'text-gray-300 hover:text-amber-300'"
                                    class="text-3xl leading-none transition-all duration-150 active:scale-90"
                                    :aria-label="n + ' bintang'">★</button>
                        </template>
                    </div>
                    <textarea x-model="reviewComment" rows="3" maxlength="1000" placeholder="Ceritamu (opsional) — fasilitas, kebersihan, pelayanan…"
                              class="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-amber-400 focus:outline-none resize-none"></textarea>
                    <div x-show="reviewError" x-cloak class="mt-2 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-2.5 text-sm" x-text="reviewError"></div>
                    <button @click="submitReview()"
                            :disabled="reviewSaving || !reviewRating"
                            class="mt-3 w-full sm:w-auto bg-amber-500 text-white text-sm font-bold px-5 py-2.5 rounded-xl hover:bg-amber-600 active:scale-95 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!reviewSaving">Kirim Ulasan</span>
                        <span x-show="reviewSaving" x-cloak>Mengirim…</span>
                    </button>
                </div>
            </template>
            {{-- Pesan ulang cepat (kunjungan selesai / dibatalkan) --}}
            <template x-if="['checked_out', 'checked_in', 'cancelled'].includes(reservation?.status) && rebookUrl">
                <div class="anim-rise rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 text-center">
                    <p class="text-sm text-gray-700 mb-2.5" x-text="reservation?.status === 'cancelled'
                        ? 'Ingin memesan ulang dengan jadwal baru?'
                        : 'Terima kasih sudah berkunjung! Mau pesan lagi?'"></p>
                    <a :href="rebookUrl"
                       class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-bold text-white shadow-md shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-95">
                        🔁 Pesan Lagi
                    </a>
                </div>
            </template>
        </div>
    </div>

    <p class="text-center text-xs text-gray-400 mt-8">Belum punya order code? <a href="{{ route('checkout') }}" class="text-green-700 underline underline-offset-2">Kembali ke checkout</a></p>
</div>

<script>
function statusSearch() {
    return {
        orderCode: '',
        searching: false,
        error: '',
        found: false,
        reservation: {},
        payment: null,
        ticket: null,
        proofUrl: '',
        cancelling: false,
        cancelError: '',
        cancelSuccess: '',
        rescheduleDate: '',
        rescheduling: false,
        rescheduleError: '',
        rescheduleSuccess: '',
        review: null,
        canReview: false,
        rebookUrl: '',
        reviewRating: 0,
        reviewComment: '',
        reviewSaving: false,
        reviewError: '',

        todayISO() {
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
        },

        async reschedule() {
            this.rescheduling = true;
            this.rescheduleError = '';
            this.rescheduleSuccess = '';
            try {
                const res = await fetch('/status/reschedule', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ order_code: this.orderCode, new_check_in: this.rescheduleDate }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.rescheduleSuccess = data.message || 'Jadwal diperbarui.';
                    await this.search(true);
                } else {
                    this.rescheduleError = data.message || 'Gagal menggeser jadwal.';
                }
            } catch (e) {
                this.rescheduleError = 'Gagal menggeser jadwal. Periksa koneksi Anda.';
            } finally {
                this.rescheduling = false;
            }
        },

        async submitReview() {
            this.reviewSaving = true;
            this.reviewError = '';
            try {
                const res = await fetch('/review', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        order_code: this.orderCode,
                        rating: this.reviewRating,
                        comment: this.reviewComment || null,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    await this.search(true);
                } else {
                    this.reviewError = data.message || 'Gagal mengirim ulasan.';
                }
            } catch (e) {
                this.reviewError = 'Gagal mengirim ulasan. Periksa koneksi Anda.';
            } finally {
                this.reviewSaving = false;
            }
        },

        async cancelReservation() {
            if (!confirm('Yakin membatalkan reservasi ' + this.orderCode + '? Slot akan dilepas dan tidak bisa dikembalikan.')) {
                return;
            }
            this.cancelling = true;
            this.cancelError = '';
            this.cancelSuccess = '';
            try {
                const res = await fetch('/status/cancel', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ order_code: this.orderCode }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.cancelSuccess = data.message || 'Reservasi dibatalkan.';
                    await this.search(true);
                } else {
                    this.cancelError = data.message || 'Gagal membatalkan reservasi.';
                }
            } catch (e) {
                this.cancelError = 'Gagal membatalkan. Periksa koneksi Anda.';
            } finally {
                this.cancelling = false;
            }
        },

        async search(keepCancelMessage = false) {
            this.searching = true;
            this.error = '';
            if (!keepCancelMessage) {
                this.cancelError = '';
                this.cancelSuccess = '';
                this.rescheduleError = '';
                this.rescheduleSuccess = '';
            }
            try {
                const res = await fetch('/status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ order_code: this.orderCode }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.reservation) {
                    this.found = true;
                    this.reservation = data.reservation;
                    this.payment = data.payment || null;
                    this.ticket = data.ticket || null;
                    this.proofUrl = data.proof_url || '';
                    this.review = data.review || null;
                    this.canReview = data.can_review === true;
                    this.rebookUrl = data.rebook_url || '';
                    this.reviewRating = 0;
                    this.reviewComment = '';
                    this.reviewError = '';
                } else {
                    this.error = data.message || 'Order code tidak ditemukan.';
                    this.found = false;
                }
            } catch (e) {
                this.error = 'Gagal mencari. Periksa koneksi Anda.';
            } finally {
                this.searching = false;
            }
        },

        // ===== Gelembung bicara robot (kontekstual) =====
        get robotMessage() {
            if (this.searching) return 'Sebentar, saya cek data reservasimu dulu…';
            if (!this.found) return 'Hai! 👋 Masukkan kode order-mu ya, contoh: SIRES-XXXXXX';
            const p = this.payment?.status ?? null;
            if (!p) return 'Ayo lanjut bayar & unggah buktinya di halaman pembayaran ya! 💪';
            if (p === 'pending') return 'Bukti transfer sudah diterima. Admin akan verifikasi maksimal 1×24 jam ⏳';
            if (this.ticket && this.ticket.is_used) return 'Tiketmu sudah dipakai check-in. Selamat menikmati wisata! 🎊';
            if (this.ticket) return 'Yeay! 🎉 Tiket e-QR siap — tunjukkan ke petugas di gerbang ya!';
            return 'Pembayaran sah! E-tiket sedang diproses sebentar lagi ya ⚙️';
        },

        // ===== Timeline proses: done / reached (aktif berdenyut) =====
        get steps() {
            const p = this.payment?.status ?? null;
            const paid = p === 'verified' || this.reservation?.status === 'paid';
            const used = this.ticket?.is_used === true || this.reservation?.status === 'checked_in';

            return [
                { label: 'Reservasi', done: true, reached: true },
                { label: 'Pembayaran', done: p !== null, reached: p === null },
                { label: 'Verifikasi', done: paid, reached: p === 'pending' },
                { label: 'E-Tiket', done: used, reached: paid && !used },
            ];
        },

        get statusLabel() {
            const s = this.reservation?.status ?? '';
            if (s === 'paid') return 'Lunas — e-tiket siap';
            if (s === 'waiting_verification') return 'Menunggu verifikasi';
            if (s === 'pending') return 'Menunggu pembayaran';
            if (s === 'cancelled') return 'Dibatalkan';
            if (s === 'confirmed') return 'Terverifikasi & siap check-in';
            if (s === 'checked_in') return 'Sudah check-in';
            if (s === 'checked_out') return 'Sudah check-out';
            return 'Menunggu konfirmasi';
        },

        get statusIcon() {
            const wrap = (inner) => `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${inner}</svg>`;
            const CHECK = '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>';
            const CLOCK = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>';
            const CARD = '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>';
            const X = '<path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6m0-6l6 6"/><circle cx="12" cy="12" r="9"/>';
            const OUT = '<path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>';
            const s = this.reservation?.status ?? '';
            if (s === 'paid' || s === 'confirmed' || s === 'checked_in') return wrap(CHECK);
            if (s === 'pending') return wrap(CARD);
            if (s === 'cancelled') return wrap(X);
            if (s === 'checked_out') return wrap(OUT);
            return wrap(CLOCK);
        },

        get statusBadgeClass() {
            const s = this.reservation?.status ?? '';
            if (s === 'paid') return 'bg-green-100 text-green-700';
            if (s === 'waiting_verification') return 'bg-yellow-100 text-yellow-800';
            if (s === 'pending') return 'bg-blue-100 text-blue-700';
            if (s === 'cancelled') return 'bg-red-100 text-red-700';
            if (s === 'checked_in') return 'bg-green-100 text-green-700';
            if (s === 'checked_out') return 'bg-indigo-100 text-indigo-700';
            // confirmed = sudah check-in/siap check-in — hijau (bukan kuning)
            // agar konsisten dengan semantik paid yang juga hijau.
            if (s === 'confirmed') return 'bg-green-100 text-green-700';
            return 'bg-gray-100 text-gray-600';
        },

        fmtStatusClass(status) {
            if (status === 'verified') return 'text-green-700 font-semibold';
            if (status === 'pending') return 'text-yellow-700 font-semibold';
            return 'text-gray-600';
        },

        get paymentLabel() {
            const s = this.payment?.status ?? '';
            if (s === 'verified') return 'Sudah diverifikasi';
            if (s === 'pending') return 'Menunggu verifikasi';
            return s;
        },

        formatDate(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        formatDateTime(date, time) {
            return [date, time].filter(Boolean).join(' ');
        },

        get statusAtHuman() {
            const iso = this.reservation?.updated_at;
            if (!iso) return '';
            try {
                return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
            } catch (_) {
                return '';
            }
        },
    };
}
</script>

@include('components.chatbot')
</body>
</html>

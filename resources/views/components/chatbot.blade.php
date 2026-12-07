{{-- Simple Chatbot Widget — Guaranteed to Work --}}
{{-- Posisi default di atas bottom nav (md:hidden) sampai breakpoint md; setelah user drag, posisi disimpan di fabPos --}}
<div x-data="simpleChatbot()" x-init="init()" x-cloak
     :class="[fabPos ? '' : 'bottom-20 right-4 md:bottom-6 md:right-6', panelBelow ? 'flex-col-reverse' : 'flex-col']"
     :style="fabPos ? `right: ${fabPos.right}px; top: ${fabPos.top}px;` : ''"
     class="fixed z-[9999] flex items-end gap-3 print:hidden">

    {{-- Chat Panel — tinggi 24rem di mobile, 32rem di >= sm, supaya lebih sedikit menutupi halaman di HP --}}
    <div x-show="isOpen && !dragging"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="w-[calc(100vw-2rem)] max-w-sm h-[min(24rem,calc(100vh_-_8rem))] sm:h-[min(32rem,calc(100vh_-_8rem))] bg-white rounded-2xl shadow-2xl border border-green-200 overflow-hidden flex flex-col">

        {{-- Header --}}
        <div class="bg-gradient-to-r from-green-600 to-teal-600 text-white px-4 py-3 flex items-center gap-3 shrink-0">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20">
                <x-icon name="bot" class="w-6 h-6" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-bold text-sm leading-tight">Teduh Bot</p>
                <p class="text-[11px] text-green-100 leading-tight">Asisten BUMDes Wisata Teduh</p>
            </div>
            <button type="button" 
                    @click="isOpen = false" 
                    aria-label="Tutup chat"
                    class="w-8 h-8 rounded-full hover:bg-white/20 active:scale-90 transition flex items-center justify-center">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>

        {{-- Messages Area --}}
        <div x-ref="messagesContainer" class="flex-1 overflow-y-auto overscroll-contain px-4 py-3 space-y-3 bg-green-50/50">
            {{-- Welcome Message --}}
            <div class="flex justify-start">
                <div class="max-w-[85%] bg-white text-gray-800 border border-green-200 rounded-2xl rounded-bl-md px-4 py-3 shadow-sm">
                    <p class="text-sm leading-relaxed">
                        Halo! 👋 Selamat datang di <strong>BUMDes Wisata Teduh</strong>!
                    </p>
                    <p class="text-sm leading-relaxed mt-2">
                        Saya siap membantu Anda tentang:
                    </p>
                    <ul class="text-sm leading-relaxed mt-2 space-y-1 ml-4 list-disc">
                        <li>Reservasi glamping & aula</li>
                        <li>Tiket masuk wisata</li>
                        <li>Fasilitas & harga</li>
                        <li>Cara check-in</li>
                    </ul>
                    <p class="text-sm leading-relaxed mt-2">
                        Ada yang bisa saya bantu? 😊
                    </p>
                </div>
            </div>

            {{-- Dynamic Messages --}}
            <template x-for="(msg, index) in messages" :key="index">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="msg.role === 'user'
                        ? 'max-w-[85%] bg-green-600 text-white rounded-2xl rounded-br-md px-4 py-2 shadow-sm'
                        : 'max-w-[85%] bg-white text-gray-800 border border-green-200 rounded-2xl rounded-bl-md px-4 py-2 shadow-sm'">
                        <p class="text-sm leading-relaxed whitespace-pre-line" x-text="msg.text"></p>
                        <template x-if="msg.link">
                            <a :href="msg.link" target="_blank" rel="noopener"
                               class="mt-2 inline-flex items-center gap-1.5 text-[11px] font-bold bg-green-600 text-white rounded-full px-3 py-1.5 hover:bg-green-700 active:scale-95 transition">
                                <span x-text="msg.linkLabel || 'Buka'"></span>
                            </a>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Typing Indicator --}}
            <div x-show="isTyping" class="flex justify-start">
                <div class="bg-white border border-green-200 rounded-2xl rounded-bl-md px-4 py-3 shadow-sm">
                    <div class="flex gap-1">
                        <span class="w-2 h-2 bg-green-500 rounded-full animate-bounce" style="animation-delay: 0ms"></span>
                        <span class="w-2 h-2 bg-green-500 rounded-full animate-bounce" style="animation-delay: 150ms"></span>
                        <span class="w-2 h-2 bg-green-500 rounded-full animate-bounce" style="animation-delay: 300ms"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Quick Chips — mode Q&A; saat wizard booking aktif, diganti chip wizard --}}
        <div class="px-4 pb-2 shrink-0 bg-white">
            <div class="flex gap-2 overflow-x-auto">
                <button type="button"
                        x-show="!booking"
                        @click="startBooking()"
                        :disabled="isTyping"
                        class="shrink-0 text-[11px] font-bold bg-teal-600 text-white rounded-full px-3 py-1.5 hover:bg-teal-700 active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    📅 Booking
                </button>
                <template x-for="chip in wizardChips" :key="chip.action + (chip.value ?? '')">
                    <button type="button"
                            @click="wizardAction(chip.action, chip.value)"
                            :disabled="bookingBusy"
                            class="shrink-0 text-[11px] font-semibold bg-teal-50 text-teal-800 ring-1 ring-teal-200 rounded-full px-3 py-1.5 hover:bg-teal-100 active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-text="chip.label"></span>
                    </button>
                </template>
                <template x-if="!booking">
                    <template x-for="chip in quickChips" :key="chip">
                        <button type="button"
                                @click="sendMessage(chip)"
                                :disabled="isTyping"
                                class="shrink-0 text-[11px] font-semibold bg-green-100 text-green-800 rounded-full px-3 py-1.5 hover:bg-green-200 active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="chip"></span>
                        </button>
                    </template>
                </template>
            </div>
            {{-- Pemilih tanggal wizard (langkah 'date') --}}
            <div x-show="booking && booking.step === 'date'" x-cloak class="mt-2 flex items-center gap-2">
                <input type="date" x-ref="bookingDate" :min="todayISO()"
                       class="flex-1 min-w-0 border border-teal-300 rounded-xl px-3 py-1.5 text-xs focus:ring-2 focus:ring-teal-500 focus:outline-none">
                <button type="button" @click="wizardAction('date-custom', $refs.bookingDate.value)"
                        class="shrink-0 text-[11px] font-bold bg-teal-600 text-white rounded-full px-3 py-1.5 hover:bg-teal-700 active:scale-95 transition">
                    Pilih Tanggal
                </button>
            </div>
        </div>

        {{-- Input Area --}}
        <div class="border-t border-green-200 p-3 flex gap-2 items-center shrink-0 bg-white">
            <input type="text"
                   x-model="userInput"
                   @keydown.enter.prevent="sendMessage()"
                   :placeholder="booking
                        ? (booking.step === 'name' ? 'Nama pemesan…'
                            : (booking.step === 'whatsapp' ? 'Nomor WhatsApp (contoh: 081234567890)' : 'Pilih tombol di atas, atau ketik: batal'))
                        : 'Tulis pertanyaan Anda…'"
                   maxlength="500"
                   :disabled="isTyping"
                   class="flex-1 min-w-0 border border-green-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none disabled:bg-gray-100 disabled:cursor-not-allowed">
            <button type="button" 
                    @click="sendMessage()" 
                    :disabled="isTyping || !userInput.trim()"
                    aria-label="Kirim pesan"
                    class="w-10 h-10 shrink-0 rounded-xl bg-green-600 text-white font-bold hover:bg-green-700 active:scale-90 transition disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center">
                <x-icon name="send" class="w-4 h-4" />
            </button>
        </div>
    </div>

    {{-- Floating Button — klik untuk buka/tutup, tahan lalu geser untuk memindahkan posisi --}}
    <button type="button"
            x-ref="fabBtn"
            @click="onClick()"
            @pointerdown="startDrag($event)"
            @pointermove="onDrag($event)"
            @pointerup="endDrag($event)"
            @pointercancel="endDrag($event)"
            x-show="!isOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-50"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-50"
            :class="dragging ? 'cursor-grabbing scale-105' : 'cursor-grab'"
            class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-gradient-to-br from-green-500 to-teal-600 shadow-2xl shadow-green-900/50 hover:scale-110 hover:shadow-green-800/60 active:scale-95 transition-all duration-300 flex items-center justify-center ring-4 ring-white/30 group touch-none select-none"
            aria-label="Buka chat Teduh Bot — tahan lalu geser untuk memindahkan posisi">
        
        {{-- Pulse Animation --}}
        <span class="absolute inset-0 rounded-full bg-green-400 animate-ping opacity-75"></span>
        
        {{-- Bot Icon --}}
        <x-icon name="bot" class="relative w-9 h-9 sm:w-10 sm:h-10 text-white" />
        
        {{-- Notification Badge --}}
        <span x-show="!hasInteracted" 
              class="absolute -top-1 -right-1 w-6 h-6 bg-red-500 rounded-full border-2 border-white flex items-center justify-center text-xs font-bold text-white">
            1
        </span>
        
        {{-- Tooltip --}}
        <span class="absolute right-full mr-3 px-3 py-2 bg-gray-900 text-white text-sm font-semibold rounded-lg whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity duration-200 pointer-events-none">
            <x-icon name="chat-bubble" class="w-4 h-4 inline-block align-[-3px] mr-0.5" /> Chat dengan Teduh Bot
            <span class="absolute left-full top-1/2 -translate-y-1/2 -ml-1 border-4 border-transparent border-l-gray-900"></span>
        </span>
    </button>
</div>

<script>
const FAB_POS_KEY = 'teduh_bot_pos';
const DRAG_THRESHOLD_PX = 6; // perpindahan di bawah ambang ini dihitung klik, bukan drag

function simpleChatbot() {
    return {
        isOpen: false,
        isTyping: false,
        userInput: '',
        hasInteracted: false,
        messages: [],
        fabPos: null,       // { right, top } dalam px; null = pakai posisi default class
        dragging: false,
        panelBelow: false,  // panel terbuka ke bawah saat ruang di atas sempit
        justDragged: false,
        dragStart: null,
        quickChips: [
            'Bagaimana cara reservasi?',
            'Berapa harga tiket?',
            'Fasilitas apa saja?',
            'Jam operasional?'
        ],
        // Wizard booking (deterministik — reuse endpoint publik /api/availability & /api/reservations)
        booking: null,
        bookingBusy: false,

        init() {
            this.restoreFabPos();

            window.addEventListener('resize', () => {
                this.clampFabPos();

                if (this.isOpen) {
                    this.placePanel();
                }
            });
        },

        toggleChat() {
            this.isOpen = !this.isOpen;

            if (this.isOpen) {
                this.hasInteracted = true;
                this.placePanel();
                this.$nextTick(() => {
                    this.scrollToBottom();
                });
            }
        },

        // ===== Drag tombol chat =====
        startDrag(event) {
            this.justDragged = false;
            this.dragStart = { x: event.clientX, y: event.clientY, rect: this.$refs.fabBtn.getBoundingClientRect() };

            try {
                event.currentTarget.setPointerCapture(event.pointerId);
            } catch (_) {
                // pointer sudah tidak aktif — drag tetap jalan tanpa capture
            }
        },

        onDrag(event) {
            if (!this.dragStart) {
                return;
            }

            const dx = event.clientX - this.dragStart.x;
            const dy = event.clientY - this.dragStart.y;

            if (!this.dragging && Math.hypot(dx, dy) < DRAG_THRESHOLD_PX) {
                return;
            }

            this.dragging = true;

            const { rect } = this.dragStart;
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const left = Math.min(Math.max(rect.left + dx, 8), vw - rect.width - 8);
            const top = Math.min(Math.max(rect.top + dy, 8), vh - rect.height - 8);

            this.fabPos = { right: vw - (left + rect.width), top };
        },

        endDrag(event) {
            try {
                event.currentTarget.releasePointerCapture(event.pointerId);
            } catch (_) {
                // capture sudah lepas otomatis
            }

            if (this.dragging) {
                this.justDragged = true;
                this.persistFabPos();
                this.clampFabPos();

                if (this.isOpen) {
                    this.placePanel();
                }
            }

            this.dragging = false;
            this.dragStart = null;
        },

        onClick() {
            // Klik yang mengikuti drag tidak boleh membuka chat.
            if (this.justDragged) {
                this.justDragged = false;
                return;
            }

            this.toggleChat();
        },

        restoreFabPos() {
            try {
                const raw = localStorage.getItem(FAB_POS_KEY);

                if (!raw) {
                    return;
                }

                const pos = JSON.parse(raw);

                if (typeof pos?.right === 'number' && typeof pos?.top === 'number') {
                    this.fabPos = pos;
                    this.clampFabPos();
                }
            } catch (_) {
                localStorage.removeItem(FAB_POS_KEY);
            }
        },

        persistFabPos() {
            try {
                localStorage.setItem(FAB_POS_KEY, JSON.stringify(this.fabPos));
            } catch (_) {
                // storage diblokir/penuh — posisi tetap berlaku untuk sesi ini
            }
        },

        clampFabPos() {
            if (!this.fabPos) {
                return;
            }

            const size = this.$refs.fabBtn?.offsetWidth ?? 64;
            const maxRight = Math.max(window.innerWidth - size - 8, 8);
            const maxTop = Math.max(window.innerHeight - size - 8, 8);

            this.fabPos.right = Math.min(Math.max(this.fabPos.right, 8), maxRight);
            this.fabPos.top = Math.min(Math.max(this.fabPos.top, 8), maxTop);
        },

        // Panel terbuka ke atas secara default; flip ke bawah bila ruang di atas tidak cukup.
        placePanel() {
            const btn = this.$refs.fabBtn;

            if (!btn) {
                return;
            }

            const rect = btn.getBoundingClientRect();
            const vh = window.innerHeight;
            // Tinggi panel: min(24rem, 100vh - 8rem) di mobile, min(32rem, ...) di >= sm (640px)
            const panelMax = window.innerWidth < 640 ? 384 : 512;
            const panelHeight = Math.min(panelMax, vh - 128);
            const neededAbove = panelHeight + 12 + rect.height + 24;

            this.panelBelow = rect.top < neededAbove && (vh - rect.bottom) > rect.top;
        },

        async sendMessage(text = null) {
            const message = (text || this.userInput).trim();

            if (!message || this.isTyping) return;

            // ===== Mode wizard booking: input diarahkan ke langkah aktif =====
            if (this.booking) {
                this.handleBookingInput(message);
                this.userInput = '';
                this.scrollToBottom();
                return;
            }

            // Add user message
            this.messages.push({
                role: 'user',
                text: message
            });

            this.userInput = '';
            this.isTyping = true;
            this.scrollToBottom();

            try {
                // Call chat API
                const response = await fetch('/api/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        message: message,
                        session_id: this.getSessionId()
                    })
                });

                const data = await response.json();

                // Add bot response
                this.messages.push({
                    role: 'bot',
                    text: data.reply || 'Maaf, saya sedang tidak tersedia. Silakan hubungi WhatsApp pengelola.'
                });

            } catch (error) {
                console.error('Chat error:', error);
                
                // Add error message
                this.messages.push({
                    role: 'bot',
                    text: 'Maaf, terjadi kesalahan. Silakan coba lagi atau hubungi WhatsApp pengelola: {{ config('services.payment.whatsapp') }}'
                });
            } finally {
                this.isTyping = false;
                this.scrollToBottom();
            }
        },

        // ===== Wizard Booking (chip + input bertahap; buat pesanan via API publik yang sama dengan checkout) =====

        todayISO() {
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
        },

        addDaysISO(days) {
            const d = new Date();
            d.setDate(d.getDate() + days);
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(d);
        },

        formatDateLabel(isoDate) {
            return new Date(isoDate + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        formatRp(value) {
            return Number(value || 0).toLocaleString('id-ID');
        },

        startBooking() {
            this.booking = { step: 'type', type: null, date: null, packages: [], unitId: null, package: null, name: '', whatsapp: '' };
            this.messages.push({ role: 'bot', text: '📅 Siap! Ayo booking tempatmu.\nMau sewa apa?' });
            this.scrollToBottom();
        },

        cancelBooking(silent = false) {
            this.booking = null;
            if (!silent) {
                this.messages.push({ role: 'bot', text: 'Oke, booking dibatalkan. Ada lagi yang bisa saya bantu? 😊' });
                this.scrollToBottom();
            }
        },

        get wizardChips() {
            if (!this.booking) return [];
            const b = this.booking;
            const cancel = { action: 'cancel', value: null, label: '❌ Batal' };

            switch (b.step) {
                case 'type':
                    return [
                        { action: 'type', value: 'glamping', label: '🏕️ Glamping' },
                        { action: 'type', value: 'aula', label: '🏛️ Aula' },
                        cancel,
                    ];
                case 'date':
                    return [
                        { action: 'date', value: this.todayISO(), label: 'Hari ini' },
                        { action: 'date', value: this.addDaysISO(1), label: 'Besok' },
                        { action: 'date', value: this.addDaysISO(2), label: 'Lusa' },
                        cancel,
                    ];
                case 'package':
                    return [
                        ...b.packages.map((p) => ({ action: 'package', value: p.id, label: `${p.name} · Rp ${this.formatRp(p.price)}` })),
                        cancel,
                    ];
                case 'confirm':
                    return [
                        { action: 'submit', value: null, label: '✅ Booking Sekarang' },
                        cancel,
                    ];
                case 'error':
                    return [
                        { action: 'retry', value: null, label: '🔁 Coba Lagi' },
                        cancel,
                    ];
                default:
                    return [cancel];
            }
        },

        handleBookingInput(message) {
            const lower = message.toLowerCase();

            if (['batal', 'cancel'].includes(lower)) {
                this.cancelBooking();
                return;
            }

            const step = this.booking.step;

            if (step === 'name') {
                this.booking.name = message;
                this.booking.step = 'whatsapp';
                this.messages.push({ role: 'bot', text: `Halo ${message}! 👋 Nomor WhatsApp untuk konfirmasi & e-tiket?` });
                return;
            }

            if (step === 'whatsapp') {
                const digits = message.replace(/\D/g, '');
                if (digits.length < 9) {
                    this.messages.push({ role: 'bot', text: 'Nomor WhatsApp belum valid — contoh format: 081234567890' });
                    return;
                }
                this.booking.whatsapp = message;
                this.booking.step = 'confirm';
                this.messages.push({ role: 'bot', text: this.confirmSummary() });
                return;
            }

            this.messages.push({ role: 'bot', text: 'Untuk langkah ini, pilih tombol di atas ya 😊 (ketik "batal" untuk membatalkan booking)' });
        },

        async wizardAction(action, value) {
            const b = this.booking;
            if (!b || this.bookingBusy) return;

            if (action === 'cancel') {
                this.cancelBooking();
                return;
            }

            if (action === 'type') {
                b.type = value;
                b.step = 'date';
                this.messages.push({
                    role: 'bot',
                    text: value === 'glamping' ? '🏕️ Glamping Teduh — pilihan tepat!\nPilih tanggal mulai:' : '🏛️ Aula Teduh — siap dipakai acara!\nPilih tanggal mulai:',
                });
            } else if (action === 'date' || action === 'date-custom') {
                if (!value) return;
                b.date = value;
                b.step = 'package';
                this.messages.push({ role: 'bot', text: `📅 ${this.formatDateLabel(value)} — mengecek ketersediaan…` });
                this.scrollToBottom();
                await this.loadPackages();
                return;
            } else if (action === 'package') {
                const pkg = b.packages.find((p) => String(p.id) === String(value));
                if (!pkg) return;
                b.package = pkg;
                b.step = 'name';
                this.messages.push({
                    role: 'bot',
                    text: `Paket ${pkg.name} (${pkg.duration_hours} jam · Rp ${this.formatRp(pkg.price)}).\nSiapa nama pemesan?`,
                });
            } else if (action === 'submit') {
                await this.submitBooking();
                return;
            } else if (action === 'retry') {
                b.step = 'confirm';
                this.messages.push({ role: 'bot', text: this.confirmSummary() });
            }

            this.scrollToBottom();
        },

        async loadPackages() {
            const b = this.booking;
            this.bookingBusy = true;
            try {
                const res = await fetch(`/api/availability?check_in=${encodeURIComponent(b.date)}&type=${encodeURIComponent(b.type)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                const slots = b.type === 'glamping' ? (data.glamping_remaining_slots ?? 0) : (data.aula_remaining_slots ?? 0);
                const packages = (b.type === 'glamping' ? data.glamping_packages : data.aula_packages) || [];

                if (!res.ok || packages.length === 0 || slots <= 0) {
                    b.step = 'date';
                    this.messages.push({
                        role: 'bot',
                        text: `Wah, ${b.type === 'glamping' ? 'tenda glamping' : 'aula'} penuh pada ${this.formatDateLabel(b.date)} 😔\nCoba tanggal lain ya:`,
                    });
                    return;
                }

                b.packages = packages;
                const unit = (data.data || []).find((u) => u.type === b.type);
                b.unitId = unit ? unit.id : null;
                this.messages.push({
                    role: 'bot',
                    text: `Yeay, tersedia ${slots} slot pada ${this.formatDateLabel(b.date)}. Pilih paket:`,
                });
            } catch (e) {
                b.step = 'date';
                this.messages.push({ role: 'bot', text: 'Gagal mengecek ketersediaan. Coba lagi ya.' });
            } finally {
                this.bookingBusy = false;
                this.scrollToBottom();
            }
        },

        confirmSummary() {
            const b = this.booking;
            return `📋 Konfirmasi booking:\n`
                + `• Paket: ${b.package.name} (${b.package.duration_hours} jam)\n`
                + `• Tanggal: ${this.formatDateLabel(b.date)}\n`
                + `• Nama: ${b.name}\n`
                + `• WhatsApp: ${b.whatsapp}\n`
                + `• Total: Rp ${this.formatRp(b.package.price)}\n\n`
                + `Booking dibuat dengan status "menunggu pembayaran". Lanjut bayar setelah ini?`;
        },

        async submitBooking() {
            const b = this.booking;
            this.bookingBusy = true;
            try {
                const res = await fetch('/api/reservations', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        visitor_name: b.name,
                        visitor_whatsapp: b.whatsapp,
                        unit_id: b.unitId,
                        package_id: b.package.id,
                        check_in_date: b.date,
                    }),
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    this.messages.push({
                        role: 'bot',
                        text: `🎉 Booking berhasil!\n`
                            + `Order code: ${data.order_code}\n`
                            + `Total: Rp ${this.formatRp(data.total_price)}\n\n`
                            + `Status: menunggu pembayaran. Selesaikan pembayaran & unggah bukti di halaman pembayaran ya!`,
                        link: `/pembayaran/${data.order_code}`,
                        linkLabel: '💳 Bayar Sekarang',
                    });
                    this.booking = null;
                } else {
                    b.step = 'error';
                    this.messages.push({ role: 'bot', text: data.message || 'Gagal membuat booking. Coba lagi atau hubungi pengelola.' });
                }
            } catch (e) {
                b.step = 'error';
                this.messages.push({ role: 'bot', text: 'Koneksi bermasalah — booking belum terkirim. Coba lagi ya.' });
            } finally {
                this.bookingBusy = false;
                this.scrollToBottom();
            }
        },

        getSessionId() {
            const key = 'teduh_bot_session_id';
            let sessionId = localStorage.getItem(key);
            
            if (!sessionId) {
                sessionId = 'sess-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
                localStorage.setItem(key, sessionId);
            }
            
            return sessionId;
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        }
    }
}
</script>

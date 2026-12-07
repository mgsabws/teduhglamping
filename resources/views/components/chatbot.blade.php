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

        {{-- Quick Chips --}}
        <div class="px-4 pb-2 flex gap-2 overflow-x-auto shrink-0 bg-white">
            <template x-for="chip in quickChips" :key="chip">
                <button type="button" 
                        @click="sendMessage(chip)" 
                        :disabled="isTyping"
                        class="shrink-0 text-[11px] font-semibold bg-green-100 text-green-800 rounded-full px-3 py-1.5 hover:bg-green-200 active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="chip"></span>
                </button>
            </template>
        </div>

        {{-- Input Area --}}
        <div class="border-t border-green-200 p-3 flex gap-2 items-center shrink-0 bg-white">
            <input type="text" 
                   x-model="userInput" 
                   @keydown.enter.prevent="sendMessage()"
                   placeholder="Tulis pertanyaan Anda…" 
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
                    text: 'Maaf, terjadi kesalahan. Silakan coba lagi atau hubungi WhatsApp pengelola: 0812-3456-7890'
                });
            } finally {
                this.isTyping = false;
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

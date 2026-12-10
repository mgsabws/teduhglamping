window.jakartaDate = (date = new Date()) =>
    new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);

window.todayJakarta = () => window.jakartaDate();

const revealSelector = '[data-scroll-reveal]';
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.remove('scroll-reveal-pending');
            entry.target.classList.add('scroll-reveal-visible');
            entry.target.addEventListener('animationend', () => {
                entry.target.classList.remove('scroll-reveal-visible');
            }, { once: true });
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });

    const observeRevealTargets = (root) => {
        if (root instanceof Element && root.matches(revealSelector) && !root.dataset.scrollRevealReady) {
            root.dataset.scrollRevealReady = 'true';
            root.classList.add('scroll-reveal-pending');
            revealObserver.observe(root);
        }

        root.querySelectorAll?.(`${revealSelector}:not([data-scroll-reveal-ready])`).forEach((target) => {
            target.dataset.scrollRevealReady = 'true';
            target.classList.add('scroll-reveal-pending');
            revealObserver.observe(target);
        });
    };

    observeRevealTargets(document);

    // Observe Alpine-rendered cards inserted after the initial page scan.
    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    observeRevealTargets(node);
                }
            });
        });
    }).observe(document.documentElement, { childList: true, subtree: true });
}

// Bottom bar auto-hide (mobile): scroll turun → bar tersembunyi (meluncur ke
// bawah layar), scroll naik → bar muncul kembali. Elemen Blade ditandai
// atribut data-autohide-bar: bottom-nav publik/admin/CMS, nav check-in, bar
// keranjang POS, dock mobile (Masuk + WA). Gaya transisi di app.css.
(() => {
    const bars = document.querySelectorAll('[data-autohide-bar]');
    if (!bars.length) {
        return;
    }

    const SHOW_AT = 48; // px — dekat puncak halaman: bar selalu tampil
    const DELTA = 6;    // px — gerak scroll minimum pemicu sembunyi/tampil

    let lastY = window.scrollY;
    let ticking = false;

    const setHidden = (hidden) => {
        bars.forEach((bar) => bar.classList.toggle('autohide-hidden', hidden));
    };

    const update = () => {
        ticking = false;
        const y = window.scrollY;
        const delta = y - lastY;
        lastY = y;

        if (y <= SHOW_AT) {
            setHidden(false);
        } else if (delta >= DELTA) {
            setHidden(true);
        } else if (delta <= -DELTA) {
            setHidden(false);
        }
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
})();

// Editor artikel gaya Word (CMS): permukaan contenteditable + toolbar
// execCommand (H2/H3, B/I/U/S, daftar, kutipan, rata teks, tautan). HTML
// disinkronkan ke input tersembunyi saat submit; penjaga keamanan akhir =
// RichTextSanitizer di server (whitelist tag/atribut).
(() => {
    const editors = document.querySelectorAll('[data-rich-editor]');
    if (!editors.length) {
        return;
    }

    const INLINE_COMMANDS = [
        'bold', 'italic', 'underline', 'strikeThrough',
        'insertUnorderedList', 'insertOrderedList',
        'justifyLeft', 'justifyCenter', 'justifyRight',
    ];

    editors.forEach((editor) => {
        const surface = editor.querySelector('.rich-editor-surface');
        const output = editor.querySelector('[data-rich-output]');

        if (!surface || !output) {
            return;
        }

        const sync = () => {
            output.value = surface.innerHTML;
        };

        const syncActiveState = () => {
            editor.querySelectorAll('[data-cmd]').forEach((button) => {
                const cmd = button.dataset.cmd;
                let active = false;

                try {
                    if (cmd === 'formatBlock') {
                        active = String(document.queryCommandValue('formatBlock')).toUpperCase() === button.dataset.block;
                    } else if (INLINE_COMMANDS.includes(cmd)) {
                        active = document.queryCommandState(cmd);
                    }
                } catch (error) {
                    active = false;
                }

                button.classList.toggle('is-active', active);
            });
        };

        surface.addEventListener('input', sync);
        surface.addEventListener('blur', () => {
            // :empty placeholder hanya muncul bila surface benar-benar kosong.
            if (surface.textContent.trim() === '' && !surface.querySelector('li, img')) {
                surface.innerHTML = '';
            }
            sync();
        });

        const form = editor.closest('form');
        if (form) {
            form.addEventListener('submit', sync);
        }

        editor.querySelectorAll('[data-cmd]').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                surface.focus();

                const cmd = button.dataset.cmd;

                if (cmd === 'createLink') {
                    const url = window.prompt('URL tautan (dimulai http:// atau https://):', 'https://');
                    if (url && url.trim() !== '' && url.trim() !== 'https://') {
                        document.execCommand('createLink', false, url.trim());
                    }
                } else if (cmd === 'formatBlock') {
                    document.execCommand('formatBlock', false, button.dataset.block);
                } else {
                    document.execCommand(cmd, false, null);
                }

                sync();
                syncActiveState();
            });
        });

        ['keyup', 'mouseup', 'focus'].forEach((eventName) => {
            surface.addEventListener(eventName, syncActiveState);
        });

        document.addEventListener('selectionchange', () => {
            const selection = document.getSelection();
            if (selection && selection.anchorNode && surface.contains(selection.anchorNode)) {
                syncActiveState();
            }
        });

        // Isi awal (old()/DB) langsung tersedia bila form tidak diubah.
        sync();
    });
})();

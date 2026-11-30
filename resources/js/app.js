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

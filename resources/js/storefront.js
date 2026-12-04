import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

const root = document.documentElement;
const MOTION_OK = '(prefers-reduced-motion: no-preference)';
const MOUSE = '(hover: hover) and (pointer: fine)';

let settleCards = () => {};

// Livewire drops inline styles when it updates the grid, so finish the reveal first.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', () => settleCards());
});
window.addEventListener('beforeprint', () => settleCards());

function playIntro() {
    const items = gsap.utils.toArray('[data-intro]');
    if (items.length === 0) {
        return;
    }
    gsap.fromTo(items,
        { opacity: 0, y: 16 },
        { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, clearProps: 'opacity,transform' });
}

function revealCards() {
    // Cards already on screen stay put: hiding them now would flash.
    const cards = gsap.utils.toArray('[data-reveal]')
        .filter((card) => card.getBoundingClientRect().top > window.innerHeight);
    if (cards.length === 0) {
        return () => {};
    }

    gsap.set(cards, { opacity: 0, y: 24 });
    const triggers = ScrollTrigger.batch(cards, {
        start: 'top 95%',
        once: true,
        onEnter: (batch) => gsap.to(batch, {
            opacity: 1,
            y: 0,
            duration: 0.5,
            ease: 'power2.out',
            stagger: 0.06,
            clearProps: 'opacity,transform',
        }),
    });

    settleCards = () => {
        triggers.forEach((trigger) => trigger.kill());
        gsap.killTweensOf(cards);
        gsap.set(cards, { clearProps: 'opacity,transform' });
        settleCards = () => {};
    };

    return () => settleCards();
}

function smoothScroll() {
    const lenis = new Lenis({ lerp: 0.12, allowNestedScroll: true });
    window.__lenis = lenis;
    const tick = (time) => lenis.raf(time * 1000);

    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);

    // Alpine's x-trap.noscroll locks the page by setting overflow on <html>.
    const lock = new MutationObserver(() => {
        const locked = root.style.overflow === 'hidden';
        if (locked !== lenis.isStopped) {
            locked ? lenis.stop() : lenis.start();
        }
    });
    lock.observe(root, { attributes: true, attributeFilter: ['style'] });

    return () => {
        lock.disconnect();
        gsap.ticker.remove(tick);
        gsap.ticker.lagSmoothing(500, 33);
        if (window.__lenis === lenis) {
            window.__lenis = null;
        }
        lenis.destroy();
    };
}

function magneticButtons() {
    const MAX_PULL = 6;
    const cleanups = gsap.utils.toArray('[data-magnetic]').map((el) => {
        const moveX = gsap.quickTo(el, 'x', { duration: 0.35, ease: 'power3.out' });
        const moveY = gsap.quickTo(el, 'y', { duration: 0.35, ease: 'power3.out' });

        const pull = (event) => {
            if (el.querySelector(':disabled')) {
                return;
            }
            const box = el.getBoundingClientRect();
            const offsetX = (event.clientX - box.left) / box.width - 0.5;
            const offsetY = (event.clientY - box.top) / box.height - 0.5;
            moveX(offsetX * 2 * MAX_PULL);
            moveY(offsetY * 2 * MAX_PULL);
        };
        const release = () => {
            moveX(0);
            moveY(0);
        };

        el.addEventListener('pointermove', pull);
        el.addEventListener('pointerleave', release);
        return () => {
            el.removeEventListener('pointermove', pull);
            el.removeEventListener('pointerleave', release);
        };
    });

    return () => cleanups.forEach((cleanup) => cleanup());
}

const media = gsap.matchMedia();

media.add(MOTION_OK, () => {
    playIntro();
    return revealCards();
});

media.add(`${MOTION_OK} and ${MOUSE}`, () => {
    const stopScroll = smoothScroll();
    const stopMagnets = magneticButtons();
    return () => {
        stopScroll();
        stopMagnets();
    };
});

root.classList.remove('intro-pending');

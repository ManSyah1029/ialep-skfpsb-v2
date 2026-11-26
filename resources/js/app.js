import './bootstrap';
import autoAnimate from '@formkit/auto-animate';

document.addEventListener('alpine:init', () => {
    window.Alpine.directive('auto-animate', (el) => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        autoAnimate(el, { duration: 200, easing: 'ease-out' });
    });
});

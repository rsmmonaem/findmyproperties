import Alpine from 'alpinejs';
import { animate, inView, stagger } from 'motion';

window.Alpine = Alpine;
Alpine.start();

const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!prefersReduced) {
    window.addEventListener('DOMContentLoaded', () => {
        const heroEls = document.querySelectorAll('[data-motion-hero]');
        if (heroEls.length) {
            animate(
                heroEls,
                { opacity: [0, 1], transform: ['translateY(16px)', 'translateY(0px)'] },
                { duration: 0.5, delay: stagger(0.06), easing: [0.22, 1, 0.36, 1] }
            );
        }

        inView('[data-motion-reveal]', (info) => {
            animate(
                info.target,
                { opacity: [0, 1], transform: ['translateY(18px)', 'translateY(0px)'] },
                { duration: 0.45, easing: [0.22, 1, 0.36, 1] }
            );
        }, { amount: 0.06 });
    });
}

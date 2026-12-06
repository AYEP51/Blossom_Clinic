import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);
window.lucide?.createIcons();
window.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons(), { once: true });
const menu = document.getElementById('home-nav');
const toggle = document.querySelector('.menu-toggle');
const closeMenu = () => { menu.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); };
toggle.addEventListener('click', () => { const open = menu.classList.toggle('is-open'); toggle.setAttribute('aria-expanded', String(open)); });
menu.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeMenu(); toggle.focus(); } });
const motion = gsap.matchMedia();
motion.add('(prefers-reduced-motion: no-preference)', () => {
    const lenis = new Lenis({ autoRaf: false, anchors: true, smoothWheel: true, syncTouch: false, lerp: .1 });
    const tick = time => lenis.raf(time * 1000);
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(tick);
    document.querySelectorAll('[data-reveal]').forEach(element => {
        gsap.from(element, { y: 28, duration: .75, ease: 'power2.out', scrollTrigger: { trigger: element, start: 'top 94%', once: true } });
    });
    gsap.to('.hero-flower', { rotation: 30, duration: 8, yoyo: true, repeat: -1, ease: 'sine.inOut' });
    return () => { gsap.ticker.remove(tick); lenis.destroy(); };
});
window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });

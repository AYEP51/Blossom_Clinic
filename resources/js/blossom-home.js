import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);
window.lucide?.createIcons();
window.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons(), { once: true });

const menu = document.getElementById('home-nav');
const toggle = document.querySelector('.menu-toggle');
const closeMenu = () => {
    if (!menu || !toggle) return;
    menu.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
};
toggle?.addEventListener('click', () => {
    const open = menu.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
});
menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeMenu();
        toggle?.focus();
    }
});

// Interactive platform capability tabs with crisp GSAP entrance.
const capTabs = document.querySelectorAll('[data-cap-tab]');
const capPanels = document.querySelectorAll('[data-cap-panel]');
capTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        const key = tab.dataset.capTab;
        capTabs.forEach((t) => {
            const active = t === tab;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-selected', String(active));
        });
        capPanels.forEach((panel) => {
            const show = panel.dataset.capPanel === key;
            panel.hidden = !show;
            if (show && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                gsap.fromTo(panel, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.35, ease: 'power2.out' });
            }
        });
    });
});

// Cursor spotlight glow on advantage & comparison cards.
document.querySelectorAll('[data-spotlight-card]').forEach((card) => {
    card.addEventListener('pointermove', (e) => {
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
        card.style.setProperty('--my', `${e.clientY - rect.top}px`);
    });
});

// Interactive review filtering by star rating or visit type.
const filterButtons = document.querySelectorAll('[data-review-filter]');
const reviewCards = document.querySelectorAll('[data-review-rating]');
filterButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const filter = button.dataset.reviewFilter;
        filterButtons.forEach((btn) => btn.classList.toggle('is-active', btn === button));
        reviewCards.forEach((card) => {
            const matches =
                filter === 'all' ||
                card.dataset.reviewRating === filter ||
                card.dataset.reviewVisit === filter;
            card.hidden = !matches;
        });
    });
});

// Animated Red -> Yellow -> Glowing Blinking Green clinic workflow tracks via GSAP + ScrollTrigger.
function initInteractiveFlows(animate) {
    document.querySelectorAll('[data-flow-track]').forEach((track) => {
        const nodes = [...track.querySelectorAll('[data-flow-step]')];
        const railFill = track.querySelector('.flow-rail-fill');
        const statusEl = track.querySelector('[data-flow-status]');
        const captionEl = track.querySelector('[data-flow-caption] span');
        const replayBtn = track.querySelector('[data-flow-replay]');
        if (!nodes.length) return;

        const setNodeState = (node, state) => {
            node.classList.remove('state-red', 'state-yellow', 'state-green');
            node.classList.add(`state-${state}`);
            const badge = node.querySelector('.flow-node-state');
            if (badge) {
                badge.textContent = state === 'green' ? '✓ Done' : state === 'yellow' ? 'Active' : 'Waiting';
            }
        };

        const resetAll = () => {
            nodes.forEach((n) => setNodeState(n, 'red'));
            if (railFill) gsap.set(railFill, { width: '0%' });
            if (statusEl) statusEl.textContent = 'Queue Ready · Pending Check-In';
            if (captionEl) captionEl.textContent = 'Stage resets — starting step-by-step live patient journey…';
        };

        if (!animate) {
            nodes.forEach((n) => setNodeState(n, 'green'));
            if (railFill) railFill.style.width = '100%';
            if (statusEl) statusEl.textContent = '✓ All Stages Complete';
            return;
        }

        const tl = gsap.timeline({ repeat: -1, repeatDelay: 2.2, paused: true });
        tl.call(resetAll).to({}, { duration: 0.45 });

        nodes.forEach((node, index) => {
            const title = node.dataset.stepTitle || `Step ${index + 1}`;
            const desc = node.dataset.stepDesc || '';
            const pct = nodes.length <= 1 ? 100 : Math.round((index / (nodes.length - 1)) * 100);
            const circle = node.querySelector('.flow-node-circle') || node;

            tl.call(() => {
                setNodeState(node, 'yellow');
                if (statusEl) statusEl.textContent = `Processing (${index + 1}/${nodes.length}): ${title}`;
                if (captionEl) captionEl.textContent = `${title} — ${desc}`;
            });

            if (railFill) {
                tl.to(railFill, { width: `${pct}%`, duration: 0.32, ease: 'power2.out' }, '<');
            }

            tl.fromTo(circle, { scale: 1 }, { scale: 1.12, duration: 0.24, ease: 'back.out(1.8)' }, '<')
                .to({}, { duration: 0.4 })
                .call(() => setNodeState(node, 'green'))
                .to(circle, { scale: 1, duration: 0.2, ease: 'power2.out' });
        });

        tl.call(() => {
            if (statusEl) statusEl.textContent = `✓ All ${nodes.length} Steps Complete · Glowing Active`;
            if (captionEl) captionEl.textContent = 'All clinic checkpoints verified! Ready for your next Blossom Clinic visit.';
        });

        ScrollTrigger.create({
            trigger: track,
            start: 'top 86%',
            end: 'bottom 14%',
            onEnter: () => tl.play(),
            onEnterBack: () => tl.play(),
            onLeave: () => tl.pause(),
            onLeaveBack: () => tl.pause(),
        });

        replayBtn?.addEventListener('click', () => tl.restart());

        nodes.forEach((node, clickedIdx) => {
            node.addEventListener('click', () => {
                tl.pause();
                nodes.forEach((n, i) => {
                    setNodeState(n, i < clickedIdx ? 'green' : i === clickedIdx ? 'yellow' : 'red');
                });
                if (railFill) {
                    const clickedPct = nodes.length <= 1 ? 100 : Math.round((clickedIdx / (nodes.length - 1)) * 100);
                    gsap.to(railFill, { width: `${clickedPct}%`, duration: 0.3 });
                }
                const title = node.dataset.stepTitle || '';
                const desc = node.dataset.stepDesc || '';
                if (statusEl) statusEl.textContent = `Inspecting ${clickedIdx + 1}/${nodes.length}: ${title}`;
                if (captionEl) captionEl.textContent = `${title} — ${desc}`;
            });
        });
    });
}

const motion = gsap.matchMedia();
motion.add('(prefers-reduced-motion: no-preference)', () => {
    const lenis = new Lenis({ autoRaf: false, anchors: true, smoothWheel: true, syncTouch: false, lerp: 0.1 });
    const tick = (time) => lenis.raf(time * 1000);
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(tick);

    document.querySelectorAll('[data-reveal]').forEach((element) => {
        gsap.from(element, {
            y: 26,
            duration: 0.72,
            ease: 'power2.out',
            scrollTrigger: { trigger: element, start: 'top 93%', once: true },
        });
    });

    gsap.to('.hero-flower', { rotation: 30, duration: 8, yoyo: true, repeat: -1, ease: 'sine.inOut' });

    const countEl = document.querySelector('[data-count-target]');
    if (countEl) {
        const target = Number(countEl.dataset.countTarget || 500000);
        const counter = { val: 0 };
        ScrollTrigger.create({
            trigger: countEl,
            start: 'top 90%',
            once: true,
            onEnter: () => {
                gsap.to(counter, {
                    val: target,
                    duration: 1.5,
                    ease: 'power2.out',
                    onUpdate: () => {
                        countEl.textContent = `${Math.round(counter.val).toLocaleString()}+`;
                    },
                });
            },
        });
    }

    initInteractiveFlows(true);

    // Stagger advantages & doctor cards cleanly on scroll.
    const advCards = document.querySelectorAll('.advantage-card');
    if (advCards.length) {
        gsap.from(advCards, {
            y: 24,
            opacity: 0,
            duration: 0.55,
            stagger: 0.08,
            ease: 'power2.out',
            scrollTrigger: { trigger: '.advantages-grid', start: 'top 86%', once: true },
        });
    }

    // Continuous ECG heartbeat stroke loop across Hero stage and Finale showcase.
    document.querySelectorAll('[data-ecg-path]').forEach((ecgPath, idx) => {
        if (typeof ecgPath.getTotalLength !== 'function') return;
        const len = ecgPath.getTotalLength();
        gsap.set(ecgPath, { strokeDasharray: len, strokeDashoffset: len });
        gsap.to(ecgPath, {
            strokeDashoffset: 0,
            duration: 2.6,
            delay: idx * 0.35,
            ease: 'power1.inOut',
            repeat: -1,
            repeatDelay: 0.7,
        });
    });

    const heroStagePills = document.querySelectorAll('.hero-stage-pills span');
    if (heroStagePills.length) {
        gsap.from(heroStagePills, {
            y: 12,
            opacity: 0,
            duration: 0.55,
            stagger: 0.1,
            ease: 'power2.out',
            delay: 0.25,
        });
    }

    // Scroll-scrubbed multi-layer parallax cards linked directly to Lenis scroll.
    const finale = document.getElementById('motion-finale');
    if (finale) {
        document.querySelectorAll('#motion-finale [data-parallax-layer]').forEach((layer) => {
            const speed = Number(layer.dataset.parallaxLayer || 0.15);
            gsap.fromTo(
                layer,
                { y: speed * 95 },
                {
                    y: speed * -95,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: finale,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: 1.1,
                    },
                }
            );
        });
    }

    // Subtle parallax depth on hero visual stage card.
    const heroCard = document.querySelector('.hero-visual-stage');
    if (heroCard) {
        gsap.to(heroCard, {
            y: -26,
            ease: 'none',
            scrollTrigger: {
                trigger: '.hero',
                start: 'top top',
                end: 'bottom top',
                scrub: 0.9,
            },
        });
    }

    // Pinned Horizontal Scroll Care & IoT Showcase (desktop only; native swipe on mobile/tablet).
    const pinnedSection = document.querySelector('[data-pinned-horizontal]');
    const pinnedTrack = pinnedSection?.querySelector('[data-pinned-track]');
    const pinnedProgress = pinnedSection?.querySelector('[data-pinned-progress]');
    if (pinnedSection && pinnedTrack && window.matchMedia('(min-width: 1025px)').matches) {
        const getScrollDistance = () => {
            const viewport = pinnedTrack.parentElement;
            if (!viewport) return 0;
            return Math.max(0, pinnedTrack.scrollWidth - viewport.clientWidth + 16);
        };
        gsap.to(pinnedTrack, {
            x: () => -getScrollDistance(),
            ease: 'none',
            scrollTrigger: {
                trigger: pinnedSection,
                start: 'top top+=72',
                end: () => `+=${Math.max(420, getScrollDistance())}`,
                pin: true,
                scrub: 0.7,
                anticipatePin: 1,
                invalidateOnRefresh: true,
                onUpdate: (self) => {
                    if (pinnedProgress) {
                        pinnedProgress.style.width = `${Math.max(12, Math.round(self.progress * 100))}%`;
                    }
                },
            },
        });
    }

    return () => {
        gsap.ticker.remove(tick);
        lenis.destroy();
    };
});

motion.add('(prefers-reduced-motion: reduce)', () => {
    initInteractiveFlows(false);
});

window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });

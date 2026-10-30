import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const isMarketingPage = document.body.classList.contains('marketing-page');

async function startMarketingScroll() {
    if (!isMarketingPage || motionPreference.matches) return;

    let Lenis;
    try {
        ({ default: Lenis } = await import('lenis'));
    } catch (_) {
        return;
    }

    const lenis = new Lenis({
        autoRaf: false,
        anchors: true,
        smoothWheel: true,
        syncTouch: false,
        lerp: 0.085,
        wheelMultiplier: 0.9,
        respectReducedMotion: true,
    });
    const tick = (time) => lenis.raf(time * 1000);

    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);

    window.addEventListener('pagehide', () => {
        gsap.ticker.remove(tick);
        lenis.destroy();
    }, { once: true });
}

function createPetalGeometry(THREE) {
    const shape = new THREE.Shape();
    shape.moveTo(0, 0);
    shape.bezierCurveTo(0.12, 0.18, 0.48, 0.27, 0.5, 0.78);
    shape.bezierCurveTo(0.52, 1.1, 0.2, 1.44, 0, 1.58);
    shape.bezierCurveTo(-0.2, 1.44, -0.52, 1.1, -0.5, 0.78);
    shape.bezierCurveTo(-0.48, 0.27, -0.12, 0.18, 0, 0);

    return new THREE.ExtrudeGeometry(shape, {
        depth: 0.095,
        steps: 1,
        bevelEnabled: true,
        bevelSegments: 3,
        bevelThickness: 0.045,
        bevelSize: 0.035,
        curveSegments: 8,
    });
}

async function createFlower(canvasRoot) {
    const canvas = canvasRoot.querySelector('[data-blossom-canvas]');
    if (!canvas || !window.WebGLRenderingContext) return null;

    let THREE;
    try {
        THREE = await import('three');
    } catch (_) {
        return null;
    }

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            alpha: true,
            antialias: window.devicePixelRatio <= 1.5,
            powerPreference: 'low-power',
            premultipliedAlpha: true,
        });
    } catch (_) {
        return null;
    }

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(33, 1, 0.1, 80);
    camera.position.set(0, 0.12, 8.4);
    renderer.setClearColor(0x000000, 0);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, window.innerWidth < 700 ? 1.2 : 1.6));
    renderer.outputColorSpace = THREE.SRGBColorSpace;

    scene.add(new THREE.HemisphereLight(0xfff4f8, 0x7e3c59, 2.05));
    const keyLight = new THREE.DirectionalLight(0xfff8f2, 3.1);
    keyLight.position.set(-3, 5, 7);
    scene.add(keyLight);
    const roseLight = new THREE.PointLight(0xf18fb4, 28, 12, 2);
    roseLight.position.set(3, -1, 4);
    scene.add(roseLight);

    const flower = new THREE.Group();
    flower.position.set(0, -0.03, 0);
    flower.rotation.x = -0.09;
    flower.scale.setScalar(window.innerWidth < 700 ? 1.08 : 1.17);
    scene.add(flower);

    const palette = ['#f4bdd0', '#eaa2bb', '#f8d7e2', '#dc8da9', '#efafc4', '#f5c5d5'];
    const petalGeometry = createPetalGeometry(THREE);
    const petalGroups = [];
    const ringSpecs = [
        { count: 10, radius: 0.09, scale: 1.04, colorOffset: 0 },
        { count: 8, radius: 0.035, scale: 0.74, colorOffset: 2 },
    ];

    ringSpecs.forEach((ring, ringIndex) => {
        for (let index = 0; index < ring.count; index += 1) {
            const angle = (Math.PI * 2 * index) / ring.count + (ringIndex ? Math.PI / ring.count : 0);
            const petal = new THREE.Group();
            petal.position.set(Math.cos(angle) * ring.radius, Math.sin(angle) * ring.radius, ringIndex * 0.045);
            petal.rotation.z = angle - Math.PI / 2;
            petal.rotation.x = 0.13 + Math.sin(angle * 2) * 0.15;
            petal.rotation.y = Math.cos(angle * 3) * 0.08;
            petal.scale.set(0.14, 0.14, 0.14);

            const material = new THREE.MeshPhysicalMaterial({
                color: palette[(index + ring.colorOffset) % palette.length],
                roughness: 0.32,
                metalness: 0.025,
                clearcoat: 0.72,
                clearcoatRoughness: 0.24,
                side: THREE.DoubleSide,
            });
            const mesh = new THREE.Mesh(petalGeometry, material);
            mesh.scale.setScalar(ring.scale);
            petal.add(mesh);
            flower.add(petal);
            petalGroups.push({ petal, index, ringIndex });
        }
    });

    const centerMaterial = new THREE.MeshPhysicalMaterial({
        color: '#d9aa6e',
        emissive: '#5e351f',
        emissiveIntensity: 0.12,
        roughness: 0.28,
        metalness: 0.42,
        clearcoat: 1,
    });
    const center = new THREE.Mesh(new THREE.SphereGeometry(0.25, 40, 28), centerMaterial);
    center.scale.set(1, 0.86, 0.68);
    center.position.z = 0.32;
    flower.add(center);

    const centerHalo = new THREE.Mesh(
        new THREE.TorusGeometry(0.34, 0.018, 10, 72),
        new THREE.MeshBasicMaterial({ color: '#fff0cb', transparent: true, opacity: 0.76 }),
    );
    centerHalo.position.z = 0.31;
    flower.add(centerHalo);

    const sparkleGeometry = new THREE.BufferGeometry();
    const sparkleCount = window.innerWidth < 700 ? 48 : 82;
    const sparklePositions = new Float32Array(sparkleCount * 3);
    const sparkleColors = new Float32Array(sparkleCount * 3);
    const pastelColors = [new THREE.Color('#f1b9cc'), new THREE.Color('#fff0d9'), new THREE.Color('#d989a7')];
    for (let index = 0; index < sparkleCount; index += 1) {
        const radius = 1.7 + Math.random() * 2.1;
        const angle = Math.random() * Math.PI * 2;
        sparklePositions[index * 3] = Math.cos(angle) * radius;
        sparklePositions[index * 3 + 1] = Math.sin(angle) * radius * 0.78;
        sparklePositions[index * 3 + 2] = -0.4 - Math.random() * 2.6;
        const color = pastelColors[index % pastelColors.length];
        sparkleColors[index * 3] = color.r;
        sparkleColors[index * 3 + 1] = color.g;
        sparkleColors[index * 3 + 2] = color.b;
    }
    sparkleGeometry.setAttribute('position', new THREE.BufferAttribute(sparklePositions, 3));
    sparkleGeometry.setAttribute('color', new THREE.BufferAttribute(sparkleColors, 3));
    const sparkles = new THREE.Points(sparkleGeometry, new THREE.PointsMaterial({
        size: 0.052,
        vertexColors: true,
        transparent: true,
        opacity: 0.75,
        depthWrite: false,
        sizeAttenuation: true,
    }));
    scene.add(sparkles);

    const orbitOne = new THREE.Mesh(
        new THREE.TorusGeometry(2.48, 0.008, 6, 180),
        new THREE.MeshBasicMaterial({ color: '#c9849e', transparent: true, opacity: 0.22 }),
    );
    orbitOne.rotation.set(0.56, 0.22, -0.28);
    scene.add(orbitOne);
    const orbitTwo = new THREE.Mesh(
        new THREE.TorusGeometry(2.05, 0.006, 6, 160),
        new THREE.MeshBasicMaterial({ color: '#fffafa', transparent: true, opacity: 0.76 }),
    );
    orbitTwo.rotation.set(-0.35, -0.28, 0.3);
    scene.add(orbitTwo);

    const fit = () => {
        const bounds = canvasRoot.getBoundingClientRect();
        const width = Math.max(1, Math.floor(bounds.width));
        const height = Math.max(1, Math.floor(bounds.height));
        camera.aspect = width / height;
        camera.position.z = width < 540 ? 9.1 : 8.4;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height, false);
        renderer.render(scene, camera);
    };

    let inView = false;
    let pageVisible = !document.hidden;
    let previousTime = 0;
    const baseX = flower.rotation.x;
    const render = (time = 0) => {
        if (!inView || !pageVisible) return;
        const delta = previousTime ? Math.min((time - previousTime) / 1000, 0.05) : 0;
        previousTime = time;
        if (!motionPreference.matches) {
            flower.rotation.y += delta * 0.12;
            sparkles.rotation.z += delta * 0.018;
            orbitOne.rotation.z += delta * 0.012;
            orbitTwo.rotation.x -= delta * 0.01;
        }
        renderer.render(scene, camera);
    };

    const observer = new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        if (inView && pageVisible && !motionPreference.matches) renderer.setAnimationLoop(render);
        else renderer.setAnimationLoop(null);
        if (inView) renderer.render(scene, camera);
    }, { threshold: 0.01 });
    observer.observe(canvasRoot);

    const resizeObserver = new ResizeObserver(fit);
    resizeObserver.observe(canvasRoot);
    document.addEventListener('visibilitychange', () => {
        pageVisible = !document.hidden;
        if (!pageVisible || motionPreference.matches) renderer.setAnimationLoop(null);
        else if (inView) renderer.setAnimationLoop(render);
    });

    canvasRoot.classList.add('has-webgl');
    fit();

    if (!motionPreference.matches) {
        const bloom = gsap.timeline({ delay: 0.2, defaults: { ease: 'back.out(1.4)' } });
        petalGroups.forEach(({ petal, index, ringIndex }) => {
            bloom.to(petal.scale, { x: 1, y: 1, z: 1, duration: 1.18, delay: ringIndex * 0.03 }, 0.12 + index * 0.035);
        });
        gsap.to(flower.position, { y: 0.16, duration: 4.8, repeat: -1, yoyo: true, ease: 'sine.inOut' });
        gsap.to(orbitTwo.rotation, { z: 0.42, duration: 22, repeat: -1, yoyo: true, ease: 'sine.inOut' });

        const quickX = gsap.quickTo(flower.rotation, 'x', { duration: 0.8, ease: 'power3.out' });
        const quickY = gsap.quickTo(flower.rotation, 'y', { duration: 0.9, ease: 'power3.out' });
        canvasRoot.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'touch') return;
            const bounds = canvasRoot.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = (event.clientY - bounds.top) / bounds.height - 0.5;
            quickX(baseX - y * 0.16);
            quickY(x * 0.22);
        });
        canvasRoot.addEventListener('pointerleave', () => { quickX(baseX); quickY(0); });

        gsap.to(flower.rotation, {
            z: '+=0.72',
            ease: 'none',
            scrollTrigger: { trigger: '.public-hero', start: 'top top', end: 'bottom top', scrub: 1 },
        });
    }

    window.addEventListener('pagehide', () => {
        renderer.setAnimationLoop(null);
        observer.disconnect();
        resizeObserver.disconnect();
        scene.traverse((object) => {
            object.geometry?.dispose();
            if (Array.isArray(object.material)) object.material.forEach((material) => material.dispose());
            else object.material?.dispose();
        });
        renderer.dispose();
    }, { once: true });

    return { flower };
}

async function startMotion() {
    const flowerScene = document.querySelector('[data-blossom-scene]');
    const flower = flowerScene ? await createFlower(flowerScene) : null;

    if (motionPreference.matches) {
        document.querySelectorAll('[data-reveal]').forEach((element) => element.classList.add('is-visible'));
        return;
    }

    if (isMarketingPage) {
        gsap.from('[data-hero-copy] > *', {
            y: 24,
            autoAlpha: 0,
            duration: 0.92,
            stagger: 0.1,
            ease: 'power3.out',
            delay: 0.12,
            clearProps: 'all',
        });

        gsap.utils.toArray('[data-reveal]:not(.public-care-card)').forEach((element) => {
            gsap.fromTo(element, { y: 28, autoAlpha: 0 }, {
                y: 0,
                autoAlpha: 1,
                duration: 0.82,
                ease: 'power3.out',
                clearProps: 'transform,opacity,visibility',
                scrollTrigger: { trigger: element, start: 'top 89%', once: true },
                onStart: () => element.classList.add('is-visible'),
            });
        });

        if (ScrollTrigger.batch) {
            ScrollTrigger.batch('.public-care-card', {
                start: 'top 90%',
                once: true,
                onEnter: (cards) => gsap.fromTo(cards, { y: 24, autoAlpha: 0 }, {
                    y: 0,
                    autoAlpha: 1,
                    duration: 0.72,
                    stagger: 0.11,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity,visibility',
                }),
            });
        }

        const progress = document.querySelector('[data-journey-progress]');
        if (progress) {
            gsap.to(progress, {
                scaleX: 1,
                ease: 'none',
                scrollTrigger: { trigger: '.public-journey-rail', start: 'top 78%', end: 'bottom 62%', scrub: 0.55 },
            });
        }

        if (flower?.flower) {
            gsap.to(flower.flower.scale, {
                x: 1.08,
                y: 1.08,
                z: 1.08,
                ease: 'none',
                scrollTrigger: { trigger: '.public-journey-section', start: 'top bottom', end: 'center center', scrub: 0.8 },
            });
        }

        await startMarketingScroll();
    } else {
        const workspaceIntro = gsap.utils.toArray('.role-hero, .patient-welcome, .admin-stat-grid .metric-card, .doctor-stat-grid .metric-card');
        if (workspaceIntro.length) {
            gsap.from(workspaceIntro, {
                y: 13,
                autoAlpha: 0,
                duration: 0.52,
                stagger: 0.055,
                ease: 'power2.out',
                clearProps: 'all',
            });
        }
    }

    document.querySelectorAll('[data-magnetic]').forEach((element) => {
        const moveX = gsap.quickTo(element, 'x', { duration: 0.35, ease: 'power3.out' });
        const moveY = gsap.quickTo(element, 'y', { duration: 0.35, ease: 'power3.out' });
        element.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'touch') return;
            const bounds = element.getBoundingClientRect();
            moveX((event.clientX - bounds.left - bounds.width / 2) * 0.06);
            moveY((event.clientY - bounds.top - bounds.height / 2) * 0.09);
        });
        element.addEventListener('pointerleave', () => { moveX(0); moveY(0); });
    });
}

startMotion().catch(() => document.querySelector('[data-blossom-scene]')?.classList.remove('has-webgl'));

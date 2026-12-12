(function (window, document) {
    'use strict';

    function createBallTexture(isMobileInit) {
        const c = document.createElement('canvas');
        c.width = isMobileInit ? 512 : 1024;
        c.height = isMobileInit ? 256 : 512;
        const ctx = c.getContext('2d');
        const scale = isMobileInit ? 0.5 : 1;

        // Base deep black-navy panel
        const grad = ctx.createLinearGradient(0, 0, c.width, c.height);
        grad.addColorStop(0, '#09152b');
        grad.addColorStop(0.5, '#1466d6');
        grad.addColorStop(1, '#071226');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, c.width, c.height);

        // Hexagonal / geometric football panel pattern in logo palette (Black, Royal Blue, Gold seams)
        const r = 46 * scale;
        const dx = r * 1.5;
        const dy = r * Math.sqrt(3);

        for (let col = -1; col < c.width / dx + 2; col++) {
            for (let row = -1; row < c.height / dy + 2; row++) {
                const cx = col * dx;
                const cy = row * dy + (col % 2 === 0 ? 0 : dy / 2);

                ctx.beginPath();
                for (let i = 0; i < 6; i++) {
                    const angle = (Math.PI / 3) * i;
                    const px = cx + (r - 2 * scale) * Math.cos(angle);
                    const py = cy + (r - 2 * scale) * Math.sin(angle);
                    if (i === 0) ctx.moveTo(px, py);
                    else ctx.lineTo(px, py);
                }
                ctx.closePath();

                const isDark = (col + row) % 3 === 0;
                const isAccent = (col + row) % 5 === 0;
                ctx.fillStyle = isDark ? '#060911' : (isAccent ? '#1466d6' : '#0f274d');
                ctx.fill();

                ctx.lineWidth = Math.max(1.8, 3.2 * scale);
                ctx.strokeStyle = '#f7e41c';
                ctx.stroke();
            }
        }

        const tex = new window.THREE.CanvasTexture(c);
        tex.wrapS = window.THREE.RepeatWrapping;
        tex.wrapT = window.THREE.ClampToEdgeWrapping;
        return tex;
    }

    function createPitchTexture(isMobileInit) {
        const size = isMobileInit ? 512 : 1024;
        const s = size / 1024;
        const c = document.createElement('canvas');
        c.width = size;
        c.height = size;
        const ctx = c.getContext('2d');

        // Kenji Arena royal-blue vinyl futsal pitch with dark stadium vignette
        const bg = ctx.createRadialGradient(512 * s, 512 * s, 80 * s, 512 * s, 512 * s, 620 * s);
        bg.addColorStop(0, '#103c85');
        bg.addColorStop(0.55, '#09224d');
        bg.addColorStop(1, '#040914');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, size, size);

        // Subtle court stripes
        ctx.fillStyle = 'rgba(255,255,255,0.025)';
        for (let y = 0; y < size; y += 64 * s) {
            ctx.fillRect(0, y, size, 32 * s);
        }

        // Crisp glowing court lines (White + Gold center accent)
        ctx.strokeStyle = 'rgba(247, 228, 28, 0.78)';
        ctx.lineWidth = Math.max(2.2, 4 * s);
        ctx.strokeRect(72 * s, 72 * s, 880 * s, 880 * s);

        // Halfway line
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.8)';
        ctx.lineWidth = Math.max(2, 3.5 * s);
        ctx.beginPath();
        ctx.moveTo(72 * s, 512 * s);
        ctx.lineTo(952 * s, 512 * s);
        ctx.stroke();

        // Center circle
        ctx.beginPath();
        ctx.arc(512 * s, 512 * s, 125 * s, 0, Math.PI * 2);
        ctx.stroke();

        // Center spot (Gold)
        ctx.fillStyle = '#f7e41c';
        ctx.beginPath();
        ctx.arc(512 * s, 512 * s, 9 * s, 0, Math.PI * 2);
        ctx.fill();

        // Top & Bottom Penalty Arcs
        ctx.beginPath();
        ctx.arc(512 * s, 72 * s, 160 * s, 0, Math.PI);
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(512 * s, 952 * s, 160 * s, Math.PI, Math.PI * 2);
        ctx.stroke();

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = isMobileInit ? 2 : 4;
        return tex;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('kenji-3d-canvas');
        if (!canvas || typeof window.THREE === 'undefined') return;

        const THREE = window.THREE;
        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const hasFinePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

        let isMobile = window.innerWidth < 768;
        let isCompact = window.innerWidth < 480;

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({
                canvas: canvas,
                antialias: !isMobile,
                alpha: true,
                powerPreference: isMobile ? 'default' : 'high-performance'
            });
        } catch (e) {
            return;
        }

        const scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x04070f, 0.04);

        const camera = new THREE.PerspectiveCamera(42, window.innerWidth / window.innerHeight, 0.1, 120);
        camera.position.set(0, 1.4, isMobile ? 9.6 : 8.6);

        // Lighting: Logo Royal Blue + Gold rim + Crisp White key
        scene.add(new THREE.AmbientLight(0x1e3a8a, 1.2));

        const keyLight = new THREE.DirectionalLight(0xffffff, 1.5);
        keyLight.position.set(6, 9, 7);
        scene.add(keyLight);

        const goldLight = new THREE.PointLight(0xf7e41c, 3.2, 26);
        goldLight.position.set(-5, 3, 5);
        scene.add(goldLight);

        const blueLight = new THREE.PointLight(0x1466d6, 3.6, 30);
        blueLight.position.set(6, -1, 4);
        scene.add(blueLight);

        // 1. 3D Futsal Ball Group
        const ballGroup = new THREE.Group();
        const ballGeo = new THREE.SphereGeometry(1.75, isMobile ? 32 : 48, isMobile ? 24 : 36);
        const ballMat = new THREE.MeshStandardMaterial({
            map: createBallTexture(isMobile),
            roughness: 0.36,
            metalness: 0.28,
            emissive: new THREE.Color(0x091833),
            emissiveIntensity: 0.42
        });
        const ballMesh = new THREE.Mesh(ballGeo, ballMat);
        ballGroup.add(ballMesh);

        // Glowing Gold Wireframe Seams Overlay
        const seamGeo = new THREE.IcosahedronGeometry(1.78, 1);
        const seamMat = new THREE.MeshBasicMaterial({
            color: 0xf7e41c,
            wireframe: true,
            transparent: true,
            opacity: 0.36
        });
        const seamMesh = new THREE.Mesh(seamGeo, seamMat);
        ballGroup.add(seamMesh);

        // Orbital Ring 1 (Gold)
        const ring1Geo = new THREE.TorusGeometry(2.55, 0.018, 10, isMobile ? 72 : 120);
        const ring1Mat = new THREE.MeshBasicMaterial({
            color: 0xf7e41c,
            transparent: true,
            opacity: 0.68
        });
        const ring1 = new THREE.Mesh(ring1Geo, ring1Mat);
        ring1.rotation.x = Math.PI * 0.42;
        ring1.rotation.y = 0.25;
        ballGroup.add(ring1);

        // Orbital Ring 2 (Royal Blue)
        const ring2Geo = new THREE.TorusGeometry(2.95, 0.014, 10, isMobile ? 72 : 120);
        const ring2Mat = new THREE.MeshBasicMaterial({
            color: 0x3b82f6,
            transparent: true,
            opacity: 0.52
        });
        const ring2 = new THREE.Mesh(ring2Geo, ring2Mat);
        ring2.rotation.x = -Math.PI * 0.36;
        ring2.rotation.z = 0.4;
        ballGroup.add(ring2);

        scene.add(ballGroup);

        // 2. 3D Royal-Blue Futsal Pitch below
        const pitchGeo = new THREE.PlaneGeometry(24, 24);
        const pitchMat = new THREE.MeshStandardMaterial({
            map: createPitchTexture(isMobile),
            roughness: 0.82,
            metalness: 0.12,
            transparent: true,
            opacity: 0.92
        });
        const pitch = new THREE.Mesh(pitchGeo, pitchMat);
        pitch.rotation.x = -Math.PI / 2;
        pitch.position.set(0, -3.1, -2);
        scene.add(pitch);

        // 3. Stadium Bowl Lights & Floating Gold/Blue Particles
        const particleCount = isMobile ? 160 : 480;
        const positions = new Float32Array(particleCount * 3);
        const colors = new Float32Array(particleCount * 3);
        const cGold = new THREE.Color(0xf7e41c);
        const cBlue = new THREE.Color(0x2563eb);
        const cWhite = new THREE.Color(0xe2e8f0);

        for (let i = 0; i < particleCount; i++) {
            const angle = Math.random() * Math.PI * 2;
            const radius = 8 + Math.random() * 14;
            positions[i * 3] = Math.cos(angle) * radius;
            positions[i * 3 + 1] = -1.5 + Math.random() * 11;
            positions[i * 3 + 2] = Math.sin(angle) * radius - 4;

            const pick = i % 3 === 0 ? cGold : (i % 3 === 1 ? cBlue : cWhite);
            colors[i * 3] = pick.r;
            colors[i * 3 + 1] = pick.g;
            colors[i * 3 + 2] = pick.b;
        }

        const pGeo = new THREE.BufferGeometry();
        pGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        pGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

        const pMat = new THREE.PointsMaterial({
            size: isMobile ? 0.13 : 0.14,
            vertexColors: true,
            transparent: true,
            opacity: 0.85
        });
        const stadiumLights = new THREE.Points(pGeo, pMat);
        scene.add(stadiumLights);

        function applyResponsiveLayout() {
            const w = window.innerWidth;
            const h = window.innerHeight;
            isMobile = w < 768;
            isCompact = w < 480;

            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.25 : 2));
            renderer.setSize(w, h, false);

            camera.fov = isCompact ? 56 : (isMobile ? 50 : 42);
            camera.aspect = w / Math.max(1, h);
            camera.updateProjectionMatrix();

            const ballScale = isCompact ? 0.64 : (isMobile ? 0.74 : 1);
            ballGroup.scale.setScalar(ballScale);
            pitch.position.y = isMobile ? -2.75 : -3.1;
            updateScrollTarget();
        }

        document.body.classList.add('has-3d-bg');

        // Scroll & Mouse state
        let targetScroll = 0;
        let smoothScroll = 0;
        let mouseX = 0;
        let mouseY = 0;

        function updateScrollTarget() {
            const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            targetScroll = Math.min(1, Math.max(0, window.scrollY / maxScroll));
        }

        applyResponsiveLayout();
        ballGroup.position.set(isMobile ? 0.25 : 2.9, isMobile ? 0.95 : 0.7, 0);

        window.addEventListener('scroll', updateScrollTarget, { passive: true });
        if (hasFinePointer) {
            window.addEventListener('mousemove', function (e) {
                mouseX = (e.clientX / window.innerWidth - 0.5) * 2;
                mouseY = (e.clientY / window.innerHeight - 0.5) * 2;
            }, { passive: true });
        }

        let resizeTimer = null;
        function onViewportChange() {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(applyResponsiveLayout, 100);
        }
        window.addEventListener('resize', onViewportChange, { passive: true });
        window.addEventListener('orientationchange', onViewportChange, { passive: true });

        const clock = new THREE.Clock();
        let rafId = null;
        let isPaused = false;

        function animate() {
            if (isPaused) return;
            rafId = window.requestAnimationFrame(animate);

            const t = clock.getElapsedTime();
            smoothScroll += (targetScroll - smoothScroll) * 0.06;

            // Choreographed scroll path tuned for both desktop wide & mobile portrait
            const spread = isCompact ? 0.55 : (isMobile ? 0.75 : 3.0);
            const baseY = isMobile ? 1.05 : 0.85;
            const ySwing = isMobile ? 1.05 : 1.45;
            const bx = Math.cos(smoothScroll * Math.PI * 2.1) * spread;
            const by = baseY - Math.sin(smoothScroll * Math.PI) * ySwing + Math.sin(t * 1.4) * 0.1;
            const bz = -smoothScroll * (isMobile ? 1.4 : 2.2) + Math.sin(smoothScroll * Math.PI * 2) * (isMobile ? 0.55 : 0.9);

            ballGroup.position.x += (bx - ballGroup.position.x) * 0.08;
            ballGroup.position.y += (by - ballGroup.position.y) * 0.08;
            ballGroup.position.z += (bz - ballGroup.position.z) * 0.08;

            if (!reduceMotion) {
                ballMesh.rotation.y = t * 0.28 + smoothScroll * Math.PI * 3.2;
                ballMesh.rotation.x = t * 0.14 + smoothScroll * Math.PI * 1.4;
                seamMesh.rotation.copy(ballMesh.rotation);
                ring1.rotation.z = t * 0.22 + smoothScroll * 2.4;
                ring2.rotation.y = -t * 0.18 - smoothScroll * 1.8;
                stadiumLights.rotation.y = t * 0.025 + smoothScroll * 0.5;
            }

            // Camera glides smoothly over pitch as user scrolls
            const camX = isMobile ? Math.sin(t * 0.35) * 0.18 : mouseX * 0.45;
            const camY = (isMobile ? 1.75 : 1.55) + smoothScroll * (isMobile ? 1.6 : 2.1) - (isMobile ? 0 : mouseY * 0.25);
            const camZ = (isMobile ? 9.6 : 8.4) - Math.sin(smoothScroll * Math.PI) * (isMobile ? 1.0 : 1.6);

            camera.position.x += (camX - camera.position.x) * 0.06;
            camera.position.y += (camY - camera.position.y) * 0.06;
            camera.position.z += (camZ - camera.position.z) * 0.06;
            camera.lookAt(0, (isMobile ? -0.15 : -0.35) - smoothScroll * 0.55, -1.5);

            renderer.render(scene, camera);
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                isPaused = true;
                if (rafId) {
                    window.cancelAnimationFrame(rafId);
                    rafId = null;
                }
            } else if (isPaused) {
                isPaused = false;
                clock.getDelta();
                animate();
            }
        });

        animate();
    });
})(window, document);

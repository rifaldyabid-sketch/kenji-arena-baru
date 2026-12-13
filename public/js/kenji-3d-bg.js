(function (window, document) {
    'use strict';

    function createBallTextures(isMobileInit) {
        const w = isMobileInit ? 512 : 1024;
        const h = isMobileInit ? 256 : 512;
        const scale = isMobileInit ? 0.5 : 1;

        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        const ctx = c.getContext('2d');

        const em = document.createElement('canvas');
        em.width = w;
        em.height = h;
        const ectx = em.getContext('2d');

        // Vibrant royal-blue & deep-navy base matching K3NJI FUTSAL logo
        const grad = ctx.createLinearGradient(0, 0, w, h);
        grad.addColorStop(0, '#0d2654');
        grad.addColorStop(0.5, '#1d74f5');
        grad.addColorStop(1, '#0b1e44');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        ectx.fillStyle = '#061126';
        ectx.fillRect(0, 0, w, h);

        const r = 46 * scale;
        const dx = r * 1.5;
        const dy = r * Math.sqrt(3);

        for (let col = -1; col < w / dx + 2; col++) {
            for (let row = -1; row < h / dy + 2; row++) {
                const cx = col * dx;
                const cy = row * dy + (col % 2 === 0 ? 0 : dy / 2);

                const drawHex = function (targetCtx, inset) {
                    targetCtx.beginPath();
                    for (let i = 0; i < 6; i++) {
                        const angle = (Math.PI / 3) * i;
                        const px = cx + (r - inset) * Math.cos(angle);
                        const py = cy + (r - inset) * Math.sin(angle);
                        if (i === 0) targetCtx.moveTo(px, py);
                        else targetCtx.lineTo(px, py);
                    }
                    targetCtx.closePath();
                };

                const mod = Math.abs(col * 3 + row * 5) % 6;
                const panelGrad = ctx.createRadialGradient(cx - r * 0.2, cy - r * 0.2, 2, cx, cy, r);
                if (mod === 0 || mod === 3) {
                    // Rich glossy carbon-navy panel
                    panelGrad.addColorStop(0, '#172d56');
                    panelGrad.addColorStop(1, '#091224');
                } else if (mod === 1 || mod === 4) {
                    // Vibrant K3NJI Royal Blue panel
                    panelGrad.addColorStop(0, '#3b9eff');
                    panelGrad.addColorStop(0.65, '#1466d6');
                    panelGrad.addColorStop(1, '#0e47a1');
                } else {
                    // Electric Cobalt Accent panel
                    panelGrad.addColorStop(0, '#2563eb');
                    panelGrad.addColorStop(1, '#102a5c');
                }

                drawHex(ctx, 2.2 * scale);
                ctx.fillStyle = panelGrad;
                ctx.fill();

                // Luminous Gold Seams
                ctx.save();
                ctx.shadowColor = '#ffe838';
                ctx.shadowBlur = 7 * scale;
                ctx.lineWidth = Math.max(2.2, 3.8 * scale);
                ctx.strokeStyle = '#ffe838';
                ctx.stroke();
                ctx.restore();

                // Subtle inner crisp white micro-highlight on blue panels
                if (mod === 1 || mod === 4) {
                    drawHex(ctx, 7.5 * scale);
                    ctx.lineWidth = Math.max(0.8, 1.2 * scale);
                    ctx.strokeStyle = 'rgba(255, 255, 255, 0.22)';
                    ctx.stroke();
                }

                // Emissive map: glowing gold seams + soft blue panel core
                drawHex(ectx, 2.2 * scale);
                if (mod === 1 || mod === 4) {
                    ectx.fillStyle = '#0d3b8c';
                    ectx.fill();
                }
                ectx.save();
                ectx.shadowColor = '#f7e41c';
                ectx.shadowBlur = 9 * scale;
                ectx.lineWidth = Math.max(2.0, 3.4 * scale);
                ectx.strokeStyle = '#ffd91a';
                ectx.stroke();
                ectx.restore();
            }
        }

        const map = new window.THREE.CanvasTexture(c);
        map.wrapS = window.THREE.RepeatWrapping;
        map.wrapT = window.THREE.ClampToEdgeWrapping;
        if (window.THREE.SRGBColorSpace) map.colorSpace = window.THREE.SRGBColorSpace;

        const emissiveMap = new window.THREE.CanvasTexture(em);
        emissiveMap.wrapS = window.THREE.RepeatWrapping;
        emissiveMap.wrapT = window.THREE.ClampToEdgeWrapping;
        if (window.THREE.SRGBColorSpace) emissiveMap.colorSpace = window.THREE.SRGBColorSpace;

        return { map: map, emissiveMap: emissiveMap };
    }

    function createAuraTexture() {
        const c = document.createElement('canvas');
        c.width = 256;
        c.height = 256;
        const ctx = c.getContext('2d');
        const g = ctx.createRadialGradient(128, 128, 12, 128, 128, 128);
        g.addColorStop(0, 'rgba(247, 228, 28, 0.42)');
        g.addColorStop(0.35, 'rgba(37, 133, 255, 0.34)');
        g.addColorStop(0.68, 'rgba(20, 102, 214, 0.14)');
        g.addColorStop(1, 'rgba(4, 7, 15, 0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 256, 256);

        const tex = new window.THREE.CanvasTexture(c);
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
        return tex;
    }

    function createPitchTexture(isMobileInit) {
        const size = isMobileInit ? 512 : 1024;
        const s = size / 1024;
        const c = document.createElement('canvas');
        c.width = size;
        c.height = size;
        const ctx = c.getContext('2d');

        // Vibrant Kenji Arena royal-blue vinyl futsal pitch
        const bg = ctx.createRadialGradient(512 * s, 512 * s, 70 * s, 512 * s, 512 * s, 640 * s);
        bg.addColorStop(0, '#1654b8');
        bg.addColorStop(0.55, '#0b2d68');
        bg.addColorStop(1, '#040914');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, size, size);

        // Subtle court stripes
        ctx.fillStyle = 'rgba(255,255,255,0.032)';
        for (let y = 0; y < size; y += 64 * s) {
            ctx.fillRect(0, y, size, 32 * s);
        }

        // Crisp glowing court lines (Gold outer + White inner)
        ctx.strokeStyle = 'rgba(255, 232, 56, 0.85)';
        ctx.lineWidth = Math.max(2.4, 4.4 * s);
        ctx.strokeRect(72 * s, 72 * s, 880 * s, 880 * s);

        ctx.strokeStyle = 'rgba(255, 255, 255, 0.86)';
        ctx.lineWidth = Math.max(2.2, 3.8 * s);
        ctx.beginPath();
        ctx.moveTo(72 * s, 512 * s);
        ctx.lineTo(952 * s, 512 * s);
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(512 * s, 512 * s, 125 * s, 0, Math.PI * 2);
        ctx.stroke();

        ctx.fillStyle = '#ffe838';
        ctx.beginPath();
        ctx.arc(512 * s, 512 * s, 10 * s, 0, Math.PI * 2);
        ctx.fill();

        ctx.beginPath();
        ctx.arc(512 * s, 72 * s, 160 * s, 0, Math.PI);
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(512 * s, 952 * s, 160 * s, Math.PI, Math.PI * 2);
        ctx.stroke();

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = isMobileInit ? 2 : 4;
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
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

        if (THREE.ACESFilmicToneMapping) {
            renderer.toneMapping = THREE.ACESFilmicToneMapping;
            renderer.toneMappingExposure = 1.28;
        }

        const scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x040814, 0.026);

        const camera = new THREE.PerspectiveCamera(42, window.innerWidth / window.innerHeight, 0.1, 120);
        camera.position.set(0, 1.4, isMobile ? 9.6 : 8.6);

        // Vibrant Stadium Lighting (Sky-Blue Hemisphere + Crisp White Key + Gold & Royal-Blue Rim)
        scene.add(new THREE.HemisphereLight(0x93c5fd, 0x0b1d40, 1.35));
        scene.add(new THREE.AmbientLight(0x1d4ed8, 0.75));

        const keyLight = new THREE.DirectionalLight(0xffffff, 2.15);
        keyLight.position.set(5, 8, 9);
        scene.add(keyLight);

        const goldLight = new THREE.PointLight(0xffe838, 4.8, 32);
        goldLight.position.set(-4.5, 3.5, 6);
        scene.add(goldLight);

        const blueLight = new THREE.PointLight(0x2585ff, 5.4, 34);
        blueLight.position.set(6, -0.5, 6);
        scene.add(blueLight);

        const rimLight = new THREE.DirectionalLight(0xf7e41c, 1.4);
        rimLight.position.set(-6, 5, -6);
        scene.add(rimLight);

        // 1. 3D Futsal Ball Group
        const ballGroup = new THREE.Group();
        const ballTextures = createBallTextures(isMobile);
        const ballGeo = new THREE.SphereGeometry(1.78, isMobile ? 32 : 48, isMobile ? 24 : 36);
        const ballMat = new THREE.MeshStandardMaterial({
            map: ballTextures.map,
            emissive: new THREE.Color(0xffffff),
            emissiveMap: ballTextures.emissiveMap,
            emissiveIntensity: 0.72,
            roughness: 0.28,
            metalness: 0.34
        });
        const ballMesh = new THREE.Mesh(ballGeo, ballMat);
        ballGroup.add(ballMesh);

        // Luminous Gold Wireframe Seams Overlay
        const seamGeo = new THREE.IcosahedronGeometry(1.81, 1);
        const seamMat = new THREE.MeshBasicMaterial({
            color: 0xffe838,
            wireframe: true,
            transparent: true,
            opacity: 0.45
        });
        const seamMesh = new THREE.Mesh(seamGeo, seamMat);
        ballGroup.add(seamMesh);

        // Soft Golden-Blue Stadium Aura behind the ball
        const auraMat = new THREE.SpriteMaterial({
            map: createAuraTexture(),
            transparent: true,
            blending: THREE.AdditiveBlending,
            depthWrite: false,
            opacity: 0.85
        });
        const auraSprite = new THREE.Sprite(auraMat);
        auraSprite.scale.set(6.4, 6.4, 1);
        ballGroup.add(auraSprite);

        // Orbital Ring 1 (Vivid Gold)
        const ring1Geo = new THREE.TorusGeometry(2.58, 0.024, 10, isMobile ? 72 : 120);
        const ring1Mat = new THREE.MeshBasicMaterial({
            color: 0xffe838,
            transparent: true,
            opacity: 0.88
        });
        const ring1 = new THREE.Mesh(ring1Geo, ring1Mat);
        ring1.rotation.x = Math.PI * 0.42;
        ring1.rotation.y = 0.25;
        ballGroup.add(ring1);

        // Orbital Ring 2 (Electric Sky-Royal Blue)
        const ring2Geo = new THREE.TorusGeometry(2.98, 0.019, 10, isMobile ? 72 : 120);
        const ring2Mat = new THREE.MeshBasicMaterial({
            color: 0x38bdf8,
            transparent: true,
            opacity: 0.72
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
            roughness: 0.72,
            metalness: 0.14,
            transparent: true,
            opacity: 0.94
        });
        const pitch = new THREE.Mesh(pitchGeo, pitchMat);
        pitch.rotation.x = -Math.PI / 2;
        pitch.position.set(0, -3.1, -2);
        scene.add(pitch);

        // 3. Stadium Bowl Lights & Floating Gold/Blue Particles
        const particleCount = isMobile ? 160 : 480;
        const positions = new Float32Array(particleCount * 3);
        const colors = new Float32Array(particleCount * 3);
        const cGold = new THREE.Color(0xffe838);
        const cBlue = new THREE.Color(0x38bdf8);
        const cWhite = new THREE.Color(0xf8fafc);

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
            size: isMobile ? 0.14 : 0.16,
            vertexColors: true,
            transparent: true,
            opacity: 0.92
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

            const ballScale = isCompact ? 0.66 : (isMobile ? 0.76 : 1);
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

            // Subtle breathing glow on aura
            const pulse = 6.2 + Math.sin(t * 1.8) * 0.35;
            auraSprite.scale.set(pulse, pulse, 1);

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

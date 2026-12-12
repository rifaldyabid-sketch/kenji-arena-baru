(function (window, document) {
    'use strict';

    function createBallTexture() {
        const c = document.createElement('canvas');
        c.width = 1024;
        c.height = 512;
        const ctx = c.getContext('2d');

        // Base deep black-navy panel
        const grad = ctx.createLinearGradient(0, 0, c.width, c.height);
        grad.addColorStop(0, '#09152b');
        grad.addColorStop(0.5, '#1466d6');
        grad.addColorStop(1, '#071226');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, c.width, c.height);

        // Hexagonal / geometric football panel pattern in logo palette (Black, Royal Blue, Gold seams)
        const r = 46;
        const dx = r * 1.5;
        const dy = r * Math.sqrt(3);

        for (let col = -1; col < c.width / dx + 2; col++) {
            for (let row = -1; row < c.height / dy + 2; row++) {
                const cx = col * dx;
                const cy = row * dy + (col % 2 === 0 ? 0 : dy / 2);

                ctx.beginPath();
                for (let i = 0; i < 6; i++) {
                    const angle = (Math.PI / 3) * i;
                    const px = cx + (r - 2) * Math.cos(angle);
                    const py = cy + (r - 2) * Math.sin(angle);
                    if (i === 0) ctx.moveTo(px, py);
                    else ctx.lineTo(px, py);
                }
                ctx.closePath();

                const isDark = (col + row) % 3 === 0;
                const isAccent = (col + row) % 5 === 0;
                ctx.fillStyle = isDark ? '#060911' : (isAccent ? '#1466d6' : '#0f274d');
                ctx.fill();

                ctx.lineWidth = 3.2;
                ctx.strokeStyle = '#f7e41c';
                ctx.stroke();
            }
        }

        const tex = new window.THREE.CanvasTexture(c);
        tex.wrapS = window.THREE.RepeatWrapping;
        tex.wrapT = window.THREE.ClampToEdgeWrapping;
        return tex;
    }

    function createPitchTexture() {
        const c = document.createElement('canvas');
        c.width = 1024;
        c.height = 1024;
        const ctx = c.getContext('2d');

        // Kenji Arena royal-blue vinyl futsal pitch with dark stadium vignette
        const bg = ctx.createRadialGradient(512, 512, 80, 512, 512, 620);
        bg.addColorStop(0, '#103c85');
        bg.addColorStop(0.55, '#09224d');
        bg.addColorStop(1, '#040914');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, 1024, 1024);

        // Subtle court stripes
        ctx.fillStyle = 'rgba(255,255,255,0.025)';
        for (let y = 0; y < 1024; y += 64) {
            ctx.fillRect(0, y, 1024, 32);
        }

        // Crisp glowing court lines (White + Gold center accent)
        ctx.strokeStyle = 'rgba(247, 228, 28, 0.72)';
        ctx.lineWidth = 4;
        ctx.strokeRect(72, 72, 880, 880);

        // Halfway line
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.78)';
        ctx.lineWidth = 3.5;
        ctx.beginPath();
        ctx.moveTo(72, 512);
        ctx.lineTo(952, 512);
        ctx.stroke();

        // Center circle
        ctx.beginPath();
        ctx.arc(512, 512, 125, 0, Math.PI * 2);
        ctx.stroke();

        // Center spot (Gold)
        ctx.fillStyle = '#f7e41c';
        ctx.beginPath();
        ctx.arc(512, 512, 9, 0, Math.PI * 2);
        ctx.fill();

        // Top & Bottom Penalty Arcs
        ctx.beginPath();
        ctx.arc(512, 72, 160, 0, Math.PI);
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(512, 952, 160, Math.PI, Math.PI * 2);
        ctx.stroke();

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = 4;
        return tex;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('kenji-3d-canvas');
        if (!canvas || typeof window.THREE === 'undefined') return;

        const THREE = window.THREE;
        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const isMobile = window.innerWidth < 768;

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: !isMobile, alpha: true, powerPreference: 'high-performance' });
        } catch (e) {
            return;
        }

        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.5 : 2));
        renderer.setSize(window.innerWidth, window.innerHeight);

        const scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x04070f, 0.042);

        const camera = new THREE.PerspectiveCamera(42, window.innerWidth / window.innerHeight, 0.1, 120);
        camera.position.set(0, 1.4, 8.6);

        // Lighting: Logo Royal Blue + Gold rim + Crisp White key
        scene.add(new THREE.AmbientLight(0x1e3a8a, 1.15));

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
        const ballGeo = new THREE.SphereGeometry(1.75, 48, 36);
        const ballMat = new THREE.MeshStandardMaterial({
            map: createBallTexture(),
            roughness: 0.36,
            metalness: 0.28,
            emissive: new THREE.Color(0x091833),
            emissiveIntensity: 0.4
        });
        const ballMesh = new THREE.Mesh(ballGeo, ballMat);
        ballGroup.add(ballMesh);

        // Glowing Gold Wireframe Seams Overlay (like the reference video!)
        const seamGeo = new THREE.IcosahedronGeometry(1.78, 1);
        const seamMat = new THREE.MeshBasicMaterial({
            color: 0xf7e41c,
            wireframe: true,
            transparent: true,
            opacity: 0.34
        });
        const seamMesh = new THREE.Mesh(seamGeo, seamMat);
        ballGroup.add(seamMesh);

        // Orbital Ring 1 (Gold)
        const ring1Geo = new THREE.TorusGeometry(2.55, 0.016, 12, 120);
        const ring1Mat = new THREE.MeshBasicMaterial({
            color: 0xf7e41c,
            transparent: true,
            opacity: 0.65
        });
        const ring1 = new THREE.Mesh(ring1Geo, ring1Mat);
        ring1.rotation.x = Math.PI * 0.42;
        ring1.rotation.y = 0.25;
        ballGroup.add(ring1);

        // Orbital Ring 2 (Royal Blue)
        const ring2Geo = new THREE.TorusGeometry(2.95, 0.013, 12, 120);
        const ring2Mat = new THREE.MeshBasicMaterial({
            color: 0x3b82f6,
            transparent: true,
            opacity: 0.5
        });
        const ring2 = new THREE.Mesh(ring2Geo, ring2Mat);
        ring2.rotation.x = -Math.PI * 0.36;
        ring2.rotation.z = 0.4;
        ballGroup.add(ring2);

        ballGroup.position.set(isMobile ? 0.6 : 2.9, 0.7, 0);
        scene.add(ballGroup);

        // 2. 3D Royal-Blue Futsal Pitch below
        const pitchGeo = new THREE.PlaneGeometry(24, 24);
        const pitchMat = new THREE.MeshStandardMaterial({
            map: createPitchTexture(),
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
        const particleCount = isMobile ? 220 : 480;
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
            size: isMobile ? 0.11 : 0.14,
            vertexColors: true,
            transparent: true,
            opacity: 0.85
        });
        const stadiumLights = new THREE.Points(pGeo, pMat);
        scene.add(stadiumLights);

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

        window.addEventListener('scroll', updateScrollTarget, { passive: true });
        window.addEventListener('mousemove', function (e) {
            mouseX = (e.clientX / window.innerWidth - 0.5) * 2;
            mouseY = (e.clientY / window.innerHeight - 0.5) * 2;
        }, { passive: true });

        window.addEventListener('resize', function () {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });

        updateScrollTarget();

        const clock = new THREE.Clock();

        function animate() {
            window.requestAnimationFrame(animate);

            const t = clock.getElapsedTime();
            smoothScroll += (targetScroll - smoothScroll) * 0.06;

            // Choreographed scroll path (matching reference video flow!)
            const spread = isMobile ? 1.1 : 3.0;
            const bx = Math.cos(smoothScroll * Math.PI * 2.1) * spread;
            const by = 0.85 - Math.sin(smoothScroll * Math.PI) * 1.45 + Math.sin(t * 1.4) * 0.12;
            const bz = -smoothScroll * 2.2 + Math.sin(smoothScroll * Math.PI * 2) * 0.9;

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
            const camX = mouseX * 0.45;
            const camY = 1.55 + smoothScroll * 2.1 - mouseY * 0.25;
            const camZ = 8.4 - Math.sin(smoothScroll * Math.PI) * 1.6;

            camera.position.x += (camX - camera.position.x) * 0.06;
            camera.position.y += (camY - camera.position.y) * 0.06;
            camera.position.z += (camZ - camera.position.z) * 0.06;
            camera.lookAt(0, -0.35 - smoothScroll * 0.6, -1.5);

            renderer.render(scene, camera);
        }

        animate();
    });
})(window, document);

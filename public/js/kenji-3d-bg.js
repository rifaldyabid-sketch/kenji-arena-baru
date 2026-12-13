(function (window, document) {
    'use strict';

    /**
     * Draw a 5-point star on 2D canvas
     */
    function drawStar(ctx, cx, cy, spikes, outerR, innerR) {
        let rot = (Math.PI / 2) * 3;
        const step = Math.PI / spikes;
        ctx.beginPath();
        ctx.moveTo(cx, cy - outerR);
        for (let i = 0; i < spikes; i++) {
            ctx.lineTo(cx + Math.cos(rot) * outerR, cy + Math.sin(rot) * outerR);
            rot += step;
            ctx.lineTo(cx + Math.cos(rot) * innerR, cy + Math.sin(rot) * innerR);
            rot += step;
        }
        ctx.closePath();
    }

    /**
     * Procedurally paint the Adidas Trionda (World Cup 2026) match ball equirectangular texture
     * Pure white base + flowing Tri-Wave Blue (stars), Red (3-stripes), and Green panels + seams
     */
    function createTriondaBallTextures(isMobileInit) {
        const w = isMobileInit ? 1024 : 2048;
        const h = isMobileInit ? 512 : 1024;
        const s = w / 2048;

        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        const ctx = c.getContext('2d');

        // Bump canvas for realistic match-ball micro-texture & panel seams
        const b = document.createElement('canvas');
        b.width = w;
        b.height = h;
        const bctx = b.getContext('2d');

        // 1. Pure crisp match-ball white base with subtle pearl sheen
        const baseGrad = ctx.createLinearGradient(0, 0, 0, h);
        baseGrad.addColorStop(0, '#f4f7fb');
        baseGrad.addColorStop(0.5, '#ffffff');
        baseGrad.addColorStop(1, '#e8eef5');
        ctx.fillStyle = baseGrad;
        ctx.fillRect(0, 0, w, h);

        bctx.fillStyle = '#888888';
        bctx.fillRect(0, 0, w, h);

        // Subtle pebbled dimple grain across leather
        ctx.fillStyle = 'rgba(15, 23, 42, 0.022)';
        bctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
        const step = 14 * s;
        for (let y = 0; y < h; y += step) {
            for (let x = (Math.floor(y / step) % 2) * (step * 0.5); x < w; x += step) {
                ctx.fillRect(x, y, 3 * s, 3 * s);
                bctx.fillRect(x, y, 4 * s, 4 * s);
            }
        }

        // Helper to paint one of the 3 flowing tri-wave lobes (Blue, Red, Green) around the sphere
        function drawTriWaveLobe(centerX, centerY, primaryLight, primaryMid, primaryDark, trimColor, theme) {
            ctx.save();
            ctx.translate(centerX, centerY);

            // Flowing rounded wave-shield shape (inspired by Trionda 2026)
            ctx.beginPath();
            ctx.moveTo(-220 * s, -150 * s);
            ctx.bezierCurveTo(-110 * s, -290 * s, 140 * s, -280 * s, 230 * s, -110 * s);
            ctx.bezierCurveTo(300 * s, 30 * s, 210 * s, 240 * s, 50 * s, 265 * s);
            ctx.bezierCurveTo(-110 * s, 290 * s, -270 * s, 175 * s, -275 * s, 20 * s);
            ctx.bezierCurveTo(-280 * s, -60 * s, -260 * s, -105 * s, -220 * s, -150 * s);
            ctx.closePath();

            const lg = ctx.createLinearGradient(-220 * s, -220 * s, 240 * s, 240 * s);
            lg.addColorStop(0, primaryLight);
            lg.addColorStop(0.55, primaryMid);
            lg.addColorStop(1, primaryDark);
            ctx.fillStyle = lg;
            ctx.fill();

            // Clip inside the colored panel for intricate graphic details
            ctx.save();
            ctx.clip();

            // Fine diagonal hatch lines inside panel (signature Trionda print)
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.16)';
            ctx.lineWidth = 3 * s;
            for (let d = -420 * s; d < 420 * s; d += 18 * s) {
                ctx.beginPath();
                ctx.moveTo(d, -320 * s);
                ctx.lineTo(d + 220 * s, 320 * s);
                ctx.stroke();
            }

            if (theme === 'blue') {
                // Blue USA-inspired stars motif
                const stars = [
                    [-115, -95, 36], [105, -75, 42], [-125, 110, 32],
                    [115, 95, 38], [0, -165, 26], [15, 170, 28]
                ];
                stars.forEach(function (st) {
                    drawStar(ctx, st[0] * s, st[1] * s, 5, st[2] * s, st[2] * 0.45 * s);
                    ctx.fillStyle = 'rgba(56, 189, 248, 0.65)';
                    ctx.fill();
                    ctx.lineWidth = 3 * s;
                    ctx.strokeStyle = '#082f6e';
                    ctx.stroke();
                });

                // Crisp white central "26" emblem badge
                ctx.fillStyle = '#ffffff';
                ctx.font = '800 ' + Math.round(118 * s) + 'px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('26', 0, -10 * s);

                ctx.font = '800 ' + Math.round(30 * s) + 'px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.fillText('KENJI', 0, 74 * s);
            } else if (theme === 'red') {
                // Red Canada-inspired dynamic angular stripes & crisp white 3-bars
                ctx.fillStyle = 'rgba(127, 29, 29, 0.42)';
                ctx.beginPath();
                ctx.moveTo(-260 * s, -60 * s);
                ctx.lineTo(60 * s, -260 * s);
                ctx.lineTo(180 * s, -120 * s);
                ctx.lineTo(-140 * s, 120 * s);
                ctx.closePath();
                ctx.fill();

                // Crisp white 3-bar sport mark
                ctx.fillStyle = '#ffffff';
                ctx.save();
                ctx.rotate(-0.35);
                ctx.fillRect(-75 * s, 10 * s, 30 * s, 72 * s);
                ctx.fillRect(-25 * s, -22 * s, 30 * s, 104 * s);
                ctx.fillRect(25 * s, -56 * s, 30 * s, 138 * s);
                ctx.restore();
            } else if (theme === 'green') {
                // Green Mexico-inspired geometric chevrons & vibrant accents
                ctx.strokeStyle = 'rgba(134, 239, 172, 0.55)';
                ctx.lineWidth = 9 * s;
                for (let k = -2; k <= 2; k++) {
                    ctx.beginPath();
                    ctx.moveTo(-160 * s, k * 58 * s - 24 * s);
                    ctx.lineTo(0, k * 58 * s + 34 * s);
                    ctx.lineTo(160 * s, k * 58 * s - 24 * s);
                    ctx.stroke();
                }

                ctx.fillStyle = '#ffffff';
                ctx.font = '800 ' + Math.round(34 * s) + 'px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('TRIONDA', 0, 12 * s);
            }

            ctx.restore();

            // Bold flowing ribbon border trim around each panel
            ctx.lineWidth = 15 * s;
            ctx.strokeStyle = trimColor;
            ctx.stroke();

            // White outer halo gap separating ribbon from adjacent wave
            ctx.lineWidth = 5 * s;
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)';
            ctx.stroke();

            ctx.restore();

            // Deep panel seam in bump map
            bctx.save();
            bctx.translate(centerX, centerY);
            bctx.beginPath();
            bctx.moveTo(-220 * s, -150 * s);
            bctx.bezierCurveTo(-110 * s, -290 * s, 140 * s, -280 * s, 230 * s, -110 * s);
            bctx.bezierCurveTo(300 * s, 30 * s, 210 * s, 240 * s, 50 * s, 265 * s);
            bctx.bezierCurveTo(-110 * s, 290 * s, -270 * s, 175 * s, -275 * s, 20 * s);
            bctx.bezierCurveTo(-280 * s, -60 * s, -260 * s, -105 * s, -220 * s, -150 * s);
            bctx.closePath();
            bctx.lineWidth = 10 * s;
            bctx.strokeStyle = '#222222';
            bctx.stroke();
            bctx.restore();
        }

        // Connecting sweeping S-ribbons across the equator (classic Trionda flow)
        function drawSweepingRibbon(yOffset, color, widthPx) {
            ctx.beginPath();
            for (let x = 0; x <= w; x += 24 * s) {
                const y = h * 0.5 + Math.sin((x / w) * Math.PI * 4 + yOffset) * (185 * s);
                if (x === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = color;
            ctx.lineWidth = widthPx * s;
            ctx.lineCap = 'round';
            ctx.stroke();
        }

        drawSweepingRibbon(0.2, '#1d4ed8', 22);
        drawSweepingRibbon(2.3, '#991b1b', 20);
        drawSweepingRibbon(4.4, '#15803d', 20);

        // Paint the 3 signature panels wrapped seamlessly around longitude
        // Blue panel (front & back offset)
        drawTriWaveLobe(w * 0.18, h * 0.48, '#38bdf8', '#0284c7', '#1d4ed8', '#1e3a8a', 'blue');
        // Red panel
        drawTriWaveLobe(w * 0.50, h * 0.54, '#ef4444', '#dc2626', '#991b1b', '#7f1d1d', 'red');
        // Green panel
        drawTriWaveLobe(w * 0.82, h * 0.46, '#4ade80', '#16a34a', '#166534', '#14532d', 'green');

        // Top & bottom polar accents so poles also look authentic when ball spins
        drawTriWaveLobe(w * 0.34, h * 0.14, '#4ade80', '#16a34a', '#15803d', '#14532d', 'green');
        drawTriWaveLobe(w * 0.68, h * 0.86, '#38bdf8', '#0284c7', '#1d4ed8', '#1e3a8a', 'blue');

        const map = new window.THREE.CanvasTexture(c);
        map.wrapS = window.THREE.RepeatWrapping;
        map.wrapT = window.THREE.ClampToEdgeWrapping;
        map.anisotropy = isMobileInit ? 2 : 4;
        if (window.THREE.SRGBColorSpace) map.colorSpace = window.THREE.SRGBColorSpace;

        const bumpMap = new window.THREE.CanvasTexture(b);
        bumpMap.wrapS = window.THREE.RepeatWrapping;
        bumpMap.wrapT = window.THREE.ClampToEdgeWrapping;

        return { map: map, bumpMap: bumpMap };
    }

    /**
     * Realistic mowed stadium grass pitch with alternating turf stripes & bright white chalk lines
     */
    function createRealGrassPitchTexture(isMobileInit) {
        const size = isMobileInit ? 512 : 1024;
        const s = size / 1024;
        const c = document.createElement('canvas');
        c.width = size;
        c.height = size;
        const ctx = c.getContext('2d');

        // 1. Alternating mowed stadium turf stripes (lush natural stadium green)
        const stripeCount = 12;
        const stripeH = size / stripeCount;
        for (let i = 0; i < stripeCount; i++) {
            ctx.fillStyle = i % 2 === 0 ? '#1e6b34' : '#17572a';
            ctx.fillRect(0, i * stripeH, size, stripeH + 1);
        }

        // 2. Natural organic grass-blade micro-texture noise
        const dots = isMobileInit ? 6000 : 18000;
        for (let i = 0; i < dots; i++) {
            const x = Math.random() * size;
            const y = Math.random() * size;
            const bright = Math.random() > 0.5;
            ctx.fillStyle = bright ? 'rgba(134, 239, 172, 0.08)' : 'rgba(5, 32, 16, 0.14)';
            ctx.fillRect(x, y, 2 * s, 5 * s);
        }

        // 3. Soft stadium floodlight spotlight vignette
        const light = ctx.createRadialGradient(512 * s, 512 * s, 60 * s, 512 * s, 512 * s, 640 * s);
        light.addColorStop(0, 'rgba(187, 247, 208, 0.16)');
        light.addColorStop(0.55, 'rgba(16, 85, 38, 0.04)');
        light.addColorStop(1, 'rgba(3, 14, 9, 0.72)');
        ctx.fillStyle = light;
        ctx.fillRect(0, 0, size, size);

        // 4. Crisp white stadium chalk lines
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)';
        ctx.lineWidth = Math.max(3, 5.5 * s);
        ctx.strokeRect(72 * s, 72 * s, 880 * s, 880 * s);

        // Halfway line
        ctx.beginPath();
        ctx.moveTo(72 * s, 512 * s);
        ctx.lineTo(952 * s, 512 * s);
        ctx.stroke();

        // Center circle
        ctx.beginPath();
        ctx.arc(512 * s, 512 * s, 128 * s, 0, Math.PI * 2);
        ctx.stroke();

        // Center spot
        ctx.fillStyle = '#ffffff';
        ctx.beginPath();
        ctx.arc(512 * s, 512 * s, 10 * s, 0, Math.PI * 2);
        ctx.fill();

        // Penalty boxes & arcs
        ctx.strokeRect(272 * s, 72 * s, 480 * s, 150 * s);
        ctx.strokeRect(272 * s, 802 * s, 480 * s, 150 * s);

        ctx.beginPath();
        ctx.arc(512 * s, 222 * s, 96 * s, 0, Math.PI);
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(512 * s, 802 * s, 96 * s, Math.PI, Math.PI * 2);
        ctx.stroke();

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = isMobileInit ? 2 : 4;
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
        return tex;
    }

    /**
     * Build GPU-instanced living 3D grass blades that sway smoothly in wind waves (single draw call!)
     */
    function createSwayingGrass(THREE, isMobileInit) {
        const bladeCount = isMobileInit ? 1500 : 3800;

        // Tapered grass blade geometry (3 height segments for smooth curved bend)
        const bladeGeo = new THREE.PlaneGeometry(0.085, 0.52, 1, 3);
        bladeGeo.translate(0, 0.26, 0);

        const posAttr = bladeGeo.attributes.position;
        for (let i = 0; i < posAttr.count; i++) {
            const y = posAttr.getY(i);
            const hNorm = y / 0.52;
            // Taper width cleanly to a pointed tip
            posAttr.setX(i, posAttr.getX(i) * (1.0 - hNorm * 0.88));
            // Slight natural forward arc
            posAttr.setZ(i, Math.pow(hNorm, 2) * 0.08);
        }
        bladeGeo.computeVertexNormals();

        const offsets = new Float32Array(bladeCount * 3);
        const scales = new Float32Array(bladeCount);
        const angles = new Float32Array(bladeCount);
        const phases = new Float32Array(bladeCount);

        for (let i = 0; i < bladeCount; i++) {
            // Concentrate blades nicely across the visible stadium field
            const rx = (Math.random() - 0.5) * 21;
            const rz = (Math.random() - 0.5) * 19 - 2;
            offsets[i * 3] = rx;
            offsets[i * 3 + 1] = 0;
            offsets[i * 3 + 2] = rz;

            scales[i] = 0.65 + Math.random() * 0.85;
            angles[i] = Math.random() * Math.PI * 2;
            phases[i] = Math.random() * Math.PI * 2;
        }

        const instGeo = new THREE.InstancedBufferGeometry();
        instGeo.index = bladeGeo.index;
        instGeo.attributes.position = bladeGeo.attributes.position;
        instGeo.attributes.uv = bladeGeo.attributes.uv;
        instGeo.setAttribute('aOffset', new THREE.InstancedBufferAttribute(offsets, 3));
        instGeo.setAttribute('aScale', new THREE.InstancedBufferAttribute(scales, 1));
        instGeo.setAttribute('aAngle', new THREE.InstancedBufferAttribute(angles, 1));
        instGeo.setAttribute('aPhase', new THREE.InstancedBufferAttribute(phases, 1));
        instGeo.instanceCount = bladeCount;

        const uniforms = {
            uTime: { value: 0 },
            uBaseColor: { value: new THREE.Color('#0c3b1d') },
            uMidColor: { value: new THREE.Color('#228b3c') },
            uTipColor: { value: new THREE.Color('#6ee787') },
            uFogColor: { value: new THREE.Color('#05120d') },
            uFogDensity: { value: 0.032 }
        };

        const grassMat = new THREE.ShaderMaterial({
            uniforms: uniforms,
            side: THREE.DoubleSide,
            vertexShader: [
                'attribute vec3 aOffset;',
                'attribute float aScale;',
                'attribute float aAngle;',
                'attribute float aPhase;',
                'uniform float uTime;',
                'varying float vHeight;',
                'varying float vFogDepth;',
                'varying float vShade;',
                'void main() {',
                '    vHeight = uv.y;',
                '    vec3 p = position;',
                '    p.y *= aScale;',
                '    float c = cos(aAngle);',
                '    float s = sin(aAngle);',
                '    vec3 rotP = vec3(p.x * c - p.z * s, p.y, p.x * s + p.z * c);',
                '    // Rolling wind gust waves across the field',
                '    float wave1 = sin(uTime * 1.9 + aOffset.x * 0.45 + aOffset.z * 0.35 + aPhase);',
                '    float wave2 = cos(uTime * 1.2 + aOffset.z * 0.6 - aOffset.x * 0.25);',
                '    float bend = (wave1 * 0.22 + wave2 * 0.11) * (vHeight * vHeight);',
                '    rotP.x += bend;',
                '    rotP.z += bend * 0.55;',
                '    vec3 worldPos = rotP + aOffset;',
                '    vec4 mvPos = modelViewMatrix * vec4(worldPos, 1.0);',
                '    vFogDepth = -mvPos.z;',
                '    vShade = 0.85 + 0.15 * sin(aOffset.z * 1.5);',
                '    gl_Position = projectionMatrix * mvPos;',
                '}'
            ].join('\n'),
            fragmentShader: [
                'uniform vec3 uBaseColor;',
                'uniform vec3 uMidColor;',
                'uniform vec3 uTipColor;',
                'uniform vec3 uFogColor;',
                'uniform float uFogDensity;',
                'varying float vHeight;',
                'varying float vFogDepth;',
                'varying float vShade;',
                'void main() {',
                '    vec3 col = mix(uBaseColor, uMidColor, smoothstep(0.0, 0.55, vHeight));',
                '    col = mix(col, uTipColor, smoothstep(0.55, 1.0, vHeight));',
                '    col *= vShade;',
                '    float fogFactor = 1.0 - exp(-uFogDensity * uFogDensity * vFogDepth * vFogDepth);',
                '    col = mix(col, uFogColor, clamp(fogFactor, 0.0, 1.0));',
                '    gl_FragColor = vec4(col, 1.0);',
                '}'
            ].join('\n')
        });

        const mesh = new THREE.Mesh(instGeo, grassMat);
        mesh.frustumCulled = false;
        return { mesh: mesh, uniforms: uniforms };
    }

    function createStadiumGlowTexture() {
        const c = document.createElement('canvas');
        c.width = 256;
        c.height = 256;
        const ctx = c.getContext('2d');
        const g = ctx.createRadialGradient(128, 128, 12, 128, 128, 128);
        g.addColorStop(0, 'rgba(255, 255, 255, 0.32)');
        g.addColorStop(0.4, 'rgba(56, 189, 248, 0.18)');
        g.addColorStop(0.75, 'rgba(34, 197, 94, 0.08)');
        g.addColorStop(1, 'rgba(4, 12, 9, 0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 256, 256);
        const tex = new window.THREE.CanvasTexture(c);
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
            renderer.toneMappingExposure = 1.18;
        }

        const scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x05120d, 0.028);

        const camera = new THREE.PerspectiveCamera(42, window.innerWidth / window.innerHeight, 0.1, 120);
        camera.position.set(0, 1.4, isMobile ? 9.6 : 8.6);

        // Realistic Night Stadium Floodlights (crisp neutral white + subtle green bounce from grass)
        scene.add(new THREE.HemisphereLight(0xe0f2fe, 0x14532d, 1.45));
        scene.add(new THREE.AmbientLight(0xffffff, 0.45));

        const stadiumKey = new THREE.DirectionalLight(0xffffff, 2.1);
        stadiumKey.position.set(6, 11, 8);
        scene.add(stadiumKey);

        const stadiumFill = new THREE.DirectionalLight(0xdbeafe, 1.05);
        stadiumFill.position.set(-7, 6, 5);
        scene.add(stadiumFill);

        const rimFloodlight = new THREE.PointLight(0xffffff, 2.8, 30);
        rimFloodlight.position.set(-4, 5, -5);
        scene.add(rimFloodlight);

        // 1. Official Trionda 2026 3D Match Ball
        const ballGroup = new THREE.Group();
        const ballTextures = createTriondaBallTextures(isMobile);
        const ballGeo = new THREE.SphereGeometry(1.78, isMobile ? 36 : 56, isMobile ? 28 : 42);
        const ballMat = new THREE.MeshStandardMaterial({
            map: ballTextures.map,
            bumpMap: ballTextures.bumpMap,
            bumpScale: 0.025,
            roughness: 0.26,
            metalness: 0.08
        });
        const ballMesh = new THREE.Mesh(ballGeo, ballMat);
        ballGroup.add(ballMesh);

        // Soft stadium backlight halo behind ball
        const auraMat = new THREE.SpriteMaterial({
            map: createStadiumGlowTexture(),
            transparent: true,
            blending: THREE.AdditiveBlending,
            depthWrite: false,
            opacity: 0.72
        });
        const auraSprite = new THREE.Sprite(auraMat);
        auraSprite.scale.set(5.8, 5.8, 1);
        ballGroup.add(auraSprite);

        scene.add(ballGroup);

        // 2. Real Lush Green Stadium Turf Pitch + Swaying 3D Grass Blades
        const pitchGroup = new THREE.Group();
        const pitchGeo = new THREE.PlaneGeometry(26, 26);
        const pitchMat = new THREE.MeshStandardMaterial({
            map: createRealGrassPitchTexture(isMobile),
            roughness: 0.92,
            metalness: 0.02
        });
        const pitch = new THREE.Mesh(pitchGeo, pitchMat);
        pitch.rotation.x = -Math.PI / 2;
        pitch.position.set(0, 0, -2);
        pitchGroup.add(pitch);

        const swayingGrass = createSwayingGrass(THREE, isMobile);
        pitchGroup.add(swayingGrass.mesh);

        pitchGroup.position.set(0, -3.0, 0);
        scene.add(pitchGroup);

        // 3. Subtle Stadium Floodlight Dust / Night Air Motes
        const particleCount = isMobile ? 110 : 280;
        const positions = new Float32Array(particleCount * 3);
        const colors = new Float32Array(particleCount * 3);
        const cWhite = new THREE.Color(0xf8fafc);
        const cWarm = new THREE.Color(0xfef08a);
        const cMint = new THREE.Color(0x86efac);

        for (let i = 0; i < particleCount; i++) {
            const angle = Math.random() * Math.PI * 2;
            const radius = 6 + Math.random() * 14;
            positions[i * 3] = Math.cos(angle) * radius;
            positions[i * 3 + 1] = -1.8 + Math.random() * 10;
            positions[i * 3 + 2] = Math.sin(angle) * radius - 4;

            const pick = i % 3 === 0 ? cWhite : (i % 3 === 1 ? cWarm : cMint);
            colors[i * 3] = pick.r;
            colors[i * 3 + 1] = pick.g;
            colors[i * 3 + 2] = pick.b;
        }

        const pGeo = new THREE.BufferGeometry();
        pGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        pGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

        const pMat = new THREE.PointsMaterial({
            size: isMobile ? 0.1 : 0.12,
            vertexColors: true,
            transparent: true,
            opacity: 0.65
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
            pitchGroup.position.y = isMobile ? -2.65 : -3.0;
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
        ballGroup.position.set(isMobile ? 0.25 : 2.9, isMobile ? 0.95 : 0.75, 0);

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

            // Animate living grass swaying in wind waves
            if (!reduceMotion) {
                swayingGrass.uniforms.uTime.value = t;
            }

            // Choreographed scroll path tuned for both desktop wide & mobile portrait
            const spread = isCompact ? 0.55 : (isMobile ? 0.75 : 3.0);
            const baseY = isMobile ? 1.0 : 0.85;
            const ySwing = isMobile ? 1.0 : 1.35;
            const bx = Math.cos(smoothScroll * Math.PI * 2.1) * spread;
            const by = baseY - Math.sin(smoothScroll * Math.PI) * ySwing + Math.sin(t * 1.45) * 0.1;
            const bz = -smoothScroll * (isMobile ? 1.3 : 2.0) + Math.sin(smoothScroll * Math.PI * 2) * (isMobile ? 0.5 : 0.85);

            ballGroup.position.x += (bx - ballGroup.position.x) * 0.08;
            ballGroup.position.y += (by - ballGroup.position.y) * 0.08;
            ballGroup.position.z += (bz - ballGroup.position.z) * 0.08;

            if (!reduceMotion) {
                ballMesh.rotation.y = t * 0.34 + smoothScroll * Math.PI * 3.4;
                ballMesh.rotation.x = t * 0.16 + smoothScroll * Math.PI * 1.3;
                stadiumLights.rotation.y = t * 0.02 + smoothScroll * 0.4;
            }

            // Camera glides smoothly over swaying grass stadium pitch
            const camX = isMobile ? Math.sin(t * 0.35) * 0.18 : mouseX * 0.45;
            const camY = (isMobile ? 1.65 : 1.45) + smoothScroll * (isMobile ? 1.5 : 2.0) - (isMobile ? 0 : mouseY * 0.25);
            const camZ = (isMobile ? 9.5 : 8.3) - Math.sin(smoothScroll * Math.PI) * (isMobile ? 0.95 : 1.5);

            camera.position.x += (camX - camera.position.x) * 0.06;
            camera.position.y += (camY - camera.position.y) * 0.06;
            camera.position.z += (camZ - camera.position.z) * 0.06;
            camera.lookAt(0, (isMobile ? -0.25 : -0.45) - smoothScroll * 0.5, -1.6);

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

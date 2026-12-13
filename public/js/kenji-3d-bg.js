(function (window, document) {
    'use strict';

    /**
     * Exact Adidas Tango Hexagon Panel Texture (matches user reference image!)
     * Regular hexagon UV: vertices at angles 30, 90, 150, 210, 270, 330 deg
     * - Midpoints at 60, 180, 300 deg touch PENTAGONS -> concave curved arches with triple black lines
     * - Midpoints at 0, 120, 240 deg touch HEXAGONS -> pointed triad tips
     */
    function createTangoHexTexture() {
        const size = 512;
        const cx = size / 2;
        const cy = size / 2;
        const R = size * 0.46; // Circumradius of hexagon in UV space

        const c = document.createElement('canvas');
        c.width = size;
        c.height = size;
        const ctx = c.getContext('2d');

        // Pure crisp glossy white leather base
        ctx.fillStyle = '#f5f6f8';
        ctx.fillRect(0, 0, size, size);

        // Subtle stitched panel border shadow along hexagon perimeter
        ctx.beginPath();
        for (let i = 0; i < 6; i++) {
            const a = ((i * 60) - 30) * Math.PI / 180;
            const px = cx + Math.cos(a) * R;
            const py = cy + Math.sin(a) * R;
            if (i === 0) ctx.moveTo(px, py);
            else ctx.lineTo(px, py);
        }
        ctx.closePath();
        ctx.lineWidth = 10;
        ctx.strokeStyle = 'rgba(15, 23, 42, 0.22)';
        ctx.stroke();

        // Helper: 3 pentagon-facing centers outside the hexagon at 60, 180, 300 deg
        const archAngles = [60, 180, 300];
        const archDist = R * 1.48;
        const archRadius = R * 1.01;

        function buildTriadPath(insetRadius) {
            // Draw filled hexagon clipped by 3 circular cutouts (creates exact concave Tango triad!)
            const tmp = document.createElement('canvas');
            tmp.width = size;
            tmp.height = size;
            const tctx = tmp.getContext('2d');

            // Fill inner hexagon (slightly inset from seam)
            tctx.beginPath();
            for (let i = 0; i < 6; i++) {
                const a = ((i * 60) - 30) * Math.PI / 180;
                const px = cx + Math.cos(a) * (R * 0.94);
                const py = cy + Math.sin(a) * (R * 0.94);
                if (i === 0) tctx.moveTo(px, py);
                else tctx.lineTo(px, py);
            }
            tctx.closePath();
            tctx.fillStyle = '#0f1115';
            tctx.fill();

            // Carve out the 3 circular arcs facing the pentagons
            tctx.globalCompositeOperation = 'destination-out';
            archAngles.forEach(function (deg) {
                const rad = deg * Math.PI / 180;
                const ax = cx + Math.cos(rad) * archDist;
                const ay = cy + Math.sin(rad) * archDist;
                tctx.beginPath();
                tctx.arc(ax, ay, insetRadius, 0, Math.PI * 2);
                tctx.fill();
            });
            tctx.globalCompositeOperation = 'source-over';
            return tmp;
        }

        // 1. Outer black Tango triad silhouette
        const outerTriad = buildTriadPath(archRadius);
        ctx.drawImage(outerTriad, 0, 0);

        // 2. White parallel accent stripes curving along each concave arch (exact signature Tango detail)
        ctx.save();
        ctx.beginPath();
        for (let i = 0; i < 6; i++) {
            const a = ((i * 60) - 30) * Math.PI / 180;
            const px = cx + Math.cos(a) * (R * 0.95);
            const py = cy + Math.sin(a) * (R * 0.95);
            if (i === 0) ctx.moveTo(px, py);
            else ctx.lineTo(px, py);
        }
        ctx.closePath();
        ctx.clip();

        archAngles.forEach(function (deg) {
            const rad = deg * Math.PI / 180;
            const ax = cx + Math.cos(rad) * archDist;
            const ay = cy + Math.sin(rad) * archDist;

            // Crisp white curved line 1
            ctx.beginPath();
            ctx.arc(ax, ay, archRadius + 13, 0, Math.PI * 2);
            ctx.lineWidth = 4.2;
            ctx.strokeStyle = '#f3f4f6';
            ctx.stroke();

            // Crisp white curved line 2
            ctx.beginPath();
            ctx.arc(ax, ay, archRadius + 24, 0, Math.PI * 2);
            ctx.lineWidth = 3.2;
            ctx.strokeStyle = '#e5e7eb';
            ctx.stroke();
        });

        // 3. Inner metallic charcoal-silver grunge & cosmic speckles (matching reference image)
        const innerTriad = buildTriadPath(archRadius + 29);
        const ic = innerTriad.getContext('2d');
        ic.globalCompositeOperation = 'source-atop';

        const innerGrad = ic.createLinearGradient(cx - 120, cy - 120, cx + 120, cy + 120);
        innerGrad.addColorStop(0, '#3a3f47');
        innerGrad.addColorStop(0.5, '#1c2026');
        innerGrad.addColorStop(1, '#4b525c');
        ic.fillStyle = innerGrad;
        ic.fillRect(0, 0, size, size);

        // White/silver splatter & star-like dots inside the triad (seeded deterministic pattern)
        const speckles = [
            [-28, -14, 16, 4], [12, -8, 22, 5], [-8, 16, 18, 4], [24, 20, 12, 3],
            [-42, 6, 10, 3], [38, -22, 9, 3], [0, -38, 11, 3], [-18, 36, 9, 3],
            [4, 2, 26, 5], [-22, -28, 7, 2], [28, 4, 14, 3]
        ];
        ic.fillStyle = 'rgba(248, 250, 252, 0.85)';
        speckles.forEach(function (sp) {
            ic.beginPath();
            ic.ellipse(cx + sp[0], cy + sp[1], sp[2], sp[3], 0.25, 0, Math.PI * 2);
            ic.fill();
        });

        // Small glowing white circles/dots inside triad
        const dots = [
            [-55, -24, 5], [52, 26, 4.5], [-10, -56, 4], [48, -32, 3.5],
            [-46, 38, 4], [18, 52, 3.5], [-26, 20, 3], [32, -10, 3.5]
        ];
        dots.forEach(function (d) {
            ic.beginPath();
            ic.arc(cx + d[0], cy + d[1], d[2], 0, Math.PI * 2);
            ic.fillStyle = '#ffffff';
            ic.fill();
        });

        ic.globalCompositeOperation = 'source-over';
        ctx.drawImage(innerTriad, 0, 0);
        ctx.restore();

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = 4;
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
        return tex;
    }

    /**
     * Pure white pentagon leather panel with subtle stitched seam border
     */
    function createPentagonTexture() {
        const size = 256;
        const cx = size / 2;
        const cy = size / 2;
        const R = size * 0.45;
        const c = document.createElement('canvas');
        c.width = size;
        c.height = size;
        const ctx = c.getContext('2d');

        ctx.fillStyle = '#f6f7f9';
        ctx.fillRect(0, 0, size, size);

        const grad = ctx.createRadialGradient(cx, cy, 10, cx, cy, R);
        grad.addColorStop(0, '#ffffff');
        grad.addColorStop(0.82, '#f1f3f6');
        grad.addColorStop(1, '#d8dde6');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, size, size);

        ctx.beginPath();
        for (let i = 0; i < 5; i++) {
            const a = ((i * 72) - 90) * Math.PI / 180;
            const px = cx + Math.cos(a) * R;
            const py = cy + Math.sin(a) * R;
            if (i === 0) ctx.moveTo(px, py);
            else ctx.lineTo(px, py);
        }
        ctx.closePath();
        ctx.lineWidth = 7;
        ctx.strokeStyle = 'rgba(15, 23, 42, 0.24)';
        ctx.stroke();

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = 4;
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
        return tex;
    }

    /**
     * Build a mathematically exact 32-panel Truncated Icosahedron 3D Soccer/Futsal Ball
     * (12 white pentagons + 20 Tango-patterned hexagons, subdivided onto a smooth sphere with real panel seam indentation!)
     */
    function createExactTangoBall(THREE, radius) {
        const phi = (1 + Math.sqrt(5)) / 2;
        const rawVerts = [
            [-1, phi, 0], [1, phi, 0], [-1, -phi, 0], [1, -phi, 0],
            [0, -1, phi], [0, 1, phi], [0, -1, -phi], [0, 1, -phi],
            [phi, 0, -1], [phi, 0, 1], [-phi, 0, -1], [-phi, 0, 1]
        ].map(function (v) {
            return new THREE.Vector3(v[0], v[1], v[2]).normalize();
        });

        const icoFaces = [
            [0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11],
            [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
            [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9],
            [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1]
        ];

        function truncPoint(i, j) {
            return rawVerts[i].clone().lerp(rawVerts[j], 1 / 3).normalize();
        }

        // Helper to push a spherically-subdivided polygon panel with subtle seam dip at outer edges
        function buildPanelGeometry(corners, uvRadius, uvAngleOffset, seamDip) {
            const n = corners.length;
            const center = new THREE.Vector3();
            corners.forEach(function (v) { center.add(v); });
            center.normalize();

            const positions = [];
            const normals = [];
            const uvs = [];
            const rings = 3; // radial rings for smooth spherical curvature & beveled seam

            function pushVert(vNorm, u, v, dipFactor) {
                const r = radius * (1 - seamDip * dipFactor);
                positions.push(vNorm.x * r, vNorm.y * r, vNorm.z * r);
                normals.push(vNorm.x, vNorm.y, vNorm.z);
                uvs.push(u, v);
            }

            // Build N pie-slices, each subdivided radially into rings
            for (let i = 0; i < n; i++) {
                const c1 = corners[i];
                const c2 = corners[(i + 1) % n];

                const a1 = ((i * (360 / n)) + uvAngleOffset) * Math.PI / 180;
                const a2 = (((i + 1) * (360 / n)) + uvAngleOffset) * Math.PI / 180;
                const u1 = 0.5 + Math.cos(a1) * uvRadius;
                const v1 = 0.5 + Math.sin(a1) * uvRadius;
                const u2 = 0.5 + Math.cos(a2) * uvRadius;
                const v2 = 0.5 + Math.sin(a2) * uvRadius;

                for (let rIdx = 0; rIdx < rings; rIdx++) {
                    const t0 = rIdx / rings;
                    const t1 = (rIdx + 1) / rings;
                    const dip0 = rIdx === rings - 1 ? 0.15 : 0;
                    const dip1 = rIdx === rings - 1 ? 1.0 : 0.15;

                    const p00 = center.clone().lerp(c1, t0).normalize();
                    const p01 = center.clone().lerp(c2, t0).normalize();
                    const p10 = center.clone().lerp(c1, t1).normalize();
                    const p11 = center.clone().lerp(c2, t1).normalize();

                    const uv00x = 0.5 + (u1 - 0.5) * t0;
                    const uv00y = 0.5 + (v1 - 0.5) * t0;
                    const uv01x = 0.5 + (u2 - 0.5) * t0;
                    const uv01y = 0.5 + (v2 - 0.5) * t0;
                    const uv10x = 0.5 + (u1 - 0.5) * t1;
                    const uv10y = 0.5 + (v1 - 0.5) * t1;
                    const uv11x = 0.5 + (u2 - 0.5) * t1;
                    const uv11y = 0.5 + (v2 - 0.5) * t1;

                    if (rIdx === 0) {
                        pushVert(p00, 0.5, 0.5, 0);
                        pushVert(p10, uv10x, uv10y, dip1);
                        pushVert(p11, uv11x, uv11y, dip1);
                    } else {
                        pushVert(p00, uv00x, uv00y, dip0);
                        pushVert(p10, uv10x, uv10y, dip1);
                        pushVert(p11, uv11x, uv11y, dip1);

                        pushVert(p00, uv00x, uv00y, dip0);
                        pushVert(p11, uv11x, uv11y, dip1);
                        pushVert(p01, uv01x, uv01y, dip0);
                    }
                }
            }

            const geo = new THREE.BufferGeometry();
            geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
            geo.setAttribute('normal', new THREE.Float32BufferAttribute(normals, 3));
            geo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
            return geo;
        }

        const ball = new THREE.Group();

        const hexMat = new THREE.MeshStandardMaterial({
            map: createTangoHexTexture(),
            roughness: 0.28,
            metalness: 0.06
        });

        const pentMat = new THREE.MeshStandardMaterial({
            map: createPentagonTexture(),
            roughness: 0.30,
            metalness: 0.05
        });

        // 1. Add 20 Hexagons (one per icosahedron face)
        icoFaces.forEach(function (f) {
            const A = f[0], B = f[1], C = f[2];
            const corners = [
                truncPoint(A, B),
                truncPoint(B, A),
                truncPoint(B, C),
                truncPoint(C, B),
                truncPoint(C, A),
                truncPoint(A, C)
            ];
            // Ensure outward CCW winding
            const n = new THREE.Vector3().subVectors(corners[1], corners[0])
                .cross(new THREE.Vector3().subVectors(corners[2], corners[0]));
            if (n.dot(corners[0]) < 0) corners.reverse();

            // Angle offset -30 aligns edges (0-1, 2-3, 4-5) with 0,120,240 deg (Tango tips)
            // and edges (1-2, 3-4, 5-0) with 60,180,300 deg (concave arches facing pentagons!)
            const geo = buildPanelGeometry(corners, 0.46, -30, 0.018);
            ball.add(new THREE.Mesh(geo, hexMat));
        });

        // 2. Add 12 White Pentagons (one per icosahedron vertex)
        for (let vIdx = 0; vIdx < 12; vIdx++) {
            const neighbors = [];
            icoFaces.forEach(function (f) {
                const pos = f.indexOf(vIdx);
                if (pos !== -1) {
                    const nextV = f[(pos + 1) % 3];
                    if (neighbors.indexOf(nextV) === -1) neighbors.push(nextV);
                }
            });

            // Sort 5 neighbors cyclically around vIdx normal
            const axis = rawVerts[vIdx].clone().normalize();
            const ref = truncPoint(vIdx, neighbors[0]).clone().sub(axis.clone().multiplyScalar(truncPoint(vIdx, neighbors[0]).dot(axis))).normalize();
            const bitan = new THREE.Vector3().crossVectors(axis, ref).normalize();

            neighbors.sort(function (a, b) {
                const pa = truncPoint(vIdx, a);
                const pb = truncPoint(vIdx, b);
                const angA = Math.atan2(pa.dot(bitan), pa.dot(ref));
                const angB = Math.atan2(pb.dot(bitan), pb.dot(ref));
                return angA - angB;
            });

            const corners = neighbors.map(function (nb) { return truncPoint(vIdx, nb); });
            const geo = buildPanelGeometry(corners, 0.45, -90, 0.018);
            ball.add(new THREE.Mesh(geo, pentMat));
        }

        // Inner dark seam core sphere so zero light leaks through indented panel gaps
        const core = new THREE.Mesh(
            new THREE.SphereGeometry(radius * 0.985, 24, 18),
            new THREE.MeshBasicMaterial({ color: 0x1e293b })
        );
        ball.add(core);

        return ball;
    }

    /**
     * Exact Pro Indoor Futsal Court Texture (Sky-Blue court + Orange-Red border + Crisp White Futsal Lines!)
     */
    function createIndoorFutsalCourtTexture(isMobileInit) {
        const w = isMobileInit ? 1024 : 2048;
        const h = isMobileInit ? 512 : 1024;
        const s = w / 2048;
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        const ctx = c.getContext('2d');

        // 1. Vivid Orange-Red Indoor Run-off Apron (exact LNFS stadium reference!)
        ctx.fillStyle = '#d94c26';
        ctx.fillRect(0, 0, w, h);

        // 2. Glossy Sky-Blue Indoor Futsal Court Surface
        const marginX = 140 * s;
        const marginY = 92 * s;
        const cw = w - marginX * 2;
        const ch = h - marginY * 2;

        const courtGrad = ctx.createRadialGradient(w * 0.5, h * 0.5, 60 * s, w * 0.5, h * 0.5, w * 0.52);
        courtGrad.addColorStop(0, '#5bc0eb');
        courtGrad.addColorStop(0.55, '#349fd4');
        courtGrad.addColorStop(1, '#2382b8');
        ctx.fillStyle = courtGrad;
        ctx.fillRect(marginX, marginY, cw, ch);

        // Subtle overhead floodlight specular sheen across court
        const sheen = ctx.createLinearGradient(marginX, marginY, w - marginX, h - marginY);
        sheen.addColorStop(0, 'rgba(255,255,255,0.10)');
        sheen.addColorStop(0.45, 'rgba(255,255,255,0.0)');
        sheen.addColorStop(0.65, 'rgba(255,255,255,0.14)');
        sheen.addColorStop(1, 'rgba(255,255,255,0.02)');
        ctx.fillStyle = sheen;
        ctx.fillRect(marginX, marginY, cw, ch);

        // 3. Crisp White Official Futsal Court Lines
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.96)';
        ctx.lineWidth = Math.max(4, 8 * s);

        // Outer boundary
        ctx.strokeRect(marginX, marginY, cw, ch);

        // Halfway line
        ctx.beginPath();
        ctx.moveTo(w / 2, marginY);
        ctx.lineTo(w / 2, marginY + ch);
        ctx.stroke();

        // Center circle & spot
        ctx.beginPath();
        ctx.arc(w / 2, h / 2, 130 * s, 0, Math.PI * 2);
        ctx.stroke();

        ctx.fillStyle = '#ffffff';
        ctx.beginPath();
        ctx.arc(w / 2, h / 2, 12 * s, 0, Math.PI * 2);
        ctx.fill();

        // Left & Right 6m Futsal Penalty D-Arcs
        const penR = 230 * s;
        ctx.beginPath();
        ctx.arc(marginX, h / 2, penR, -Math.PI / 2, Math.PI / 2);
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(marginX + cw, h / 2, penR, Math.PI / 2, Math.PI * 1.5);
        ctx.stroke();

        // Penalty spots (6m & 10m)
        [marginX + penR, marginX + cw - penR, marginX + 340 * s, marginX + cw - 340 * s].forEach(function (px) {
            ctx.beginPath();
            ctx.arc(px, h / 2, 9 * s, 0, Math.PI * 2);
            ctx.fill();
        });

        const tex = new window.THREE.CanvasTexture(c);
        tex.anisotropy = isMobileInit ? 2 : 4;
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
        return tex;
    }

    /**
     * Advertising Perimeter Board Texture (Kenji Arena Stadium Boards)
     */
    function createAdBoardTexture() {
        const c = document.createElement('canvas');
        c.width = 1024;
        c.height = 128;
        const ctx = c.getContext('2d');

        const panels = [
            { bg: '#0b2559', fg: '#f7e41c', text: 'KENJI ARENA' },
            { bg: '#ffffff', fg: '#0f295c', text: 'FUTSAL CENTER' },
            { bg: '#1466d6', fg: '#ffffff', text: 'BENGKALIS' },
            { bg: '#111827', fg: '#f7e41c', text: 'BOOKING ONLINE' }
        ];
        const pw = c.width / panels.length;
        panels.forEach(function (p, i) {
            ctx.fillStyle = p.bg;
            ctx.fillRect(i * pw, 0, pw, c.height);
            ctx.fillStyle = p.fg;
            ctx.font = '800 34px "Plus Jakarta Sans", Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(p.text, i * pw + pw / 2, c.height / 2);
            ctx.strokeStyle = 'rgba(255,255,255,0.2)';
            ctx.lineWidth = 3;
            ctx.strokeRect(i * pw, 0, pw, c.height);
        });

        const tex = new window.THREE.CanvasTexture(c);
        tex.wrapS = window.THREE.RepeatWrapping;
        tex.repeat.set(3, 1);
        if (window.THREE.SRGBColorSpace) tex.colorSpace = window.THREE.SRGBColorSpace;
        return tex;
    }

    /**
     * Build a complete 3D Indoor Futsal Stadium (matching user's LNFS arena photo!)
     * - Sky-blue glossy court + orange-red border
     * - 2 Futsal Goals
     * - Perimeter ad boards
     * - Multi-tiered spectator stands with royal-blue stadium seats
     * - White overhead steel roof trusses + glowing LED arena floodlights
     */
    function createIndoorFutsalStadium(THREE, isMobileInit) {
        const stadium = new THREE.Group();

        // 1. Court floor (26 x 14)
        const courtW = 26;
        const courtD = 15;
        const courtGeo = new THREE.PlaneGeometry(courtW, courtD);
        const courtMat = new THREE.MeshStandardMaterial({
            map: createIndoorFutsalCourtTexture(isMobileInit),
            roughness: 0.32,
            metalness: 0.08
        });
        const court = new THREE.Mesh(courtGeo, courtMat);
        court.rotation.x = -Math.PI / 2;
        stadium.add(court);

        // 2. Two 3D Futsal Goals (at left & right ends)
        function createGoal(xPos, facingDir) {
            const g = new THREE.Group();
            const postMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.3 });
            const netMat = new THREE.MeshBasicMaterial({
                color: 0xe2e8f0,
                wireframe: true,
                transparent: true,
                opacity: 0.35
            });
            const gw = 3.0;
            const gh = 1.65;
            const gd = 0.9;

            const leftPost = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, gh, 8), postMat);
            leftPost.position.set(0, gh / 2, -gw / 2);
            g.add(leftPost);

            const rightPost = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, gh, 8), postMat);
            rightPost.position.set(0, gh / 2, gw / 2);
            g.add(rightPost);

            const crossbar = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, gw + 0.12, 8), postMat);
            crossbar.rotation.x = Math.PI / 2;
            crossbar.position.set(0, gh, 0);
            g.add(crossbar);

            const netBox = new THREE.Mesh(new THREE.BoxGeometry(gd, gh, gw, 2, 4, 6), netMat);
            netBox.position.set(-facingDir * (gd / 2), gh / 2, 0);
            g.add(netBox);

            g.position.set(xPos, 0, 0);
            return g;
        }
        stadium.add(createGoal(-10.8, 1));
        stadium.add(createGoal(10.8, -1));

        // 3. Perimeter Advertising Boards around the court
        const adTex = createAdBoardTexture();
        const adMat = new THREE.MeshStandardMaterial({ map: adTex, roughness: 0.5 });

        const backBoard = new THREE.Mesh(new THREE.BoxGeometry(courtW + 0.6, 0.95, 0.18), adMat);
        backBoard.position.set(0, 0.48, -courtD / 2 - 0.15);
        stadium.add(backBoard);

        const leftBoard = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.95, courtD + 0.6), adMat);
        leftBoard.position.set(-courtW / 2 - 0.15, 0.48, 0);
        stadium.add(leftBoard);

        const rightBoard = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.95, courtD + 0.6), adMat);
        rightBoard.position.set(courtW / 2 + 0.15, 0.48, 0);
        stadium.add(rightBoard);

        // 4. Multi-Tiered 3D Bleachers + Royal-Blue Stadium Seats (Back, Left, & Right Stands)
        const concreteMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.85 });
        const seatMat = new THREE.MeshStandardMaterial({ color: 0x1557c0, roughness: 0.42, metalness: 0.08 });
        const railMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.35, metalness: 0.4 });

        const tiers = isMobileInit ? 5 : 7;
        for (let t = 0; t < tiers; t++) {
            const y = 0.7 + t * 0.68;
            const zBack = -courtD / 2 - 0.9 - t * 0.95;

            // Back stand concrete step
            const step = new THREE.Mesh(new THREE.BoxGeometry(courtW + 4.5, 0.68, 0.95), concreteMat);
            step.position.set(0, y, zBack);
            stadium.add(step);

            // Royal-blue seat row strip along back stand
            const seatRow = new THREE.Mesh(new THREE.BoxGeometry(courtW + 3.6, 0.38, 0.42), seatMat);
            seatRow.position.set(0, y + 0.46, zBack - 0.08);
            stadium.add(seatRow);

            // Left & Right side stands
            const xSide = courtW / 2 + 0.9 + t * 0.95;
            [-1, 1].forEach(function (dir) {
                const sideStep = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.68, courtD + 2.5 + t * 1.6), concreteMat);
                sideStep.position.set(dir * xSide, y, -t * 0.45);
                stadium.add(sideStep);

                const sideSeat = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.38, courtD + 1.8 + t * 1.4), seatMat);
                sideSeat.position.set(dir * (xSide + 0.08), y + 0.46, -t * 0.45);
                stadium.add(sideSeat);
            });
        }

        // Back stadium wall behind upper stands
        const backWall = new THREE.Mesh(
            new THREE.PlaneGeometry(courtW + 16, 12),
            new THREE.MeshStandardMaterial({ color: 0x0f1c33, roughness: 0.9 })
        );
        backWall.position.set(0, 6.2, -courtD / 2 - 1.2 - tiers * 0.95);
        stadium.add(backWall);

        // Digital Scoreboard mounted on upper back wall
        const sb = new THREE.Mesh(
            new THREE.BoxGeometry(3.4, 1.5, 0.25),
            new THREE.MeshStandardMaterial({ color: 0x090d16, emissive: 0x1d4ed8, emissiveIntensity: 0.45 })
        );
        sb.position.set(-4.5, 6.8, -courtD / 2 - 0.8 - tiers * 0.92);
        stadium.add(sb);

        // 5. White Overhead Steel Roof Trusses + Glowing LED Stadium Floodlights
        const trussMat = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.45, metalness: 0.35 });
        const lampMat = new THREE.MeshBasicMaterial({ color: 0xffffff });

        const trussCount = isMobileInit ? 5 : 7;
        for (let i = 0; i < trussCount; i++) {
            const zPos = -courtD / 2 - 2 + (i / (trussCount - 1)) * (courtD + 4);
            const beam = new THREE.Mesh(new THREE.BoxGeometry(courtW + 14, 0.22, 0.22), trussMat);
            beam.position.set(0, 10.6, zPos);
            stadium.add(beam);

            // Cross diagonal chord bar
            const subBeam = new THREE.Mesh(new THREE.BoxGeometry(courtW + 14, 0.14, 0.14), railMat);
            subBeam.position.set(0, 11.4, zPos);
            stadium.add(subBeam);

            // Bright glowing LED floodlight fixtures along each roof truss
            const lightsPerTruss = isMobileInit ? 4 : 6;
            for (let l = 0; l < lightsPerTruss; l++) {
                const lx = -11 + (l / (lightsPerTruss - 1)) * 22;
                const lamp = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.12, 0.35), lampMat);
                lamp.position.set(lx, 10.42, zPos);
                stadium.add(lamp);
            }
        }

        return stadium;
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
            renderer.toneMappingExposure = 1.15;
        }

        const scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0x071324, 0.019);

        const camera = new THREE.PerspectiveCamera(44, window.innerWidth / window.innerHeight, 0.1, 140);
        camera.position.set(0, 2.2, isMobile ? 10.2 : 8.8);

        // Bright Indoor Futsal Arena Lighting (crisp overhead stadium floodlights + sky-blue court bounce)
        scene.add(new THREE.HemisphereLight(0xf8fafc, 0x1d6fa5, 1.35));
        scene.add(new THREE.AmbientLight(0xffffff, 0.45));

        const keyLight = new THREE.DirectionalLight(0xffffff, 1.95);
        keyLight.position.set(5, 11, 8);
        scene.add(keyLight);

        const fillLight = new THREE.DirectionalLight(0xdbeafe, 0.95);
        fillLight.position.set(-7, 6, 5);
        scene.add(fillLight);

        const arenaPoint = new THREE.PointLight(0x93c5fd, 2.2, 34);
        arenaPoint.position.set(0, 7, 2);
        scene.add(arenaPoint);

        // 1. Exact 32-Panel 3D Tango Ball (matching user photo!)
        const ballGroup = createExactTangoBall(THREE, 1.72);
        scene.add(ballGroup);

        // 2. Complete 3D Indoor Futsal Stadium
        const stadium = createIndoorFutsalStadium(THREE, isMobile);
        stadium.position.set(0, -3.2, -2.5);
        scene.add(stadium);

        function applyResponsiveLayout() {
            const w = window.innerWidth;
            const h = window.innerHeight;
            isMobile = w < 768;
            isCompact = w < 480;

            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.25 : 2));
            renderer.setSize(w, h, false);

            camera.fov = isCompact ? 58 : (isMobile ? 52 : 44);
            camera.aspect = w / Math.max(1, h);
            camera.updateProjectionMatrix();

            const ballScale = isCompact ? 0.66 : (isMobile ? 0.76 : 1);
            ballGroup.scale.setScalar(ballScale);
            stadium.position.y = isMobile ? -2.95 : -3.2;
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
        ballGroup.position.set(isMobile ? 0.2 : 2.8, isMobile ? 0.95 : 0.75, 0.2);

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

            // Choreographed scroll flight of the 3D Tango Ball inside the Indoor Futsal Stadium
            const spread = isCompact ? 0.55 : (isMobile ? 0.75 : 2.9);
            const baseY = isMobile ? 1.05 : 0.85;
            const ySwing = isMobile ? 0.95 : 1.25;
            const bx = Math.cos(smoothScroll * Math.PI * 2.0) * spread;
            const by = baseY - Math.sin(smoothScroll * Math.PI) * ySwing + Math.sin(t * 1.4) * 0.1;
            const bz = 0.2 - smoothScroll * (isMobile ? 1.2 : 1.9) + Math.sin(smoothScroll * Math.PI * 2) * (isMobile ? 0.45 : 0.8);

            ballGroup.position.x += (bx - ballGroup.position.x) * 0.08;
            ballGroup.position.y += (by - ballGroup.position.y) * 0.08;
            ballGroup.position.z += (bz - ballGroup.position.z) * 0.08;

            if (!reduceMotion) {
                ballGroup.rotation.y = t * 0.34 + smoothScroll * Math.PI * 3.2;
                ballGroup.rotation.x = t * 0.16 + smoothScroll * Math.PI * 1.3;
            }

            // Camera sweeps smoothly across the 3D indoor stadium court & bleachers as user scrolls
            const camX = (isMobile ? Math.sin(t * 0.3) * 0.25 : mouseX * 0.65) + Math.sin(smoothScroll * Math.PI) * (isMobile ? 0.8 : 2.2);
            const camY = (isMobile ? 2.1 : 1.85) + smoothScroll * (isMobile ? 1.7 : 2.2) - (isMobile ? 0 : mouseY * 0.25);
            const camZ = (isMobile ? 9.8 : 8.5) - Math.sin(smoothScroll * Math.PI) * (isMobile ? 1.1 : 1.6);

            camera.position.x += (camX - camera.position.x) * 0.06;
            camera.position.y += (camY - camera.position.y) * 0.06;
            camera.position.z += (camZ - camera.position.z) * 0.06;
            camera.lookAt(0, (isMobile ? -0.35 : -0.55) - smoothScroll * 0.45, -2.5);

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

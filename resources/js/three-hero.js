import * as THREE from 'three';

/* Three.js Tactile Woven Laundry Basket & Dropping Shirts Stage */
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('three-linen-stage');
    if (!container) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let renderer;

    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    } catch {
        container.classList.add('is-fallback');
        return;
    }

    const width = container.clientWidth || 320;
    const height = container.clientHeight || 190;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    if ('SRGBColorSpace' in THREE) {
        renderer.outputColorSpace = THREE.SRGBColorSpace;
    }
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 100);
    camera.position.set(0, 2.18, 5.45);
    camera.lookAt(0, 0.28, 0);

    // Warm daylight studio lighting
    const hemiLight = new THREE.HemisphereLight(0xFFFDF8, 0xC8BBAE, 1.3);
    scene.add(hemiLight);

    const sunLight = new THREE.DirectionalLight(0xFFF4E2, 1.35);
    sunLight.position.set(3.8, 6.8, 4.8);
    scene.add(sunLight);

    const fillLight = new THREE.DirectionalLight(0xEAE2D6, 0.58);
    fillLight.position.set(-4, 2.5, -2.5);
    scene.add(fillLight);

    // Procedural warm rattan/wicker weave texture
    const createWovenTexture = () => {
        const canvas = document.createElement('canvas');
        canvas.width = 128;
        canvas.height = 128;
        const ctx = canvas.getContext('2d');
        if (!ctx) return null;

        ctx.fillStyle = '#C7A984';
        ctx.fillRect(0, 0, 128, 128);

        for (let y = 0; y < 128; y += 16) {
            ctx.fillStyle = y % 32 === 0 ? '#D4B996' : '#B99872';
            ctx.fillRect(0, y, 128, 13);
            ctx.fillStyle = 'rgba(116, 86, 56, 0.26)';
            ctx.fillRect(0, y + 13, 128, 3);
        }

        for (let x = 0; x < 128; x += 24) {
            ctx.fillStyle = 'rgba(138, 102, 66, 0.30)';
            ctx.fillRect(x, 0, 6, 128);
            ctx.fillStyle = 'rgba(255, 246, 232, 0.22)';
            ctx.fillRect(x + 6, 0, 4, 128);
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.RepeatWrapping;
        tex.repeat.set(7, 3);
        if ('SRGBColorSpace' in THREE) {
            tex.colorSpace = THREE.SRGBColorSpace;
        }
        return tex;
    };

    // Ground soft contact shadow beneath basket
    const shadowDisc = new THREE.Mesh(
        new THREE.CircleGeometry(1.16, 36),
        new THREE.MeshBasicMaterial({
            color: 0x5C544D,
            transparent: true,
            opacity: 0.14,
            depthWrite: false,
        })
    );
    shadowDisc.rotation.x = -Math.PI / 2;
    shadowDisc.position.y = -0.60;
    scene.add(shadowDisc);

    // Woven Laundry Basket Group
    const basketGroup = new THREE.Group();
    scene.add(basketGroup);

    const wovenTex = createWovenTexture();
    const basketBodyMat = new THREE.MeshStandardMaterial({
        color: 0xDFCBB0,
        map: wovenTex,
        roughness: 0.84,
        metalness: 0.02,
        side: THREE.DoubleSide,
    });
    const rimMat = new THREE.MeshStandardMaterial({
        color: 0xAE7E54,
        roughness: 0.58,
        metalness: 0.04,
    });

    // Tapered open basket body
    const wallMesh = new THREE.Mesh(
        new THREE.CylinderGeometry(1.06, 0.78, 1.08, 36, 1, true),
        basketBodyMat
    );
    basketGroup.add(wallMesh);

    // Recessed floor inside basket
    const floorMesh = new THREE.Mesh(
        new THREE.CylinderGeometry(0.76, 0.76, 0.07, 32),
        rimMat
    );
    floorMesh.position.y = -0.51;
    basketGroup.add(floorMesh);

    // Soft cream base towel cushion inside bottom of basket
    const baseTowel = new THREE.Mesh(
        new THREE.CylinderGeometry(0.77, 0.72, 0.22, 24),
        new THREE.MeshStandardMaterial({ color: 0xEFE8DD, roughness: 0.92 })
    );
    baseTowel.position.y = -0.37;
    basketGroup.add(baseTowel);

    // Top thick rounded rim
    const topRim = new THREE.Mesh(
        new THREE.TorusGeometry(1.06, 0.074, 14, 40),
        rimMat
    );
    topRim.rotation.x = Math.PI / 2;
    topRim.position.y = 0.54;
    basketGroup.add(topRim);

    // Horizontal weave accent bands
    [
        { y: 0.14, r: 0.97 },
        { y: -0.22, r: 0.87 },
    ].forEach((b) => {
        const band = new THREE.Mesh(
            new THREE.TorusGeometry(b.r, 0.026, 8, 36),
            rimMat
        );
        band.rotation.x = Math.PI / 2;
        band.position.y = b.y;
        basketGroup.add(band);
    });

    // Left & right side handles
    [-1, 1].forEach((side) => {
        const handle = new THREE.Mesh(
            new THREE.TorusGeometry(0.21, 0.046, 10, 20, Math.PI),
            rimMat
        );
        handle.position.set(side * 1.05, 0.54, 0);
        handle.rotation.z = side * -0.22;
        handle.rotation.y = Math.PI / 2;
        basketGroup.add(handle);
    });

    // Procedural 3D T-Shirt silhouette builder
    const createShirtMesh = (mainHex, trimHex) => {
        const shape = new THREE.Shape();
        shape.moveTo(-0.34, -0.42);
        shape.lineTo(0.34, -0.42);
        shape.lineTo(0.34, 0.04);
        shape.lineTo(0.62, -0.02);
        shape.lineTo(0.70, 0.24);
        shape.lineTo(0.41, 0.40);
        shape.lineTo(0.18, 0.44);
        shape.absarc(0, 0.44, 0.18, 0, Math.PI, true);
        shape.lineTo(-0.41, 0.40);
        shape.lineTo(-0.70, 0.24);
        shape.lineTo(-0.62, -0.02);
        shape.lineTo(-0.34, 0.04);
        shape.closePath();

        const geom = new THREE.ExtrudeGeometry(shape, {
            depth: 0.11,
            bevelEnabled: true,
            bevelThickness: 0.045,
            bevelSize: 0.036,
            bevelSegments: 3,
            curveSegments: 16,
        });
        geom.center();

        // Gentle cloth fold curvature along Z so each shirt looks soft
        const pos = geom.attributes.position;
        for (let i = 0; i < pos.count; i++) {
            const vx = pos.getX(i);
            const vy = pos.getY(i);
            const curve = Math.cos(vx * 1.9) * 0.045 + Math.sin(vy * 2.2) * 0.025;
            pos.setZ(i, pos.getZ(i) + curve);
        }
        pos.needsUpdate = true;
        geom.computeVertexNormals();
        geom.computeBoundingBox();

        const group = new THREE.Group();
        const fabricMesh = new THREE.Mesh(
            geom,
            new THREE.MeshStandardMaterial({
                color: mainHex,
                roughness: 0.78,
                metalness: 0.02,
            })
        );
        group.add(fabricMesh);

        // Crew-neck collar trim arc aligned to neckline center
        const collar = new THREE.Mesh(
            new THREE.TorusGeometry(0.18, 0.024, 8, 18, Math.PI),
            new THREE.MeshStandardMaterial({ color: trimHex, roughness: 0.65 })
        );
        collar.rotation.z = Math.PI;
        collar.position.set(0, geom.boundingBox.max.y - 0.036, 0.068);
        group.add(collar);

        group.scale.setScalar(0.84);
        return group;
    };

    const shirtConfigs = [
        { color: 0xC26542, trim: 0xFAF6F0, x: -0.14, z: 0.06, rotY: 0.25, stackY: -0.12 },
        { color: 0x437461, trim: 0xFAF6F0, x: 0.16, z: -0.08, rotY: -0.45, stackY: 0.08 },
        { color: 0xF4EFE7, trim: 0xB85D3B, x: -0.08, z: -0.12, rotY: 0.55, stackY: 0.28 },
        { color: 0x4D6472, trim: 0xFAF6F0, x: 0.06, z: 0.10, rotY: -0.18, stackY: 0.48 },
    ];

    const shirts = shirtConfigs.map((cfg) => {
        const mesh = createShirtMesh(cfg.color, cfg.trim);
        basketGroup.add(mesh);
        return { mesh, cfg };
    });

    let pointerX = 0;
    let pointerY = 0;
    container.addEventListener('pointermove', (e) => {
        const rect = container.getBoundingClientRect();
        pointerX = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 0.7;
        pointerY = ((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 0.35;
    });

    let extraTimeOffset = 0;
    let clickImpulse = 0;
    container.addEventListener('click', () => {
        extraTimeOffset += 1.55;
        clickImpulse = 1.0;
    });

    const resizeObserver = new ResizeObserver(() => {
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (w > 0 && h > 0) {
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h);
        }
    });
    resizeObserver.observe(container);

    const CYCLE_DURATION = 8.4;
    const DROP_DURATION = 1.25;
    const STAGGER = 1.55;

    const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

    const renderFrame = (elapsed) => {
        const totalTime = elapsed + extraTimeOffset;
        const cycleT = totalTime % CYCLE_DURATION;

        let impactEnergy = clickImpulse;
        clickImpulse *= 0.86;

        // Smooth reset fade-down between cycles
        const resetPhase = cycleT > 7.35 ? (cycleT - 7.35) / (CYCLE_DURATION - 7.35) : 0;
        const resetSink = easeOutCubic(resetPhase);

        shirts.forEach(({ mesh, cfg }, idx) => {
            const start = idx * STAGGER;
            const end = start + DROP_DURATION;

            if (cycleT < start) {
                mesh.visible = false;
                return;
            }

            mesh.visible = true;

            if (cycleT <= end) {
                const p = (cycleT - start) / DROP_DURATION;
                const eased = easeOutCubic(p);

                const startY = 2.15;
                const startX = cfg.x + (idx % 2 === 0 ? -0.45 : 0.45);
                const arcLift = Math.sin(p * Math.PI) * 0.24;

                mesh.position.x = THREE.MathUtils.lerp(startX, cfg.x, eased);
                mesh.position.z = THREE.MathUtils.lerp(0.28, cfg.z, eased);
                mesh.position.y = THREE.MathUtils.lerp(startY, cfg.stackY, eased) + arcLift;

                // Flutter while falling, then settle flat inside basket
                const flutter = Math.sin(p * Math.PI * 2.5) * (1 - p) * 0.24;
                mesh.rotation.x = THREE.MathUtils.lerp(-0.42, -Math.PI / 2 + 0.16, eased) + flutter;
                mesh.rotation.y = cfg.rotY * eased + (1 - p) * 0.4;
                mesh.rotation.z = flutter * 0.85;
                mesh.scale.setScalar(0.84);
            } else {
                // Resting inside basket stack
                mesh.position.set(cfg.x, cfg.stackY - resetSink * 0.45, cfg.z);
                mesh.rotation.set(-Math.PI / 2 + 0.16, cfg.rotY, 0);
                const settleScale = 0.84 * (1 - resetSink * 0.85);
                mesh.scale.setScalar(Math.max(0.05, settleScale));
                mesh.visible = settleScale > 0.08;
            }

            // Soft landing cushion impulse right as shirt hits stack
            const postLand = cycleT - end;
            if (postLand >= 0 && postLand < 0.48) {
                const wave = Math.sin((postLand / 0.48) * Math.PI) * Math.exp(-postLand * 4.5);
                impactEnergy = Math.max(impactEnergy, wave);
            }
        });

        // Subtle basket cushion bounce & pointer sway
        const squish = Math.min(0.09, impactEnergy * 0.075);
        basketGroup.scale.set(1 + squish * 0.65, 1 - squish, 1 + squish * 0.65);
        basketGroup.position.y = -squish * 0.35;
        basketGroup.rotation.y = Math.sin(elapsed * 0.55) * 0.08 + pointerX * 0.22;

        camera.position.x += (pointerX * 0.45 - camera.position.x) * 0.06;
        camera.position.y += (2.18 - pointerY * 0.35 - camera.position.y) * 0.06;
        camera.lookAt(0, 0.28, 0);

        renderer.render(scene, camera);
    };

    if (prefersReducedMotion) {
        // Clean static showcase: 3 stacked shirts + 1 descending above rim
        renderFrame(3 * STAGGER + 0.42);
        return;
    }

    const clock = new THREE.Clock();
    let rafId = null;
    const animate = () => {
        renderFrame(clock.getElapsedTime());
        rafId = requestAnimationFrame(animate);
    };
    animate();

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        } else if (!document.hidden && !rafId) {
            animate();
        }
    });
});

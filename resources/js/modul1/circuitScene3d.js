import * as THREE from 'three';

/**
 * Interactive 3D Three.js circuit visualization for SciPlay Modul 1.
 * Displays dry cells, switches, bulbs with dynamic brightness glow,
 * series/parallel wire layouts, animated current particles, and short-circuit alert.
 */
export class CircuitScene3D {
    constructor(container) {
        this.container = container;
        this.renderer = null;
        this.scene = null;
        this.camera = null;
        this.circuitGroup = null;
        this.particles = [];
        this.animationFrameId = null;
        this.resizeObserver = null;
        this.currentState = null;
        this.clock = new THREE.Clock();

        this.init();
    }

    init() {
        if (!this.container) {
            return;
        }

        try {
            const width = Math.max(this.container.clientWidth || 640, 320);
            const height = Math.max(this.container.clientHeight || 300, 260);

            this.scene = new THREE.Scene();
            this.scene.background = new THREE.Color(0x0f172a);

            this.camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 100);
            this.camera.position.set(0, 6.8, 7.6);
            this.camera.lookAt(0, 0.2, 0);

            this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
            this.renderer.setSize(width, height);
            this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

            this.container.innerHTML = '';
            this.container.appendChild(this.renderer.domElement);

            const ambientLight = new THREE.AmbientLight(0xffffff, 0.65);
            this.scene.add(ambientLight);

            const dirLight = new THREE.DirectionalLight(0xe2e8f0, 0.9);
            dirLight.position.set(4, 10, 6);
            this.scene.add(dirLight);

            const board = new THREE.Mesh(
                new THREE.BoxGeometry(10.5, 0.35, 6.2),
                new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.8 }),
            );
            board.position.set(0, -0.2, 0);
            this.scene.add(board);

            const grid = new THREE.GridHelper(10, 20, 0x334155, 0x1e293b);
            grid.position.y = -0.01;
            this.scene.add(grid);

            this.circuitGroup = new THREE.Group();
            this.scene.add(this.circuitGroup);

            if (typeof ResizeObserver !== 'undefined') {
                this.resizeObserver = new ResizeObserver(() => this.resize());
                this.resizeObserver.observe(this.container);
            }

            this.animate();
        } catch {
            this.renderer = null;
        }
    }

    resize() {
        if (!this.renderer || !this.camera || !this.container) {
            return;
        }

        const width = this.container.clientWidth;
        const height = this.container.clientHeight;
        if (width <= 0 || height <= 0) {
            return;
        }

        this.camera.aspect = width / height;
        this.camera.updateProjectionMatrix();
        this.renderer.setSize(width, height);
    }

    update(simulationState) {
        this.currentState = simulationState;

        if (!this.circuitGroup || !simulationState) {
            return;
        }

        while (this.circuitGroup.children.length > 0) {
            const child = this.circuitGroup.children.pop();
            this.circuitGroup.remove(child);
        }
        this.particles = [];

        const { config, bulbs, current_flowing: currentFlowing, is_short_circuit: isShortCircuit } = simulationState;
        const wireColor = isShortCircuit ? 0xef4444 : currentFlowing ? 0x38bdf8 : 0x64748b;

        this.buildDryCells(config.dry_cells);
        this.buildSwitch(-1.6, 2.0, config.main_switch_closed, 'Utama');

        if (config.circuit_type === 'series') {
            this.buildSeriesLayout(bulbs, config.branch_switches, wireColor, currentFlowing, isShortCircuit);
        } else {
            this.buildParallelLayout(bulbs, config.branch_switches, wireColor, currentFlowing, isShortCircuit);
        }

        if (isShortCircuit) {
            this.addWireSegment(
                [
                    new THREE.Vector3(-3.8, 0.25, 1.3),
                    new THREE.Vector3(3.8, 0.25, 1.3),
                ],
                0xef4444,
            );
            this.addCurrentParticles(
                [
                    new THREE.Vector3(-3.8, 0.32, 1.3),
                    new THREE.Vector3(3.8, 0.32, 1.3),
                ],
                0xf87171,
                1.6,
            );
        }
    }

    buildDryCells(count) {
        const startX = -((count - 1) * 1.15) / 2;

        for (let i = 0; i < count; i += 1) {
            const group = new THREE.Group();
            const body = new THREE.Mesh(
                new THREE.CylinderGeometry(0.32, 0.32, 0.95, 20),
                new THREE.MeshStandardMaterial({ color: 0x0ea5e9, metalness: 0.35, roughness: 0.4 }),
            );
            body.rotation.z = Math.PI / 2;
            group.add(body);

            const positiveBand = new THREE.Mesh(
                new THREE.CylinderGeometry(0.33, 0.33, 0.24, 20),
                new THREE.MeshStandardMaterial({ color: 0xf59e0b, metalness: 0.4, roughness: 0.35 }),
            );
            positiveBand.rotation.z = Math.PI / 2;
            positiveBand.position.x = 0.34;
            group.add(positiveBand);

            const cap = new THREE.Mesh(
                new THREE.CylinderGeometry(0.12, 0.12, 0.14, 16),
                new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.7, roughness: 0.2 }),
            );
            cap.rotation.z = Math.PI / 2;
            cap.position.x = 0.52;
            group.add(cap);

            group.position.set(startX + i * 1.15, 0.35, 2.0);
            this.circuitGroup.add(group);
        }
    }

    buildSwitch(x, z, isClosed) {
        const group = new THREE.Group();

        const base = new THREE.Mesh(
            new THREE.BoxGeometry(0.95, 0.14, 0.48),
            new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.7 }),
        );
        group.add(base);

        const blade = new THREE.Mesh(
            new THREE.BoxGeometry(0.68, 0.08, 0.1),
            new THREE.MeshStandardMaterial({
                color: isClosed ? 0x22c55e : 0xf97316,
                metalness: 0.5,
                roughness: 0.3,
            }),
        );
        blade.position.set(0, isClosed ? 0.12 : 0.32, 0);
        blade.rotation.z = isClosed ? 0 : 0.55;
        group.add(blade);

        group.position.set(x, 0.08, z);
        this.circuitGroup.add(group);
    }

    buildBulb(x, z, bulbState) {
        const group = new THREE.Group();

        const socket = new THREE.Mesh(
            new THREE.CylinderGeometry(0.32, 0.38, 0.28, 20),
            new THREE.MeshStandardMaterial({ color: 0x475569, metalness: 0.5, roughness: 0.5 }),
        );
        socket.position.y = 0.14;
        group.add(socket);

        const score = bulbState.is_lit ? bulbState.brightness_score : 0;
        const glowColor = new THREE.Color(0xfde047);

        const glass = new THREE.Mesh(
            new THREE.SphereGeometry(0.42, 24, 24),
            new THREE.MeshStandardMaterial({
                color: bulbState.is_lit ? 0xfef08a : 0x94a3b8,
                emissive: glowColor,
                emissiveIntensity: score * 2.4,
                transparent: true,
                opacity: bulbState.is_lit ? 0.95 : 0.45,
                roughness: 0.15,
            }),
        );
        glass.position.y = 0.62;
        group.add(glass);

        if (bulbState.is_lit && score > 0) {
            const pointLight = new THREE.PointLight(0xfde047, score * 3.8, 5.5);
            pointLight.position.set(0, 0.9, 0);
            group.add(pointLight);
        }

        group.position.set(x, 0, z);
        this.circuitGroup.add(group);
    }

    buildSeriesLayout(bulbs, branchSwitches, wireColor, currentFlowing, isShortCircuit) {
        const count = bulbs.length;
        const spacing = count === 1 ? 0 : count === 2 ? 3.0 : 2.3;
        const startX = -((count - 1) * spacing) / 2;

        bulbs.forEach((bulb, index) => {
            const x = startX + index * spacing;
            this.buildBulb(x, -1.6, bulb);
            if (branchSwitches[index] === false) {
                this.buildSwitch(x, -0.5, false);
            }
        });

        const loopPoints = [
            new THREE.Vector3(-3.8, 0.18, 2.0),
            new THREE.Vector3(3.8, 0.18, 2.0),
            new THREE.Vector3(3.8, 0.18, -1.6),
            new THREE.Vector3(-3.8, 0.18, -1.6),
            new THREE.Vector3(-3.8, 0.18, 2.0),
        ];

        this.addWireSegment(loopPoints, wireColor);

        if (currentFlowing && !isShortCircuit) {
            const speed = 0.45 + (bulbs[0]?.brightness_score ?? 0.5) * 0.9;
            this.addCurrentParticles(loopPoints, 0x38bdf8, speed);
        }
    }

    buildParallelLayout(bulbs, branchSwitches, wireColor, currentFlowing, isShortCircuit) {
        const count = bulbs.length;
        const zPositions = count === 1 ? [-1.5] : count === 2 ? [-0.4, -1.9] : [0.3, -1.0, -2.2];

        const topRail = zPositions[zPositions.length - 1];
        this.addWireSegment(
            [
                new THREE.Vector3(-3.8, 0.18, 2.0),
                new THREE.Vector3(-3.8, 0.18, topRail),
            ],
            wireColor,
        );
        this.addWireSegment(
            [
                new THREE.Vector3(3.8, 0.18, 2.0),
                new THREE.Vector3(3.8, 0.18, topRail),
            ],
            wireColor,
        );
        this.addWireSegment(
            [
                new THREE.Vector3(-3.8, 0.18, 2.0),
                new THREE.Vector3(3.8, 0.18, 2.0),
            ],
            wireColor,
        );

        bulbs.forEach((bulb, index) => {
            const z = zPositions[index];
            const branchClosed = branchSwitches[index] !== false;
            const branchLit = bulb.is_lit && !isShortCircuit;
            const branchColor = isShortCircuit ? 0xef4444 : branchLit ? 0x38bdf8 : 0x64748b;

            const branchPoints = [
                new THREE.Vector3(-3.8, 0.18, z),
                new THREE.Vector3(3.8, 0.18, z),
            ];
            this.addWireSegment(branchPoints, branchColor);
            this.buildBulb(0.4, z, bulb);
            this.buildSwitch(-1.9, z, branchClosed);

            if (currentFlowing && branchLit) {
                const speed = 0.6 + bulb.brightness_score * 0.9;
                this.addCurrentParticles(branchPoints, 0x38bdf8, speed);
            }
        });
    }

    addWireSegment(points, colorHex) {
        const curve = new THREE.CatmullRomCurve3(points, false, 'catmullrom', 0.01);
        const geometry = new THREE.TubeGeometry(curve, Math.max(points.length * 8, 16), 0.055, 8, false);
        const material = new THREE.MeshStandardMaterial({
            color: colorHex,
            emissive: colorHex,
            emissiveIntensity: 0.25,
            metalness: 0.4,
            roughness: 0.4,
        });
        this.circuitGroup.add(new THREE.Mesh(geometry, material));
    }

    addCurrentParticles(points, colorHex, speed) {
        const totalSegments = points.length - 1;
        if (totalSegments <= 0) {
            return;
        }

        const particleGeometry = new THREE.SphereGeometry(0.09, 10, 10);
        const particleMaterial = new THREE.MeshBasicMaterial({ color: colorHex });
        const particleCount = Math.max(4, totalSegments * 3);

        for (let i = 0; i < particleCount; i += 1) {
            const mesh = new THREE.Mesh(particleGeometry, particleMaterial);
            this.circuitGroup.add(mesh);
            this.particles.push({
                mesh,
                points,
                progress: i / particleCount,
                speed,
            });
        }
    }

    animate() {
        this.animationFrameId = requestAnimationFrame(() => this.animate());

        const delta = this.clock.getDelta();
        this.particles.forEach((item) => {
            item.progress = (item.progress + delta * item.speed * 0.28) % 1;
            const totalSegs = item.points.length - 1;
            const scaled = item.progress * totalSegs;
            const segIdx = Math.min(totalSegs - 1, Math.floor(scaled));
            const t = scaled - segIdx;
            item.mesh.position.lerpVectors(item.points[segIdx], item.points[segIdx + 1], t);
            item.mesh.position.y += 0.08;
        });

        if (this.renderer && this.scene && this.camera) {
            this.renderer.render(this.scene, this.camera);
        }
    }

    dispose() {
        if (this.animationFrameId) {
            cancelAnimationFrame(this.animationFrameId);
        }
        if (this.resizeObserver) {
            this.resizeObserver.disconnect();
        }
        if (this.renderer) {
            this.renderer.dispose();
        }
    }
}

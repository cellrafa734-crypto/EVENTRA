// EVENTRA — latar 3D transparan untuk hero dan alur sinematik.
import * as THREE from './vendor/three.module.min.js';

const COLORS = { violet: 0x7957ff, cyan: 0x25d9e8, amber: 0xffb547, lavender: 0xb9a6ff };
const clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v));
const smooth = (a, b, x) => {
  const t = clamp((x - a) / (b - a));
  return t * t * (3 - 2 * t);
};
const FLOW_POINTS = [
  [-2.1, 2.3, -2.4],
  [1.5, 1.0, -2.4],
  [-1.7, -0.5, -2.4],
  [1.9, -1.95, -2.4],
].map(point => new THREE.Vector3(...point));

export function createScene(canvas, opts = {}) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: opts.antialias !== false, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(opts.dpr || window.devicePixelRatio || 1, 1.5));
  renderer.setClearColor(0x000000, 0);

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(opts.fov || 38, 1, 0.1, 100);
  const root = new THREE.Group();
  scene.add(root);

  const hub = new THREE.Group();
  hub.position.set(0.2, 0, -3.6);
  root.add(hub);
  const wireframe = new THREE.Mesh(
    new THREE.IcosahedronGeometry(3.1, 2),
    new THREE.MeshBasicMaterial({ color: COLORS.violet, wireframe: true, transparent: true, opacity: 0.27 })
  );
  const core = new THREE.Mesh(
    new THREE.SphereGeometry(2.55, 40, 40),
    new THREE.MeshBasicMaterial({ color: 0x1b1740, transparent: true, opacity: 0.72 })
  );
  const halo = new THREE.Mesh(
    new THREE.SphereGeometry(3.4, 40, 40),
    new THREE.MeshBasicMaterial({ color: COLORS.violet, transparent: true, opacity: 0.07, side: THREE.BackSide })
  );
  hub.add(core, wireframe, halo);

  const ring1 = new THREE.Mesh(
    new THREE.TorusGeometry(3.9, 0.018, 10, 128),
    new THREE.MeshBasicMaterial({ color: COLORS.cyan, transparent: true, opacity: 0.72 })
  );
  const ring2 = new THREE.Mesh(
    new THREE.TorusGeometry(4.5, 0.012, 10, 128),
    new THREE.MeshBasicMaterial({ color: COLORS.violet, transparent: true, opacity: 0.66 })
  );
  hub.add(ring1, ring2);

  const network = new THREE.Group();
  const nodes = [
    [-3.6, 1.5, -2.8], [-1.4, 3.1, -3.4], [1.4, 3.0, -2.8], [3.7, 1.2, -3.4],
    [3.5, -1.7, -2.8], [1.1, -3.2, -3.4], [-1.5, -2.9, -2.8], [-3.7, -1.1, -3.4],
  ].map(point => new THREE.Vector3(...point));
  const edges = [[0, 1], [1, 2], [2, 3], [3, 4], [4, 5], [5, 6], [6, 7], [7, 0], [0, 4], [1, 6], [2, 5], [3, 7]];
  const edgeVertices = edges.flatMap(([a, b]) => [nodes[a], nodes[b]]);
  const connections = new THREE.LineSegments(
    new THREE.BufferGeometry().setFromPoints(edgeVertices),
    new THREE.LineBasicMaterial({ color: COLORS.cyan, transparent: true, opacity: 0.23 })
  );
  network.add(connections);
  nodes.forEach((point, index) => {
    const node = new THREE.Mesh(
      new THREE.SphereGeometry(index % 3 === 0 ? 0.075 : 0.045, 10, 10),
      new THREE.MeshBasicMaterial({ color: index % 2 ? COLORS.violet : COLORS.cyan, transparent: true, opacity: 0.8 })
    );
    node.position.copy(point);
    network.add(node);
  });
  root.add(network);

  const route = new THREE.CatmullRomCurve3(FLOW_POINTS, true, 'catmullrom', 0.5);
  const pulseTargets = [new THREE.Vector3(), new THREE.Vector3(), new THREE.Vector3()];
  const currentTarget = new THREE.Vector3();
  const nextTarget = new THREE.Vector3();
  const focusTarget = new THREE.Vector3();
  const routeLine = new THREE.Mesh(
    new THREE.TubeGeometry(route, 240, 0.018, 6, true),
    new THREE.MeshBasicMaterial({ color: COLORS.cyan, transparent: true, opacity: 0.36 })
  );
  const routeGlow = new THREE.Mesh(
    new THREE.TubeGeometry(route, 240, 0.075, 6, true),
    new THREE.MeshBasicMaterial({ color: COLORS.violet, transparent: true, opacity: 0.1, blending: THREE.AdditiveBlending, depthWrite: false })
  );
  root.add(routeGlow, routeLine);

  const pulses = [0, 1, 2].map(() => {
    const pulse = new THREE.Mesh(
      new THREE.SphereGeometry(0.075, 12, 12),
      new THREE.MeshBasicMaterial({ color: COLORS.cyan })
    );
    const glow = new THREE.Mesh(
      new THREE.SphereGeometry(0.22, 12, 12),
      new THREE.MeshBasicMaterial({ color: COLORS.cyan, transparent: true, opacity: 0.24, blending: THREE.AdditiveBlending })
    );
    pulse.add(glow);
    root.add(pulse);
    return pulse;
  });

  const particleCount = opts.particleCount || 420;
  const positions = new Float32Array(particleCount * 3);
  let seed = 12345;
  const random = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
  for (let i = 0; i < particleCount; i++) {
    positions[i * 3] = (random() - 0.5) * 18;
    positions[i * 3 + 1] = (random() - 0.5) * 12;
    positions[i * 3 + 2] = (random() - 0.5) * 14 - 2;
  }
  const starGeometry = new THREE.BufferGeometry();
  starGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  const stars = new THREE.Points(
    starGeometry,
    new THREE.PointsMaterial({ color: COLORS.lavender, size: 0.045, transparent: true, opacity: 0.72, sizeAttenuation: true, depthWrite: false })
  );
  root.add(stars);

  const accent = new THREE.Mesh(
    new THREE.OctahedronGeometry(0.16),
    new THREE.MeshBasicMaterial({ color: COLORS.amber, wireframe: true })
  );
  accent.position.set(3.4, 2.6, 1);
  root.add(accent);

  const duration = opts.loop || 12;
  let width = 1;
  let height = 1;
  const stepResult = { step: 0 };
  function resize(nextWidth, nextHeight) {
    width = nextWidth;
    height = nextHeight;
    renderer.setSize(width, height, false);
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
  }

  function setQuality(dpr) {
    renderer.setPixelRatio(Math.min(dpr, 1.5));
    renderer.setSize(width, height, false);
  }

  function render(time) {
    const angle = (time % duration) / duration * Math.PI * 2;
    hub.rotation.y = angle;
    hub.rotation.x = Math.sin(angle) * 0.15;
    ring1.rotation.x = 1.2 + Math.sin(angle) * 0.2;
    ring1.rotation.z = angle * 2;
    ring2.rotation.x = 1.9;
    ring2.rotation.y = -angle * 2;
    halo.scale.setScalar(1 + Math.sin(angle * 3) * 0.02);
    network.rotation.y = -angle * 0.12;
    network.rotation.z = Math.sin(angle) * 0.035;
    stars.rotation.y = angle * 0.5;
    stars.position.y = Math.sin(angle) * 0.15;
    accent.rotation.x = angle * 2;
    accent.rotation.y = angle * 3;
    pulses.forEach((pulse, index) => pulse.position.copy(route.getPoint((time / (duration / 3) + index / 3) % 1, pulseTargets[index])));

    const phase = (time % duration) / duration * FLOW_POINTS.length;
    const activeStep = Math.floor(phase);
    const stepProgress = phase - activeStep;
    const transition = Math.max(0, Math.min(1, (stepProgress - 0.72) / 0.28));
    const eased = transition * transition * (3 - 2 * transition);
    const current = route.getPoint(activeStep / FLOW_POINTS.length, currentTarget);
    const next = route.getPoint((activeStep + 1) / FLOW_POINTS.length, nextTarget);
    const focus = focusTarget.lerpVectors(current, next, eased);
    camera.position.set(focus.x + Math.sin(angle) * 0.7, focus.y + Math.cos(angle) * 0.5, 12.5);
    camera.lookAt(focus);

    renderer.render(scene, camera);
    stepResult.step = activeStep;
    return stepResult;
  }

  return { render, resize, setQuality, renderer, duration };
}

export function createCampusScene(canvas, opts = {}) {
  const ambientMode = opts.mode === 'ambient';
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: opts.antialias !== false, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(opts.dpr || window.devicePixelRatio || 1, 1.5));
  renderer.setClearColor(0x000000, 0);

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 100);
  const root = new THREE.Group();
  scene.add(root);

  const accent = new THREE.Color(0x7957ff);
  const accentTarget = new THREE.Color(0x7957ff);
  const accentEdge = new THREE.LineBasicMaterial({ color: accent, transparent: true, opacity: 0.9 });
  const accentFill = new THREE.MeshBasicMaterial({ color: accent });
  const amberFill = new THREE.MeshStandardMaterial({ color: 0xffb547, emissive: 0xffb547, emissiveIntensity: 0.8, roughness: 0.4 });
  const body = () => new THREE.MeshStandardMaterial({ color: 0x15132b, roughness: 0.5, metalness: 0.4, emissive: 0x1b1740, emissiveIntensity: 0.55 });

  scene.add(new THREE.AmbientLight(0x8f86ff, 0.7));
  const key = new THREE.DirectionalLight(0xffffff, 1.1);
  key.position.set(6, 10, 8);
  scene.add(key);
  const under = new THREE.PointLight(accent, 26, 16, 1.6);
  under.position.set(0, 0.4, 0);
  root.add(under);

  const glowCanvas = document.createElement('canvas');
  glowCanvas.width = glowCanvas.height = 256;
  const glowContext = glowCanvas.getContext('2d');
  if (!glowContext) throw new Error('Canvas 2D is unavailable for the campus glow.');
  const gradient = glowContext.createRadialGradient(128, 128, 0, 128, 128, 128);
  gradient.addColorStop(0, 'rgba(255,255,255,.95)');
  gradient.addColorStop(0.35, 'rgba(255,255,255,.28)');
  gradient.addColorStop(1, 'rgba(255,255,255,0)');
  glowContext.fillStyle = gradient;
  glowContext.fillRect(0, 0, 256, 256);
  const glow = new THREE.Mesh(
    new THREE.PlaneGeometry(15, 15),
    new THREE.MeshBasicMaterial({
      map: new THREE.CanvasTexture(glowCanvas),
      color: accent,
      transparent: true,
      opacity: 0.6,
      blending: THREE.AdditiveBlending,
      depthWrite: false
    })
  );
  glow.rotation.x = -Math.PI / 2;
  glow.position.y = 0.03;
  root.add(glow);

  const parts = [];
  function add(geometry, x, y, z, { lift = 0, dx = 0, dz = 0, mat = body(), edges = true, parent = root } = {}) {
    const mesh = new THREE.Mesh(geometry, mat);
    mesh.position.set(x, y, z);
    if (edges) mesh.add(new THREE.LineSegments(new THREE.EdgesGeometry(geometry), accentEdge));
    parent.add(mesh);
    parts.push({ mesh, x, y, z, lift, dx, dz });
    return mesh;
  }
  const box = (width, height, depth) => new THREE.BoxGeometry(width, height, depth);

  add(box(10, 0.2, 7.4), 0, 0.1, 0);

  for (let i = 0; i < 3; i++) {
    const floor = add(box(3.4, 0.8, 2.3), 0, 0.7 + i * 0.85, 0, { lift: 0.55 + i * 0.95 });
    const strip = new THREE.Mesh(box(2.9, 0.1, 0.02), accentFill);
    strip.position.set(0, 0.05, 1.16);
    floor.add(strip);
  }
  add(box(3.7, 0.16, 2.6), 0, 3.3, 0, { lift: 4.2 });

  add(new THREE.CylinderGeometry(0.55, 0.62, 3.4, 28), -2.7, 1.9, -0.7, { lift: 1.3, dx: -1.6 });
  add(new THREE.ConeGeometry(0.72, 0.95, 28), -2.7, 4.05, -0.7, { lift: 3.1, dx: -1.6, mat: amberFill, edges: false });

  add(box(2.1, 1.25, 1.7), 2.9, 0.82, 1.0, { lift: 0.5, dx: 1.7, dz: 0.8 });
  add(box(1.7, 0.95, 1.5), 2.6, 0.67, -1.5, { lift: 0.35, dx: 1.5, dz: -0.8 });

  for (let i = 0; i < 4; i++) {
    add(new THREE.CylinderGeometry(0.09, 0.09, 1.5, 12), -1.2 + i * 0.8, 0.95, 1.5, { lift: 0.2, dz: 1.4 });
  }

  const particleCount = 220;
  const positions = new Float32Array(particleCount * 3);
  let seed = 7;
  const random = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
  for (let i = 0; i < particleCount; i++) {
    positions[i * 3] = (random() - 0.5) * 16;
    positions[i * 3 + 1] = random() * 9;
    positions[i * 3 + 2] = (random() - 0.5) * 12;
  }
  const particleGeometry = new THREE.BufferGeometry();
  particleGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  const dust = new THREE.Points(
    particleGeometry,
    new THREE.PointsMaterial({ color: 0xb9a6ff, size: 0.04, transparent: true, opacity: 0.6, depthWrite: false })
  );
  root.add(dust);

  let width = 1;
  let height = 1;
  let target = 0;
  let current = 0;
  function resize(nextWidth, nextHeight) {
    width = nextWidth;
    height = nextHeight;
    renderer.setSize(width, height, false);
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
  }

  function setQuality(dpr) {
    renderer.setPixelRatio(Math.min(dpr, 1.5));
    renderer.setSize(width, height, false);
  }

  function render(time) {
    if (ambientMode) {
      root.position.set(0, -0.2, 0);
      root.scale.setScalar(0.88);
      root.rotation.y = time * 0.12;
      dust.rotation.y = time * 0.025;
      camera.position.set(0, 5, 17);
      camera.lookAt(0, 2.2, 0);
      renderer.render(scene, camera);
      return;
    }

    current += (target - current) * 0.09;
    const progress = current;
    const explode = smooth(0.36, 0.48, progress) - smooth(0.64, 0.76, progress);

    parts.forEach(({ mesh, x, y, z, lift, dx, dz }) => {
      mesh.position.set(x + dx * explode, y + lift * explode, z + dz * explode);
    });

    accent.lerp(accentTarget, 0.08);
    accentEdge.color.copy(accent);
    accentFill.color.copy(accent);
    glow.material.color.copy(accent);
    under.color.copy(accent);

    const wide = width > 900;
    const small = width < 700;
    root.position.x += ((wide ? 2.7 : 0) - root.position.x) * 0.1;
    root.position.y = small ? -1.3 : -0.2;
    root.scale.setScalar(small ? 0.74 : 1);
    root.rotation.y = -0.55 + smooth(0, 0.9, progress) * Math.PI * 2 + Math.sin(time * 0.4) * 0.04;
    dust.rotation.y = time * 0.03;

    const cameraZ = 17 - 3.8 * smooth(0.12, 0.3, progress) + 4.2 * explode;
    camera.position.set(0, 5 + 1.4 * explode, cameraZ);
    camera.lookAt(0, 2.2 + 0.8 * explode, 0);
    renderer.render(scene, camera);
  }

  return {
    render,
    resize,
    setQuality,
    setProgress: value => { target = clamp(value); },
    setAccent: hex => accentTarget.set(hex)
  };
}

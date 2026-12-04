/* ==========================================================
   Hero WebGL — "Champagne constellation"
   ~6,000 champagne & rose particles that drift as a nebula,
   gather into a five-pointed star, then scatter into a QR-like
   grid as you scroll — the review journey in one motion.
   Mouse gently repels nearby particles.
   ========================================================== */
import * as THREE from "three";

const canvas = document.getElementById("webgl");
if (canvas) init();

function init() {
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const isMobile = innerWidth < 760;
  const COUNT = isMobile ? 3200 : 6500;

  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
  camera.position.set(0, 0, 9);

  /* ---- Three target shapes ---- */
  const nebula = new Float32Array(COUNT * 3);
  const star = new Float32Array(COUNT * 3);
  const grid = new Float32Array(COUNT * 3);
  const rand = new Float32Array(COUNT);

  // star outline points (5 outer, 5 inner)
  const pts = [];
  for (let i = 0; i < 10; i++) {
    const r = i % 2 === 0 ? 2.6 : 1.05;
    const a = Math.PI / 2 + (i * Math.PI) / 5;
    pts.push([Math.cos(a) * r, Math.sin(a) * r]);
  }
  const triArea = (a, b, c) => Math.abs((b[0]-a[0])*(c[1]-a[1]) - (c[0]-a[0])*(b[1]-a[1])) / 2;

  // QR-ish grid pattern (seeded)
  const N = 25, cells = [];
  let seed = 7;
  const srand = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
  for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
    const finder = (fx, fy) => {
      const dx = x - fx, dy = y - fy;
      if (dx < 0 || dy < 0 || dx > 6 || dy > 6) return null;
      return dx === 0 || dy === 0 || dx === 6 || dy === 6 || (dx > 1 && dx < 5 && dy > 1 && dy < 5);
    };
    const f = finder(0, 0) ?? finder(N - 7, 0) ?? finder(0, N - 7);
    if (f === true || (f === null && srand() > 0.52)) cells.push([x, y]);
  }

  for (let i = 0; i < COUNT; i++) {
    const i3 = i * 3;
    rand[i] = Math.random();

    // nebula: soft disc swirl
    const r = Math.pow(Math.random(), 0.6) * 5.5;
    const th = Math.random() * Math.PI * 2;
    nebula[i3] = Math.cos(th) * r * 1.4;
    nebula[i3 + 1] = Math.sin(th) * r * 0.75;
    nebula[i3 + 2] = (Math.random() - 0.5) * 3;

    // star: 70% filled, 30% on edges for crisp outline
    const k = Math.floor(Math.random() * 10);
    const p1 = pts[k], p2 = pts[(k + 1) % 10];
    if (Math.random() < 0.35) {
      const t = Math.random();
      star[i3] = p1[0] + (p2[0] - p1[0]) * t;
      star[i3 + 1] = p1[1] + (p2[1] - p1[1]) * t;
    } else {
      let u = Math.random(), v = Math.random();
      if (u + v > 1) { u = 1 - u; v = 1 - v; }
      star[i3] = p1[0] * u + p2[0] * v;
      star[i3 + 1] = p1[1] * u + p2[1] * v;
    }
    star[i3 + 2] = (Math.random() - 0.5) * 0.35;

    // grid
    const c = cells[i % cells.length];
    const s = 0.17;
    grid[i3] = (c[0] - N / 2) * s + (Math.random() - 0.5) * s * 0.7;
    grid[i3 + 1] = (N / 2 - c[1]) * s + (Math.random() - 0.5) * s * 0.7;
    grid[i3 + 2] = (Math.random() - 0.5) * 0.12;
  }
  void triArea;

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.BufferAttribute(nebula.slice(), 3));
  geo.setAttribute("aNebula", new THREE.BufferAttribute(nebula, 3));
  geo.setAttribute("aStar", new THREE.BufferAttribute(star, 3));
  geo.setAttribute("aGrid", new THREE.BufferAttribute(grid, 3));
  geo.setAttribute("aRand", new THREE.BufferAttribute(rand, 1));

  const uniforms = {
    uTime: { value: 0 },
    uMorph: { value: 0 },          // 0 nebula → 1 star → 2 grid
    uMouse: { value: new THREE.Vector3(99, 99, 0) },
    uPixel: { value: renderer.getPixelRatio() },
    uChamp: { value: new THREE.Color("#682D43") },
    uRose: { value: new THREE.Color("#C58C91") },
  };

  const mat = new THREE.ShaderMaterial({
    uniforms, transparent: true, depthWrite: false, blending: THREE.NormalBlending,
    vertexShader: /* glsl */`
      uniform float uTime, uMorph, uPixel;
      uniform vec3 uMouse;
      attribute vec3 aNebula, aStar, aGrid;
      attribute float aRand;
      varying float vRand; varying float vGlow;
      // per-particle staggered easing so shapes "pour" rather than snap
      float ease(float t){ return t<.5 ? 4.*t*t*t : 1.-pow(-2.*t+2.,3.)/2.; }
      void main(){
        float d = aRand * .35;
        float m1 = ease(clamp((uMorph - d) / .65, 0., 1.));
        float m2 = ease(clamp((uMorph - 1. - d) / .65, 0., 1.));
        vec3 p = mix(aNebula, aStar, m1);
        p = mix(p, aGrid, m2);

        // drift (strongest in nebula, calm when formed)
        float calm = 1. - m1 * (1. - m2 * .6);
        p.x += sin(uTime * .3 + aRand * 40.) * .25 * calm + sin(uTime*.8 + aRand*9.)*.015;
        p.y += cos(uTime * .25 + aRand * 30.) * .25 * calm + cos(uTime*.7 + aRand*7.)*.015;
        // slow rotation of nebula
        float a = uTime * .04 * calm;
        p.xy = mat2(cos(a), -sin(a), sin(a), cos(a)) * p.xy;

        // mouse repel
        vec2 diff = p.xy - uMouse.xy;
        float dist = length(diff);
        p.xy += normalize(diff + 1e-4) * smoothstep(1.4, 0., dist) * .55;

        vec4 mv = modelViewMatrix * vec4(p, 1.);
        gl_Position = projectionMatrix * mv;
        float size = mix(1.6, 3.4, pow(aRand, 3.)) * (1. + m1 * .3);
        gl_PointSize = size * uPixel * (9. / -mv.z);
        vRand = aRand;
        vGlow = smoothstep(1.4, 0., dist);
      }`,
    fragmentShader: /* glsl */`
      uniform vec3 uChamp, uRose; uniform float uTime;
      varying float vRand; varying float vGlow;
      void main(){
        float d = length(gl_PointCoord - .5);
        float alpha = smoothstep(.5, 0., d);
        vec3 col = mix(uChamp, uRose, step(.72, vRand));
        float tw = .65 + .35 * sin(uTime * 2. + vRand * 60.);
        gl_FragColor = vec4(col, alpha * tw * (.55 + vGlow * .45));
      }`,
  });

  const points = new THREE.Points(geo, mat);
  scene.add(points);

  /* ---- sizing: keep shape right-of-centre on desktop ---- */
  function resize() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    points.position.x = w > 860 ? 2.4 : 0;
    points.position.y = w > 860 ? 0.6 : 1.2;
    points.scale.setScalar(w > 860 ? 1 : 0.75);
  }
  addEventListener("resize", resize);
  resize();

  /* ---- input ---- */
  const mouse = new THREE.Vector2(99, 99), target = new THREE.Vector3(99, 99, 0);
  const ray = new THREE.Raycaster(), plane = new THREE.Plane(new THREE.Vector3(0, 0, 1), 0);
  addEventListener("pointermove", (e) => {
    const r = canvas.getBoundingClientRect();
    mouse.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
    ray.setFromCamera(mouse, camera);
    ray.ray.intersectPlane(plane, target);
    target.sub(points.position).divideScalar(points.scale.x);
  });

  /* ---- morph timeline: intro forms the star, scroll forms the grid ---- */
  let morphTarget = 0;
  const startForm = () => { morphTarget = 1; };
  document.addEventListener("apollo:ready", () => setTimeout(startForm, 500));
  setTimeout(startForm, 3500); // fallback
  addEventListener("scroll", () => {
    const p = Math.min(scrollY / (innerHeight * 0.8), 1);
    if (morphTarget >= 1) morphTarget = 1 + p;
  }, { passive: true });

  /* ---- loop (pauses off-screen) ---- */
  let visible = true;
  new IntersectionObserver(([e]) => (visible = e.isIntersecting)).observe(canvas);
  const clock = new THREE.Clock();
  const tilt = new THREE.Vector2();

  function tick() {
    requestAnimationFrame(tick);
    if (!visible) return;
    const t = clock.getElapsedTime();
    uniforms.uTime.value = reduce ? 0 : t;
    uniforms.uMorph.value += (morphTarget - uniforms.uMorph.value) * (reduce ? 1 : 0.035);
    uniforms.uMouse.value.lerp(target, 0.08);
    tilt.lerp(mouse.x > 50 ? new THREE.Vector2() : mouse, 0.04);
    points.rotation.y = tilt.x * 0.25;
    points.rotation.x = -tilt.y * 0.15;
    renderer.render(scene, camera);
  }
  tick();
}

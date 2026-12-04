/* ==========================================================
   Apollo Review v5 — depth layer
   1. Hero: glossy 3D star, orbit rings and floating shards (Three.js)
   2. Scroll-driven 3D: cards tilt in perspective as they cross the viewport
   3. Parallax layers, marquee skew, 3D footer wordmark, click bursts
   ========================================================== */
import * as THREE from "three";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";

const $ = (s, c = document) => c.querySelector(s);
const $$ = (s, c = document) => [...c.querySelectorAll(s)];
const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

/* ---------- 1. Companion star: flies the whole page ---------- */
(function gem() {
  let renderer;
  try { renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true }); } catch (e) { return; }
  const cv = renderer.domElement;
  cv.className = "gem-canvas";
  document.body.append(cv);
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  const scene = new THREE.Scene();
  const cam = new THREE.PerspectiveCamera(35, 1, 0.1, 50);
  cam.position.set(0, 0, 11);
  scene.environment = new THREE.PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.04).texture;
  const key = new THREE.DirectionalLight(0xf3e8dc, 2.2);
  key.position.set(3, 4, 6);
  scene.add(key);

  const sh = new THREE.Shape();
  for (let i = 0; i < 10; i++) {
    const r = i % 2 ? 0.55 : 1.3, a = Math.PI / 2 + (i * Math.PI) / 5;
    const x = Math.cos(a) * r, y = Math.sin(a) * r;
    i ? sh.lineTo(x, y) : sh.moveTo(x, y);
  }
  sh.closePath();
  const geo = new THREE.ExtrudeGeometry(sh, { depth: 0.35, bevelEnabled: true, bevelSize: 0.12, bevelThickness: 0.12, bevelSegments: 6 });
  geo.center();
  const starMat = new THREE.MeshPhysicalMaterial({ color: 0xc58c91, metalness: 0.75, roughness: 0.18, clearcoat: 1, clearcoatRoughness: 0.1 });
  const star = new THREE.Mesh(geo, starMat);
  const rig = new THREE.Group();
  rig.add(star);
  scene.add(rig);

  const ringMat = new THREE.MeshStandardMaterial({ color: 0x682d43, metalness: 0.8, roughness: 0.3 });
  const rings = [2.2, 2.9].map((r, i) => {
    const m = new THREE.Mesh(new THREE.TorusGeometry(r, 0.03, 16, 160), ringMat);
    m.rotation.set(1.2 - i * 0.7, i * 0.6, 0);
    rig.add(m);
    return m;
  });
  const N = 30;
  const shards = new THREE.InstancedMesh(new THREE.OctahedronGeometry(0.11), new THREE.MeshPhysicalMaterial({ color: 0xf3e8dc, metalness: 0.9, roughness: 0.15 }), N);
  const seeds = Array.from({ length: N }, () => ({ r: 2.4 + Math.random() * 1.4, a: Math.random() * 6.28, s: 0.15 + Math.random() * 0.35, y: (Math.random() - 0.5) * 3, k: 0.6 + Math.random() * 1.2 }));
  rig.add(shards);
  const dummy = new THREE.Object3D();

  /* comet trail: shrinking diamonds that follow the star's path */
  const T = 46;
  const trail = new THREE.InstancedMesh(new THREE.OctahedronGeometry(1), new THREE.MeshBasicMaterial({ color: 0xc58c91, transparent: true, opacity: 0.8 }), T);
  scene.add(trail);
  const hist = Array.from({ length: T }, () => new THREE.Vector3(0, 0, -1));

  /* waypoints: [section, x (0-1), y (0-1), scale, tint] */
  const stops = [
    [".hero", 0.76, 0.5, 1, 0xc58c91], [".manifesto", 0.05, 0.5, 0.5, 0xf3e8dc],
    [".fx", 0.93, 0.5, 0.34, 0xc58c91], [".hw", 0.92, 0.45, 0.5, 0xf3e8dc],
    [".ix", 0.06, 0.5, 0.45, 0xc58c91], [".pricing", 0.93, 0.5, 0.34, 0x682d43],
    [".stand", 0.22, 0.22, 0.6, 0xf3e8dc], [".reseller", 0.92, 0.5, 0.5, 0xc58c91],
    [".faq", 0.07, 0.5, 0.45, 0xc58c91], [".footer", 0.5, 0.3, 1.1, 0xf3e8dc],
  ];
  let anchors = [], W = 1, H = 1, hw = 1;
  function size() {
    W = innerWidth; H = innerHeight;
    renderer.setSize(W, H, false);
    cam.aspect = W / H;
    cam.updateProjectionMatrix();
    hw = 11 * Math.tan(THREE.MathUtils.degToRad(17.5)) * cam.aspect;
    const mob = W < 760;
    anchors = stops.map(([sel, fx, fy, sc, c]) => {
      const el = $(sel);
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return { y: r.top + scrollY + r.height / 2, fx: mob ? (fx < 0.5 ? 0.1 : 0.9) : fx, fy, sc: mob ? sc * 0.5 : sc, c: new THREE.Color(c) };
    }).filter(Boolean);
  }
  addEventListener("resize", size);
  addEventListener("load", () => setTimeout(size, 300));
  size();

  const m = { x: 0, tx: 0 };
  addEventListener("pointermove", (e) => { m.tx = (e.clientX / innerWidth - 0.5) * 2; });
  const cur = { x: 0, y: 0, s: 1 }, tint = new THREE.Color(0xc58c91);
  let spin = 0, last = scrollY, tick = 0;
  const clock = new THREE.Clock();
  const hh = 11 * Math.tan(THREE.MathUtils.degToRad(17.5));

  function frame() {
    const t = reduce ? 0 : clock.getElapsedTime();
    const mid = scrollY + H / 2;
    let a = anchors[0], b = anchors[0], k = 0;
    for (let i = 0; i < anchors.length - 1; i++) {
      if (mid >= anchors[i].y && mid <= anchors[i + 1].y) { a = anchors[i]; b = anchors[i + 1]; k = (mid - a.y) / (b.y - a.y); break; }
      if (mid > anchors[i + 1].y) a = b = anchors[i + 1];
    }
    const e = k * k * (3 - 2 * k);
    const fx = a.fx + (b.fx - a.fx) * e, fy = a.fy + (b.fy - a.fy) * e + Math.sin(t * 0.9) * 0.012;
    const sc = a.sc + (b.sc - a.sc) * e;
    const ease = reduce ? 1 : 0.07;
    cur.x += ((fx - 0.5) * 2 * hw - cur.x) * ease;
    cur.y += ((0.5 - fy) * 2 * hh - cur.y) * ease;
    cur.s += (sc * 0.78 - cur.s) * ease;
    rig.position.set(cur.x, cur.y, 0);
    rig.scale.setScalar(cur.s);
    rig.rotation.z = Math.sin(Math.PI * k) * 1.1;
    tint.copy(a.c).lerp(b.c, e);
    starMat.color.lerp(tint, 0.08);
    spin += (scrollY - last) * 0.008;
    last = scrollY;
    m.x += (m.tx - m.x) * 0.06;
    star.rotation.y = t * 0.6 + m.x * 0.7 + spin;
    star.rotation.x = Math.sin(t * 0.5) * 0.25;
    rings[0].rotation.z = t * 0.35;
    rings[1].rotation.x = 0.5 + t * 0.25;
    seeds.forEach((s, i) => {
      const ang = s.a + t * s.s;
      dummy.position.set(Math.cos(ang) * s.r, s.y + Math.sin(t * s.k + i) * 0.2, Math.sin(ang) * s.r);
      dummy.rotation.set(t * s.k, t * 0.7 + i, 0);
      dummy.updateMatrix();
      shards.setMatrixAt(i, dummy.matrix);
    });
    shards.instanceMatrix.needsUpdate = true;
    if (tick++ % 2 === 0) { for (let i = T - 1; i > 0; i--) hist[i].copy(hist[i - 1]); hist[0].set(cur.x, cur.y, -0.6); }
    hist.forEach((p, i) => {
      dummy.position.copy(p);
      dummy.rotation.set(t + i, i * 0.4, 0);
      dummy.scale.setScalar((1 - i / T) * 0.13 * (0.4 + cur.s));
      dummy.updateMatrix();
      trail.setMatrixAt(i, dummy.matrix);
    });
    dummy.scale.setScalar(1);
    trail.instanceMatrix.needsUpdate = true;
    renderer.render(scene, cam);
  }
  if (reduce) { frame(); addEventListener("scroll", () => frame(), { passive: true }); return; }
  (function loop() { requestAnimationFrame(loop); frame(); })();
})();

/* ---------- Hero headline: layered 3D type that follows the cursor ---------- */
const heroEl = $(".hero");
if (heroEl && !reduce) heroEl.addEventListener("pointermove", (e) => {
  const r = heroEl.getBoundingClientRect();
  heroEl.style.setProperty("--tx", ((e.clientX - r.left) / r.width - 0.5).toFixed(3));
  heroEl.style.setProperty("--ty", ((e.clientY - r.top) / r.height - 0.5).toFixed(3));
});

/* ---------- 2 & 3. Scroll-driven depth ---------- */
const cards = $$(".plan");
const para = [
  [".stand-halo", 0.08], [".stand-podium", -0.05], [".partner-art", 0.1],
  [".faq-art", 0.12], [".review-orbit", -0.08], [".contact-orbit", 0.1],
].map(([s, d]) => [$(s), d]).filter(([el]) => el);
const marquee = $(".marquee");
const giant = $(".footer__giant");
const footer = $(".footer");

const bar = document.createElement("div");
bar.className = "scroll-prog";
bar.setAttribute("aria-hidden", "true");
document.body.append(bar);

const glow = $(".plan--hero");
if (glow) glow.insertAdjacentHTML("afterbegin", '<i class="plan-glow" aria-hidden="true"></i>');

let lastY = scrollY, skew = 0, queued = false;
function update() {
  queued = false;
  const vh = innerHeight;
  const max = document.documentElement.scrollHeight - vh;
  bar.style.transform = `scaleX(${max > 0 ? scrollY / max : 0})`;
  if (!reduce) {
    cards.forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.bottom < -100 || r.top > vh + 100) return;
      const c = clamp((r.top + r.height / 2 - vh / 2) / (vh / 2), -1, 1);
      el.style.rotate = `1 0 0 ${(c * 14).toFixed(2)}deg`;
      el.style.translate = `0 0 ${(-Math.abs(c) * 60).toFixed(1)}px`;
    });
    para.forEach(([el, d]) => {
      const r = el.parentElement.getBoundingClientRect();
      el.style.translate = `0 ${((r.top + r.height / 2 - vh / 2) * d).toFixed(1)}px`;
    });
    if (giant && footer) {
      const p = clamp((vh - footer.getBoundingClientRect().top) / (vh * 0.6), 0, 1);
      giant.style.rotate = `1 0 0 ${((1 - p) * 55).toFixed(1)}deg`;
    }
  }
}
addEventListener("scroll", () => { if (!queued) { queued = true; requestAnimationFrame(update); } }, { passive: true });
addEventListener("resize", update);
update();

if (marquee && !reduce) {
  (function loop() {
    skew += (clamp((scrollY - lastY) * -0.35, -9, 9) - skew) * 0.12;
    lastY = scrollY;
    marquee.style.transform = `skewX(${skew.toFixed(2)}deg)`;
    requestAnimationFrame(loop);
  })();
}

/* ---------- Click burst ---------- */
addEventListener("pointerdown", (e) => {
  if (reduce) return;
  for (let i = 0; i < 10; i++) {
    const s = document.createElement("span");
    s.className = "burst";
    s.textContent = i % 3 ? "✦" : "★";
    s.style.left = e.clientX + "px";
    s.style.top = e.clientY + "px";
    document.body.append(s);
    const a = Math.random() * 6.28, d = 40 + Math.random() * 70, z = (Math.random() - 0.5) * 300;
    s.animate([
      { transform: "perspective(600px) translate3d(-50%,-50%,0) scale(.4)", opacity: 1 },
      { transform: `perspective(600px) translate3d(calc(-50% + ${Math.cos(a) * d}px),calc(-50% + ${Math.sin(a) * d}px),${z}px) rotate(${Math.random() * 360}deg) scale(1.1)`, opacity: 0 },
    ], { duration: 800, easing: "cubic-bezier(.16,1,.3,1)" }).onfinish = () => s.remove();
  }
});

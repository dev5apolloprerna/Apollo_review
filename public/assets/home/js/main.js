/* ==========================================================
   Apollo Review — interactions (vanilla JS, no dependencies)
   ========================================================== */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const fine = matchMedia("(hover: hover)").matches;

  /* ---------- Loader ---------- */
  document.body.classList.add("is-loading");
  const finishLoad = () => {
    $("#loader")?.classList.add("is-done");
    document.body.classList.remove("is-loading");
    document.body.classList.add("is-ready");
    document.dispatchEvent(new Event("apollo:ready"));
  };
  let finished = false; const ready = () => { if(!finished){ finished = true; finishLoad(); } };
  addEventListener("DOMContentLoaded", () => setTimeout(ready, reduce ? 0 : 350));
  setTimeout(ready, 1200);

  /* ---------- Nav: hide on scroll down, show on up ---------- */
  const nav = $("#nav");
  let lastY = 0;
  addEventListener("scroll", () => {
    const y = scrollY;
    nav.classList.toggle("is-scrolled", y > 40);
    nav.classList.toggle("is-hidden", y > lastY && y > 400 && !nav.classList.contains("is-open"));
    lastY = y;
  }, { passive: true });
  $("#burger").addEventListener("click", () => nav.classList.toggle("is-open"));
  $$("#navLinks a").forEach((a) => a.addEventListener("click", () => nav.classList.remove("is-open")));

  /* ---------- Custom cursor ---------- */
  const cursor = $("#cursor");
  if (fine && cursor && !reduce) {
    let cx = 0, cy = 0, tx = 0, ty = 0;
    addEventListener("pointermove", (e) => { tx = e.clientX; ty = e.clientY; });
    (function loop() { cx += (tx - cx) * 0.2; cy += (ty - cy) * 0.2; cursor.style.transform = `translate(${cx}px,${cy}px)`; requestAnimationFrame(loop); })();
    $$("a, button, summary, [data-tilt]").forEach((el) => {
      el.addEventListener("pointerenter", () => cursor.classList.add("is-hover"));
      el.addEventListener("pointerleave", () => cursor.classList.remove("is-hover"));
    });
  }

  /* ---------- Magnetic buttons ---------- */
  if (fine && !reduce) $$(".btn--magnet").forEach((b) => {
    b.addEventListener("pointermove", (e) => {
      const r = b.getBoundingClientRect();
      b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * 0.25}px,${(e.clientY - r.top - r.height / 2) * 0.35}px)`;
    });
    b.addEventListener("pointerleave", () => (b.style.transform = ""));
  });

  /* ---------- 3D tilt + spotlight ---------- */
  if (fine && !reduce) $$("[data-tilt]").forEach((el) => {
    el.addEventListener("pointermove", (e) => {
      const r = el.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      el.style.setProperty("--mx", `${x * 100}%`);
      el.style.setProperty("--my", `${y * 100}%`);
      const base = "";
      el.style.transform = `${base}perspective(900px) rotateX(${(0.5 - y) * 8}deg) rotateY(${(x - 0.5) * 10}deg)`;
    });
    el.addEventListener("pointerleave", () => {
      el.style.transition = "transform .7s cubic-bezier(.16,1,.3,1)";
      el.style.transform = "";
      setTimeout(() => (el.style.transition = ""), 700);
    });
  });

  /* ---------- Reveal on scroll ---------- */
  const io = new IntersectionObserver((entries) => entries.forEach((e) => {
    if (e.isIntersecting) { e.target.classList.add("is-in"); io.unobserve(e.target); }
  }), { threshold: 0.2 });
  $$(".reveal, .tile, .plan").forEach((el) => io.observe(el));
  // hero reveals wait for loader
  document.addEventListener("apollo:ready", () => $$(".hero .reveal").forEach((el, i) => setTimeout(() => el.classList.add("is-in"), 700 + i * 150)));

  /* ---------- Word-by-word light-up on scroll ---------- */
  $$(".split").forEach((el) => {
    const walk = (node) => [...node.childNodes].forEach((n) => {
      if (n.nodeType === 3) {
        const frag = document.createDocumentFragment();
        n.textContent.split(/(\s+)/).forEach((w) => {
          if (!w.trim()) return frag.append(w);
          const s = document.createElement("span"); s.className = "w"; s.textContent = w; frag.append(s);
        });
        n.replaceWith(frag);
      } else if (n.nodeType === 1 && n.tagName !== "BR") walk(n);
    });
    walk(el);
  });
  const lightWords = () => $$(".split").forEach((el) => {
    const r = el.getBoundingClientRect();
    const words = $$(".w", el);
    const p = Math.min(Math.max((innerHeight * 0.85 - r.top) / (r.height + innerHeight * 0.35), 0), 1);
    const n = Math.round(p * words.length);
    words.forEach((w, i) => w.classList.toggle("is-lit", i < n));
  });

  /* ---------- Horizontal "How it works" ---------- */
  const how = $("#how"), track = $("#howTrack"), bar = $("#howBar");
  const horizontal = () => { return; // v8: handled in v8.js
    
  };
  const stage = $(".hero-stage"), world = $("#stageWorld");
  if (fine && !reduce && stage && world) {
    stage.addEventListener("pointermove", e => {
      const r = stage.getBoundingClientRect();
      world.style.setProperty("--rx", `${(0.5-(e.clientY-r.top)/r.height)*12}deg`);
      world.style.setProperty("--ry", `${((e.clientX-r.left)/r.width-0.5)*18}deg`);
    });
    stage.addEventListener("pointerleave", () => {world.style.setProperty("--rx", "0deg");world.style.setProperty("--ry", "0deg");});
  }
  const icons = ["✦","▤","☷","✎","文","▦","◉","▧","↗","▥","⟳","▣","◇"];
  $$(".tile__icon").forEach((el,i)=>el.textContent=icons[i]);
  const qrMini = $(".mini-qr");
  if(qrMini) for(let y=0;y<15;y++) for(let x=0;x<15;x++) {
    const cell=document.createElement("i");
    const finder=[[0,0],[10,0],[0,10]].find(([a,b])=>x>=a&&x<a+5&&y>=b&&y<b+5);
    const on=finder ? (x-finder[0]===0||x-finder[0]===4||y-finder[1]===0||y-finder[1]===4||(x-finder[0]===2&&y-finder[1]===2)) : (x*17+y*13+x*y)%7<3;
    if(on) cell.className="on"; qrMini.append(cell);
  }

  /* ---------- QR pixels assemble when visible ---------- */
  const qr = $("#qr");
  if (qr) {
    const N = 21; let s = 3;
    const rnd = () => ((s = (s * 9301 + 49297) % 233280) / 233280);
    const isFinder = (x, y) => [[0, 0], [N - 7, 0], [0, N - 7]].some(([fx, fy]) => {
      const dx = x - fx, dy = y - fy;
      if (dx < 0 || dy < 0 || dx > 6 || dy > 6) return null;
      return dx === 0 || dy === 0 || dx === 6 || dy === 6 || (dx > 1 && dx < 5 && dy > 1 && dy < 5);
    }) ;
    const inFinder = (x, y) => [[0, 0], [N - 7, 0], [0, N - 7]].some(([fx, fy]) => x - fx >= -1 && y - fy >= -1 && x - fx <= 7 && y - fy <= 7);
    const cells = [];
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
      const i = document.createElement("i");
      const on = inFinder(x, y) ? isFinder(x, y) : rnd() > 0.5;
      if (on) cells.push(i);
      qr.append(i);
    }
    new IntersectionObserver(([e], o) => {
      if (!e.isIntersecting) return;
      cells.sort(() => Math.random() - 0.5).forEach((c, k) => setTimeout(() => c.classList.add("on"), reduce ? 0 : k * 6));
      o.disconnect();
    }, { threshold: 0.4 }).observe(qr);
  }

  /* ---------- Price count-up ---------- */
  const countIO = new IntersectionObserver((entries) => entries.forEach((e) => {
    if (!e.isIntersecting) return;
    const el = e.target, end = +el.dataset.count, t0 = performance.now(), dur = reduce ? 1 : 1400;
    const step = (t) => {
      const p = Math.min((t - t0) / dur, 1), v = Math.round(end * (1 - Math.pow(1 - p, 4)));
      el.textContent = v.toLocaleString("en-IN");
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
    countIO.unobserve(el);
  }), { threshold: 0.6 });
  $$("[data-count]").forEach((el) => countIO.observe(el));

  /* ---------- Demo card: stars + typed review ---------- */
  const starBtns = $$("#demoStars button");
  const setStars = (n) => starBtns.forEach((b, i) => b.classList.toggle("is-on", i < n));
  starBtns.forEach((b, i) => b.addEventListener("click", () => { setStars(i + 1); typeReview(i + 1); }));
  $$(".chip").forEach((c) => c.addEventListener("click", () => { $$(".chip").forEach((x) => x.classList.remove("is-on")); c.classList.add("is-on"); typeReview(); }));

  const drafts = {
    5: ["Came in for {s} and left genuinely impressed. The staff explained every step and nothing felt rushed. Would happily recommend.", "Really smooth {s} visit — on time, spotless clinic, and a doctor who actually listened. Thank you!"],
    4: ["Good experience with {s}. Friendly team and clear explanations; the wait was a little long but worth it."],
    3: ["{s} was okay. Treatment was fine, though the appointment ran late and I'd like clearer billing."],
    2: ["My {s} visit didn't go as hoped — long wait and I left with questions unanswered."],
    1: ["Disappointed with my {s} visit. I hope the clinic looks at scheduling and communication."],
  };
  let rating = 5, typing;
  const target = $("#typeTarget");
  function typeReview(n = rating) {
    rating = n;
    const service = ($(".chip.is-on")?.textContent || "my visit").toLowerCase();
    const pool = drafts[n];
    const text = pool[Math.floor(Math.random() * pool.length)].replace("{s}", service);
    clearInterval(typing);
    let i = 0; target.textContent = "";
    if (reduce) { target.textContent = text; return; }
    typing = setInterval(() => { target.textContent = text.slice(0, ++i); if (i >= text.length) clearInterval(typing); }, 22);
  }
  $("#regen").addEventListener("click", () => typeReview());
  new IntersectionObserver(([e], o) => { if (e.isIntersecting) { setStars(5); typeReview(5); o.disconnect(); } }, { threshold: 0.5 }).observe($(".ticket") || document.body);

  /* ---------- Industries: show emoji follow on hover (handled in CSS) ---------- */

  /* ---------- Scroll-driven updates ---------- */
  let ticking = false;
  const onScroll = () => {
    if (ticking) return; ticking = true;
    requestAnimationFrame(() => { lightWords(); horizontal(); ticking = false; });
  };
  addEventListener("scroll", onScroll, { passive: true });
  addEventListener("resize", onScroll);
  onScroll();
})();
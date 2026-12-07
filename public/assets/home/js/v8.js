/* ==========================================================
   Apollo Review v8 — interactions for redesigned sections
   1. Answer slips that follow the demo ticket
   2. "How it works" postcard trail (pinned, scroll-driven)
   3. Heading scribbles draw in on view
   4. Industries: live "open demo" link + name swap animation
   5. Price tags swing with the cursor
   6. Contact bubbles drift away from the cursor
   ========================================================== */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const fine = matchMedia("(hover: hover)").matches;
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

  /* ---------- 1. Answer slips ---------- */
  const words = { 1: "Disappointed", 2: "Could be better", 3: "It was okay", 4: "Really good", 5: "Loved it" };
  const pop = (el) => { if (!el) return; el.closest(".slip").classList.remove("pop"); void el.offsetWidth; el.closest(".slip").classList.add("pop"); };
  $$("#demoStars button").forEach((b, i) => b.addEventListener("click", () => {
    const n = i + 1;
    $("#slipStars").textContent = "★".repeat(n) + "☆".repeat(5 - n);
    $("#slipWord").textContent = words[n];
    pop($("#slipStars")); setTimeout(() => pop($("#slipWord")), 120);
  }));
  $$(".act .chip").forEach((c) => c.addEventListener("click", () => { $("#slipService").textContent = c.textContent; pop($("#slipService")); }));

  /* ---------- 2. Postcard trail ---------- */
  const trail = $("#how"), track = $("#howTrack"), bar = $("#howBar"), svg = $("#trailPath");
  const cards = $$(".pc", trail || document);
  let pathLen = 0;
  const desktop = () => innerWidth > 860;

  function buildPath() {
    if (!svg) return;
    const W = track.scrollWidth, H = track.offsetHeight;
    svg.setAttribute("viewBox", `0 0 ${W} ${H}`);
    svg.style.width = W + "px"; svg.style.height = H + "px";
    const tr = track.getBoundingClientRect();
    const pts = cards.map((c) => { const r = c.getBoundingClientRect(); return [r.left - tr.left + r.width / 2, r.top - tr.top + r.height * 0.18]; });
    if (!pts.length) return;
    let d = `M ${pts[0][0] - 160} ${pts[0][1] + 40}`;
    let prev = [pts[0][0] - 160, pts[0][1] + 40];
    pts.forEach((p, i) => {
      const mx = (prev[0] + p[0]) / 2, lift = i % 2 ? 90 : -70;
      d += ` C ${mx} ${prev[1] + lift}, ${mx} ${p[1] - lift}, ${p[0]} ${p[1]}`;
      prev = p;
    });
    $$("path", svg).forEach((p) => p.setAttribute("d", d));
    const ink = $("path.ink", svg);
    pathLen = ink.getTotalLength();
    ink.style.strokeDasharray = pathLen;
  }

  function runTrail() {
    if (!trail) return;
    if (!desktop()) {
      track.style.transform = "";
      cards.forEach((c) => { const r = c.getBoundingClientRect(); c.classList.toggle("is-on", r.top < innerHeight * 0.75 && r.bottom > innerHeight * 0.25); });
      return;
    }
    const max = trail.offsetHeight - innerHeight;
    const p = clamp(-trail.getBoundingClientRect().top / max, 0, 1);
    const dist = Math.max(0, track.scrollWidth - innerWidth);
    track.style.transform = `translate3d(${-p * dist}px,0,0)`;
    if (bar) bar.style.width = `${p * 100}%`;
    const ink = svg && $("path.ink", svg);
    if (ink) ink.style.strokeDashoffset = pathLen * (1 - clamp(p * 1.08, 0, 1));
    const mid = innerWidth / 2;
    let best = 0, bd = 1e9;
    cards.forEach((c, i) => { const r = c.getBoundingClientRect(); const dd = Math.abs(r.left + r.width / 2 - mid); if (dd < bd) { bd = dd; best = i; } });
    cards.forEach((c, i) => c.classList.toggle("is-on", i === best));
  }

  /* ---------- 3. Heading scribbles ---------- */
  const hio = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add("is-in"); hio.unobserve(e.target); } }), { threshold: 0.4 });
  const watchHeads = () => $$(".hd:not(.is-watched), .tag:not(.is-watched)").forEach((h) => { h.classList.add("is-watched"); hio.observe(h); });

  /* ---------- 4. Industries ---------- */
  function industries() {
    const now = $(".ix__now span"), go = $(".ix__go");
    if (!now || !go) return;
    new MutationObserver(() => {
      const chip = $$(".ix__chip").find((a) => $("span", a)?.textContent === now.textContent);
      if (chip) go.href = chip.href;
      const box = $(".ix__now"), t = performance.now();
      if (t - (box._t || 0) < 600) return;
      box._t = t; box.classList.remove("swap"); void box.offsetWidth; box.classList.add("swap");
    }).observe(now, { childList: true, characterData: true, subtree: true });
  }

  /* ---------- 5. Swinging price tags ---------- */
  if (fine && !reduce) $$(".plan").forEach((p) => {
    let lastX = null, sw = 0, raf = 0;
    const settle = () => { sw *= 0.9; p.style.setProperty("--sw", sw.toFixed(2) + "deg"); if (Math.abs(sw) > 0.05) raf = requestAnimationFrame(settle); else p.style.setProperty("--sw", "0deg"); };
    p.addEventListener("pointermove", (e) => {
      if (lastX !== null) sw = clamp(sw + (e.clientX - lastX) * 0.18, -7, 7);
      lastX = e.clientX;
      p.style.setProperty("--sw", sw.toFixed(2) + "deg");
      cancelAnimationFrame(raf);
    });
    p.addEventListener("pointerleave", () => { lastX = null; raf = requestAnimationFrame(settle); });
  });

  /* ---------- 6. Contact bubbles ---------- */
  const ask = $(".ask");
  if (ask && fine && !reduce) {
    const bubbles = $$(".ask__bubbles span", ask);
    ask.addEventListener("pointermove", (e) => {
      bubbles.forEach((b) => {
        const r = b.getBoundingClientRect();
        const dx = r.left + r.width / 2 - e.clientX, dy = r.top + r.height / 2 - e.clientY;
        const d = Math.hypot(dx, dy), f = Math.max(0, 1 - d / 260) * 40;
        b.style.translate = `${(dx / (d || 1)) * f}px ${(dy / (d || 1)) * f}px`;
      });
    });
    ask.addEventListener("pointerleave", () => bubbles.forEach((b) => (b.style.translate = "")));
  }

  /* ---------- deck fans out when visible ---------- */
  const partner = $(".partner");
  if (partner) new IntersectionObserver(([e]) => partner.classList.toggle("in-view", e.isIntersecting), { threshold: 0.35 }).observe(partner);

  /* ---------- boot ---------- */
  let q = false;
  const onScroll = () => { if (q) return; q = true; requestAnimationFrame(() => { runTrail(); q = false; }); };
  addEventListener("scroll", onScroll, { passive: true });
  addEventListener("resize", () => { buildPath(); runTrail(); });
  const boot = () => { buildPath(); runTrail(); watchHeads(); industries(); };
  if (document.readyState === "complete") boot(); else addEventListener("load", boot);
  setTimeout(watchHeads, 0);
  document.fonts?.ready.then(() => { buildPath(); runTrail(); });
})();

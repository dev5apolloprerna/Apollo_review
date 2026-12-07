/* Apollo Review v7 — rebuilt sections: How it works (3D drum), Features (3D block floor), Industries (3D sphere) */
(() => {
  const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  /* ===== 2. FEATURES — terrain of 3D blocks that rise toward the cursor ===== */
  const fx = $("#features");
  if (fx) {
    const names = $$(".tile h3", fx).map((h) => esc(h.textContent.trim()));
    const G = ["✦", "☷", "◫", "✎", "文", "▦", "◉", "▧", "↗", "▥", "⟳", "₹", "▣"];
    fx.className = "fx";
    fx.innerHTML = `<div class="fx__head"><p class="tag"><svg class="tag__star" viewBox="0 0 24 24"><path d="M12 1c.6 6.2 4.8 10.4 11 11-6.2.6-10.4 4.8-11 11-.6-6.2-4.8-10.4-11-11 6.2-.6 10.4-4.8 11-11z"/></svg>Features</p><h2 class="hd">Everything you need to collect <span class="s">genuine feedback.</span></h2><p>Move your cursor across the blocks — they rise to meet you.</p></div>
      <div class="fx__stage"><div class="fx__floor">${names.map((t, i) => `<div class="blk${i ? "" : " blk--xl"}"><div class="blk__top"><b>${G[i] || "✦"}</b><span>${t}</span></div></div>`).join("")}</div></div>`;
    const stage = $(".fx__stage", fx), blks = $$(".blk", fx), P = { x: 0, y: 0, on: false }, H = blks.map(() => 16);
    stage.addEventListener("pointermove", (e) => { P.x = e.clientX; P.y = e.clientY; P.on = true; });
    stage.addEventListener("pointerleave", () => (P.on = false));
    let seen = false;
    new IntersectionObserver(([e]) => (seen = e.isIntersecting)).observe(stage);
    if (!reduce) requestAnimationFrame(function f(t) {
      requestAnimationFrame(f);
      if (!seen) return;
      blks.forEach((b, i) => {
        let h = 16 + 8 * Math.sin(t * 0.0017 + i * 0.8);
        if (P.on) {
          const r = b.getBoundingClientRect();
          h += Math.max(0, 1 - Math.hypot(P.x - (r.left + r.width / 2), P.y - (r.top + r.height / 2)) / 240) * 60;
        }
        H[i] += (h - H[i]) * 0.14;
        b.style.setProperty("--h", H[i].toFixed(1) + "px");
        b.style.setProperty("--k", clamp((H[i] - 14) / 70, 0, 1).toFixed(2));
      });
    });
  }

  /* ===== 3. INDUSTRIES — steerable 3D sphere of links ===== */
  const ix = $(".industries");
  if (ix) {
    const links = $$("#indList a", ix), N = links.length;
    const fallback = ["✚", "✚", "♨", "☕", "▥", "✂", "▣", "⚙", "⚒", "⌘", "⌂", "▤", "◇", "✦"];
    // Icons come from the Industry records (data-icon); fall back to the design glyphs.
    const sym = links.map((a, i) => (a.dataset.icon || "").trim() || fallback[i % fallback.length]);
    const allUrl = ix.dataset.allUrl || "";
    const wrap = document.createElement("div");
    wrap.className = "ix__stage";
    wrap.innerHTML = '<i class="ix__ring r1"></i><i class="ix__ring r2"></i><i class="ix__core"></i>';
    links.forEach((a, i) => { a.className = "ix__chip"; a.insertAdjacentHTML("afterbegin", `<b>${esc(sym[i] || "✦")}</b>`); wrap.append(a); });
    ix.className = "ix";
    ix.innerHTML = '<div class="ix__text"><p class="tag tag--light"><svg class="tag__star" viewBox="0 0 24 24"><path d="M12 1c.6 6.2 4.8 10.4 11 11-6.2.6-10.4 4.8-11 11-.6-6.2-4.8-10.4-11-11 6.2-.6 10.4-4.8 11-11z"/></svg>Industries</p><h2 class="hd hd--light">Built for <span class="s">every kind</span> of business.</h2><p class="ix__now"><b></b><span></span></p><p class="ix__hint">Move over the sphere to steer it. Select an industry to see how Apollo Review works for it.</p><a class="ix__go" href="#">Explore this industry <i>↗</i></a>' + (allUrl ? `<a class="ix__all" href="${esc(allUrl)}">See all industries →</a>` : "") + '</div>';
    ix.append(wrap);
    const nowB = $(".ix__now b", ix), nowS = $(".ix__now span", ix);
    const pts = links.map((_, i) => { const y = 1 - ((i + 0.5) * 2) / N, r = Math.sqrt(1 - y * y), p = i * 2.39996; return [Math.cos(p) * r, y, Math.sin(p) * r]; });
    let ay = 0, ax = -0.25, vy = 0.004, vx = 0, hovI = -1, shown = -1, seen = false;
    const st = { x: 0.5, y: 0.5, on: false };
    wrap.addEventListener("pointermove", (e) => { const r = wrap.getBoundingClientRect(); st.x = (e.clientX - r.left) / r.width; st.y = (e.clientY - r.top) / r.height; st.on = true; });
    wrap.addEventListener("pointerleave", () => (st.on = false));
    links.forEach((a, i) => {
      ["pointerenter", "focus"].forEach((ev) => a.addEventListener(ev, () => (hovI = i)));
      ["pointerleave", "blur"].forEach((ev) => a.addEventListener(ev, () => (hovI = -1)));
    });
    const draw = () => {
      const R = wrap.clientWidth * 0.4;
      let tv = 0.004, tx = 0;
      if (st.on) { tv = (st.x - 0.5) * 0.03; tx = (st.y - 0.5) * 0.02; }
      if (hovI >= 0) { tv = 0; tx = 0; }
      vy += (tv - vy) * 0.05; vx += (tx - vx) * 0.05;
      if (!reduce) { ay += vy; ax = clamp(ax + vx, -0.9, 0.9); }
      let best = 0, bz = -2;
      pts.forEach(([x, y, z], i) => {
        const x1 = x * Math.cos(ay) + z * Math.sin(ay), z1 = -x * Math.sin(ay) + z * Math.cos(ay);
        const y1 = y * Math.cos(ax) - z1 * Math.sin(ax), z2 = y * Math.sin(ax) + z1 * Math.cos(ax);
        const f = (z2 + 1) / 2, a = links[i];
        a.style.transform = `translate(-50%,-50%) translate3d(${(x1 * R).toFixed(1)}px,${(y1 * R).toFixed(1)}px,0) scale(${(0.6 + 0.5 * f).toFixed(3)})`;
        a.style.opacity = (0.18 + 0.82 * f).toFixed(2);
        a.style.zIndex = Math.round(z2 * 100 + 100);
        a.style.pointerEvents = z2 < -0.25 ? "none" : "auto";
        a.classList.toggle("is-front", z2 > 0.78);
        if (z2 > bz) { bz = z2; best = i; }
      });
      const show = hovI >= 0 ? hovI : best;
      if (show !== shown) { shown = show; nowB.textContent = sym[show] || "✦"; nowS.textContent = $("span", links[show]).textContent; }
    };
    new IntersectionObserver(([e]) => (seen = e.isIntersecting)).observe(wrap);
    if (reduce) draw(); else (function loop() { requestAnimationFrame(loop); if (seen) draw(); })();
    addEventListener("resize", draw);
  }
})();

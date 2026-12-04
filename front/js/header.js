/* ==========================================================
   Apollo Review — Header v9 (load after v8.js)
   Builds the pill rail + ink, text roll, scroll-spy active state, progress line.
   No HTML changes needed.
   ========================================================== */
(() => {
  const nav = document.getElementById("nav");
  const links = document.getElementById("navLinks");
  if (!nav || !links) return;

  // 1. Move page links (everything except Login + CTA) into a rail
  const rail = document.createElement("div");
  rail.className = "nav__rail";
  const ink = document.createElement("span");
  ink.className = "nav__ink";
  rail.append(ink);
  const pageLinks = [...links.querySelectorAll("a")].filter((a) => !a.classList.contains("nav__login") && !a.classList.contains("btn"));
  links.prepend(rail);
  pageLinks.forEach((a, i) => {
    const t = a.textContent.trim();
    a.innerHTML = `<span class="nav__roll"><span>${t}</span><span aria-hidden="true">${t}</span></span>`;
    a.style.setProperty("--i", i);
    rail.append(a);
  });

  // 2. Ink pill
  let active = null;
  const moveInk = (a) => {
    if (!a || innerWidth <= 960) { ink.classList.remove("is-on"); pageLinks.forEach((l) => l.classList.remove("is-hot")); return; }
    ink.style.width = a.offsetWidth + "px";
    ink.style.transform = `translateX(${a.offsetLeft}px)`;
    ink.classList.add("is-on");
    pageLinks.forEach((l) => l.classList.toggle("is-hot", l === a));
  };
  pageLinks.forEach((a) => {
    a.addEventListener("pointerenter", () => moveInk(a));
    a.addEventListener("focus", () => moveInk(a));
  });
  rail.addEventListener("pointerleave", () => moveInk(active));

  // 3. Scroll-spy: which section is under the header?
  const map = pageLinks
    .map((a) => { const h = a.getAttribute("href"); return h && h.startsWith("#") ? [a, h === "#top" ? document.body : document.querySelector(h)] : null; })
    .filter((x) => x && x[1]);
  const setActive = (a) => {
    if (a === active) return;
    active = a;
    pageLinks.forEach((l) => { l.classList.toggle("is-active", l === a); l.toggleAttribute("aria-current", l === a); });
    if (!rail.matches(":hover")) moveInk(a);
  };

  // 4. Progress line
  const bar = document.createElement("span");
  bar.className = "nav__progress";
  nav.append(bar);

  let q = false;
  const onScroll = () => {
    if (q) return; q = true;
    requestAnimationFrame(() => {
      q = false;
      const line = innerHeight * 0.35;
      let current = map[0] ? map[0][0] : null;
      map.forEach(([a, sec]) => { if (sec !== document.body && sec.getBoundingClientRect().top <= line) current = a; });
      // past the last mapped section's bottom (e.g. FAQ / footer) keep last one only while inside it
      setActive(current);
      const max = document.documentElement.scrollHeight - innerHeight;
      bar.style.transform = `scaleX(${max > 0 ? scrollY / max : 0})`;
    });
  };
  addEventListener("scroll", onScroll, { passive: true });
  addEventListener("resize", () => { moveInk(active); onScroll(); });
  addEventListener("load", onScroll);
  document.fonts?.ready.then(() => moveInk(active));
  onScroll();
})();

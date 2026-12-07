/* ==========================================================
   Apollo Review — "Crossed ribbons" marquee (load after header.js)
   Builds a second ribbon from the existing track, adds the centre
   badge, and runs both tapes in opposite directions. Scrolling
   speeds them up for a moment. Touches only .marquee.
   ========================================================== */
(() => {
  const mq = document.querySelector(".marquee");
  const trackA = mq && mq.querySelector(".marquee__track");
  if (!trackA) return;
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;

  mq.classList.add("mq");
  const ribbonA = document.createElement("div");
  ribbonA.className = "mq__ribbon mq__ribbon--a";
  trackA.replaceWith(ribbonA);
  ribbonA.append(trackA);

  const ribbonB = document.createElement("div");
  ribbonB.className = "mq__ribbon mq__ribbon--b";
  const trackB = trackA.cloneNode(true);
  // shift the second tape's word order so the two never line up
  const kids = [...trackB.children];
  kids.slice(0, 6).forEach((k) => trackB.append(k));
  ribbonB.append(trackB);
  mq.append(ribbonB);

  mq.insertAdjacentHTML("beforeend",
    '<div class="mq__badge" aria-hidden="true"><svg viewBox="0 0 100 100"><defs><path id="mqRing" d="M50 50 m-38 0 a38 38 0 1 1 76 0 a38 38 0 1 1 -76 0"/></defs>' +
    '<text><textPath href="#mqRing">FOR EVERY BUSINESS · FOR EVERY BUSINESS ·</textPath></text></svg><b>✦</b></div>');

  // motion: each track holds its list twice, so loop over half its width
  let xA = 0, xB = 0, boost = 0, lastY = scrollY, paused = null;
  [ribbonA, ribbonB].forEach((r) => {
    r.addEventListener("pointerover", (e) => { if (e.target.tagName === "SPAN") paused = r; });
    r.addEventListener("pointerleave", () => (paused = null));
  });

  function loop() {
    const dy = Math.abs(scrollY - lastY);
    lastY = scrollY;
    boost += (Math.min(dy * 0.25, 8) - boost) * 0.08;
    const speed = reduce ? 0 : 0.55 + boost;
    const halfA = trackA.scrollWidth / 2, halfB = trackB.scrollWidth / 2;
    if (paused !== ribbonA) xA = (xA - speed) % halfA;
    if (paused !== ribbonB) xB = (xB + speed) % halfB;
    trackA.style.transform = `translate3d(${xA}px,0,0)`;
    trackB.style.transform = `translate3d(${xB - halfB}px,0,0)`;
    requestAnimationFrame(loop);
  }
  loop();
})();

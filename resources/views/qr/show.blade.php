@extends('layouts.base', ['noindex' => true])
@section('title', $profile->name)

{{--
  Public, login-free, mobile-first review flow (opened from /<profile-slug>/reviews/<GUID>).
  1. Overall star rating (1–5★). 1–2★ = poor, 3★ = average, 4–5★ = good.
  2. Service / product the customer used (the business's Products & Services list; "Skip" allowed).
  3. The questions + answer options the business set up for that rating (Questions & Rating Flow),
     one at a time, in the published order.
  4. Choose your review — for EVERY rating:
        Option 1 — AI review, professional & concise
        Option 2 — AI review, professional & detailed
        Option 3 — Write my own review
     The chosen text is editable. AI off / failed → Options 1 and 2 are professional suggestions built from the answers.
  5. Finish:
        4–5★ → "Copy & Submit on Google Review": review copied to the clipboard + saved, Google review page opens
               in a NEW TAB, so the customer just pastes and taps Post.
        1–3★ → "Submit Review": saved in the database only (no Google button).
  No payment messaging is ever shown here.

  Rendering note: only the CURRENT follow-up question is rendered, keyed by its id, so its inputs are always
  bound to that question.

  DESIGN NOTE (plum & champagne redesign): only styling, markup classes and purely visual JS (rating mood
  overlay + thank-you fireworks, at the bottom of this file) were changed. Every Alpine binding, handler and the
  qrFlow() logic are exactly as before. "Copy Review" and "Write directly on Google" are hidden with CSS
  (.rv-hidden), not removed, so their logic is still in place.
--}}
@push('head')
<meta name="theme-color" content="#4A1D2F">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,500;1,9..144,700&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
<style>
    /* ================= Root palette ================= */
    .qr-page {
        --plum: #682D43;
        --plum-deep: #4A1D2F;
        --plum-soft: #7E3A55;
        --champ: #F3E8DC;
        --champ-dim: rgba(243,232,220, .62);
        --champ-line: rgba(243,232,220, .16);
        --rose: #C58C91;
        /* derived tints of the same palette */
        --ink: #2E1420;
        --ink-soft: #7A5E69;
        --paper: #FFFBF6;
        --blush: #FBF3EC;
        --rose-soft: rgba(197,140,145, .2);
        --line: #EBDDD1;
        --gold: #E2A65A;
        --brand: var(--plum);
        --ease-pop: cubic-bezier(.34,1.56,.64,1);
        font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif;
        color: var(--ink);
        -webkit-font-smoothing: antialiased;
    }
    .rv-hidden { display: none !important; }
    .rv-serif { font-family: 'Fraunces', Georgia, serif; letter-spacing: -.01em; }
    .qr-page button { -webkit-tap-highlight-color: transparent; touch-action: manipulation; }

    /* ================= Page shell (mobile first: full screen, no frame) ================= */
    .qr-bg { background: var(--plum-deep); min-height: 100vh; min-height: 100dvh; }
    .rv-shell { min-height: 100vh; min-height: 100dvh; }
    .rv-card { position: relative; background: var(--paper); overflow: clip; min-height: 100vh; min-height: 100dvh; transition: background .6s ease; }
    @media (min-width: 640px) {
        .qr-bg {
            background:
                radial-gradient(700px 500px at 15% 10%, rgba(197,140,145,.45), transparent 60%),
                radial-gradient(700px 600px at 90% 90%, rgba(126,58,85,.6), transparent 60%),
                linear-gradient(160deg, var(--plum) 0%, var(--plum-deep) 100%);
        }
        .rv-card { min-height: 0; border-radius: 34px; box-shadow: 0 50px 100px -30px rgba(0,0,0,.6), 0 0 0 8px rgba(243,232,220,.06); }
    }

    /* ================= Hero ================= */
    .qr-hero {
        position: relative; overflow: hidden; isolation: isolate; text-align: center; color: var(--champ);
        padding: 30px 22px 54px;
        background: linear-gradient(160deg, var(--plum) 0%, var(--plum-deep) 100%);
        transition: padding .5s ease;
    }
    .rv-aurora { position: absolute; inset: -30%; z-index: -2; filter: blur(38px); opacity: .85; }
    .rv-aurora i { position: absolute; border-radius: 50%; mix-blend-mode: screen; animation: rvDrift 14s ease-in-out infinite alternate; }
    .rv-aurora i:nth-child(1) { width: 55%; height: 55%; left: 5%; top: 10%; background: radial-gradient(circle, rgba(197,140,145,.75), transparent 70%); }
    .rv-aurora i:nth-child(2) { width: 50%; height: 50%; right: 0; top: 25%; background: radial-gradient(circle, rgba(126,58,85,.95), transparent 70%); animation-delay: -5s; }
    .rv-aurora i:nth-child(3) { width: 40%; height: 40%; left: 35%; bottom: 5%; background: radial-gradient(circle, rgba(243,232,220,.28), transparent 70%); animation-delay: -9s; }
    @keyframes rvDrift { 0% { transform: translate(0,0) scale(1) } 50% { transform: translate(8%, -6%) scale(1.12) } 100% { transform: translate(-6%, 6%) scale(.95) } }
    .qr-hero::before { /* champagne dust */
        content: ''; position: absolute; inset: 0; z-index: -1; opacity: .55;
        background-image: radial-gradient(var(--champ-line) 1px, transparent 1.5px); background-size: 16px 16px;
        mask-image: radial-gradient(ellipse at 50% 30%, #000 10%, transparent 70%);
        -webkit-mask-image: radial-gradient(ellipse at 50% 30%, #000 10%, transparent 70%);
    }
    .rv-spark { position: absolute; z-index: -1; color: var(--champ); opacity: .7; font-size: 10px; animation: rvTw 3s ease-in-out infinite; }
    .rv-spark.s1 { top: 18%; left: 10%; } .rv-spark.s2 { top: 30%; right: 12%; font-size: 14px; animation-delay: -1s; }
    .rv-spark.s3 { bottom: 34%; left: 18%; font-size: 8px; animation-delay: -2s; } .rv-spark.s4 { top: 12%; right: 30%; font-size: 7px; animation-delay: -1.5s; }
    @keyframes rvTw { 0%,100% { transform: scale(.6) rotate(0); opacity: .25 } 50% { transform: scale(1.2) rotate(90deg); opacity: .9 } }

    /* Logo: glowing frame that fits square, wide or tall logos without cropping */
    .rv-logo-wrap { position: relative; display: inline-block; padding: 4px; border-radius: 28px; transition: transform .5s ease; }
    .rv-logo-wrap::before { /* rotating champagne ring */
        content: ''; position: absolute; inset: 0; border-radius: inherit; z-index: 0;
        background: conic-gradient(from var(--rv-a, 0deg), var(--rose), var(--champ), var(--plum-soft), var(--rose));
        animation: rvRing 6s linear infinite;
    }
    @property --rv-a { syntax: '<angle>'; inherits: false; initial-value: 0deg; }
    @keyframes rvRing { to { --rv-a: 360deg; } }
    .rv-logo {
        position: relative; z-index: 1; display: flex; align-items: center; justify-content: center;
        min-width: 84px; max-width: 210px; height: 84px; padding: 10px 14px; border-radius: 24px; background: #fff;
        box-shadow: 0 20px 40px -18px rgba(0,0,0,.7);
        transition: height .45s ease, min-width .45s ease, padding .45s ease, border-radius .45s ease;
    }
    .rv-logo img { display: block; height: 100%; width: auto; max-width: 180px; object-fit: contain; }
    .rv-logo .rv-initial { font-family: 'Fraunces', Georgia, serif; font-size: 40px; font-weight: 700; line-height: 1; background: linear-gradient(135deg, var(--plum-soft), var(--plum-deep)); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .rv-logo:has(img) .rv-initial { display: none; }
    .rv-verified { position: absolute; z-index: 2; right: -8px; bottom: -8px; width: 28px; height: 28px; border-radius: 999px; display: grid; place-items: center; font-size: 13px; color: var(--plum-deep); background: linear-gradient(135deg, var(--champ), var(--rose)); box-shadow: 0 0 0 3px var(--plum-deep); }
    .rv-name { margin-top: 16px; font-family: 'Fraunces', Georgia, serif; font-weight: 700; font-size: clamp(22px, 6.6vw, 28px); line-height: 1.15; color: var(--champ); letter-spacing: -.01em; transition: font-size .45s ease, margin .45s ease; }
    .rv-meta { margin-top: 10px; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px; }
    .rv-city { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 999px; background: rgba(243,232,220,.08); border: 1px solid var(--champ-line); color: var(--champ-dim); font-size: 12.5px; }
    .rv-lang { display: inline-flex; gap: 2px; padding: 3px; border-radius: 999px; background: rgba(0,0,0,.22); border: 1px solid var(--champ-line); backdrop-filter: blur(6px); }
    .rv-lang button { border-radius: 999px; padding: 5px 12px; font-size: 12px; font-weight: 600; color: var(--champ-dim); transition: all .25s; }
    .rv-lang button.is-on { background: var(--champ); color: var(--plum-deep); box-shadow: 0 4px 12px -4px rgba(0,0,0,.5); }

    /* Compact header once the customer moves past the first screen (more room on phones) */
    .rv-compact .qr-hero { padding: 18px 18px 44px; }
    .rv-compact .rv-hero-in { display: flex; align-items: center; gap: 14px; text-align: left; }
    .rv-compact .rv-logo { height: 54px; min-width: 54px; padding: 6px 8px; border-radius: 16px; }
    .rv-compact .rv-logo img { max-width: 110px; }
    .rv-compact .rv-logo .rv-initial { font-size: 26px; }
    .rv-compact .rv-logo-wrap { padding: 3px; border-radius: 19px; flex-shrink: 0; }
    .rv-compact .rv-verified { width: 20px; height: 20px; font-size: 10px; right: -5px; bottom: -5px; }
    .rv-compact .rv-name { margin-top: 0; font-size: 19px; }
    .rv-compact .rv-meta { margin-top: 6px; justify-content: flex-start; }
    .rv-compact .rv-city { padding: 2px 9px; font-size: 11.5px; }
    .rv-compact .rv-lang button { padding: 3px 9px; font-size: 11px; }

    /* ================= Bottom sheet ================= */
    .rv-sheet { position: relative; z-index: 2; margin-top: -30px; border-radius: 30px 30px 0 0; background: var(--paper); padding: 22px 18px 8px; transition: background .6s ease; }
    .rv-sheet::before { content: ''; position: absolute; top: 9px; left: 50%; width: 40px; height: 4px; margin-left: -20px; border-radius: 9px; background: var(--line); }
    @media (min-width: 400px) { .rv-sheet { padding-left: 22px; padding-right: 22px; } }

    /* ================= Step switch: icons, the active one expands with its label ================= */
    .rv-steps { display: flex; gap: 6px; padding: 5px; margin-bottom: 22px; border-radius: 999px; background: var(--champ); }
    .rv-step { position: relative; flex: 1 1 0; min-width: 0; display: flex; align-items: center; justify-content: center; gap: 6px; height: 38px; border-radius: 999px; color: rgba(104,45,67,.5); transition: flex-grow .5s var(--ease-pop), background .4s, color .4s, box-shadow .4s; }
    .rv-step-ico { flex-shrink: 0; width: 26px; height: 26px; border-radius: 999px; display: grid; place-items: center; font-size: 13px; font-weight: 700; background: rgba(255,255,255,.7); transition: all .4s; }
    .rv-step-lbl { max-width: 0; overflow: hidden; white-space: nowrap; font-size: 12.5px; font-weight: 700; opacity: 0; transition: max-width .5s ease, opacity .3s; }
    .rv-step.is-done .rv-step-ico { background: var(--rose); color: #fff; }
    .rv-step.is-now { flex-grow: 2.6; background: linear-gradient(135deg, var(--plum-soft), var(--plum-deep)); color: var(--champ); box-shadow: 0 10px 20px -10px rgba(74,29,47,.9); }
    .rv-step.is-now .rv-step-ico { background: var(--champ); color: var(--plum-deep); }
    .rv-step.is-now .rv-step-lbl { max-width: 120px; opacity: 1; padding-right: 4px; }

    /* ================= Type ================= */
    .rv-h { font-family: 'Fraunces', Georgia, serif; font-weight: 700; color: var(--ink); letter-spacing: -.015em; }
    .rv-title { font-size: clamp(20px, 5.8vw, 24px); line-height: 1.22; }
    .rv-sub { color: var(--ink-soft); }
    .rv-eyebrow { display: inline-flex; align-items: center; gap: 7px; font-size: 11px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: var(--rose); }
    .rv-eyebrow::before { content: ''; width: 18px; height: 2px; border-radius: 2px; background: currentColor; }
    .rv-note { border-radius: 18px; background: var(--blush); border: 1px solid var(--line); color: var(--ink-soft); }
    .rv-err { color: #A33246; font-weight: 500; }
    .rv-ok { color: var(--plum-soft); }

    /* ================= Rating stage (colour + face follow the stars) ================= */
    .rv-stage { position: relative; overflow: hidden; isolation: isolate; border-radius: 30px; padding: 26px 14px 20px; text-align: center; background: linear-gradient(180deg, var(--blush), #fff); border: 1px solid var(--line); transition: background .6s ease, border-color .6s; }
    .rv-stage::before { content: ''; position: absolute; z-index: -1; width: 260px; height: 260px; left: 50%; top: -60px; margin-left: -130px; border-radius: 50%; background: radial-gradient(circle, rgba(197,140,145,.25), transparent 70%); transition: background .6s; animation: rvBreath 4s ease-in-out infinite; }
    @keyframes rvBreath { 0%,100% { transform: scale(1) } 50% { transform: scale(1.12) } }
    .rv-r1 .rv-stage, .rv-r2 .rv-stage { background: linear-gradient(180deg, #F3EAE6, #FBF8F6); border-color: #E3D6D2; }
    .rv-r1 .rv-stage::before, .rv-r2 .rv-stage::before { background: radial-gradient(circle, rgba(120,110,130,.18), transparent 70%); }
    .rv-r3 .rv-stage { background: linear-gradient(180deg, #F8EEDF, #FFFBF5); border-color: #EEDDC6; }
    .rv-r3 .rv-stage::before { background: radial-gradient(circle, rgba(226,166,90,.25), transparent 70%); }
    .rv-r4 .rv-stage, .rv-r5 .rv-stage { background: linear-gradient(180deg, #F8E1E3, #FFF6F2); border-color: #EBC9CC; }
    .rv-r4 .rv-stage::before, .rv-r5 .rv-stage::before { background: radial-gradient(circle, rgba(197,140,145,.55), transparent 70%); }
    .rv-mood-face { font-size: 68px; line-height: 1; display: inline-block; animation: rvBob 3s ease-in-out infinite; filter: drop-shadow(0 10px 12px rgba(74,29,47,.18)); }
    .rv-mood-face.bump { animation: rvBump .6s var(--ease-pop), rvBob 3s .6s ease-in-out infinite; }
    @keyframes rvBob { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-6px) } }
    @keyframes rvBump { 0% { transform: scale(.5) rotate(-15deg) } 100% { transform: scale(1) rotate(0) } }
    .rv-stars { display: flex; justify-content: center; align-items: flex-end; gap: clamp(2px, 1.6vw, 8px); margin-top: 18px; }
    /* smile-shaped arc */
    .rv-stars.rv-arc .rv-star:nth-of-type(1), .rv-stars.rv-arc .rv-star:nth-of-type(5) { margin-bottom: 18px; }
    .rv-stars.rv-arc .rv-star:nth-of-type(2), .rv-stars.rv-arc .rv-star:nth-of-type(4) { margin-bottom: 5px; }
    .rv-star { position: relative; padding: 3px; border-radius: 16px; transition: transform .25s var(--ease-pop); }
    .rv-star svg { width: clamp(42px, 13vw, 54px); height: clamp(42px, 13vw, 54px); fill: #EADDD2; stroke: rgba(104,45,67,.08); stroke-width: .6; transition: fill .2s, filter .25s; }
    .rv-star.is-lit svg { fill: url(#rvStarGrad); filter: drop-shadow(0 8px 10px rgba(126,58,85,.35)); animation: rvStarPop .5s var(--ease-pop); }
    @keyframes rvStarPop { 0% { transform: scale(.6) rotate(-20deg) } 60% { transform: scale(1.22) rotate(6deg) } 100% { transform: scale(1) rotate(0) } }
    @media (hover: hover) {
        .rv-stars:hover .rv-star svg { fill: #EADDD2; filter: none; }
        .rv-stars .rv-star:hover svg, .rv-stars .rv-star:has(~ .rv-star:hover) svg { fill: url(#rvStarGrad); filter: drop-shadow(0 8px 10px rgba(126,58,85,.3)); }
        .rv-star:hover { transform: translateY(-5px) scale(1.12); }
    }
    .rv-star:active { transform: scale(.86); }
    .rv-scale { display: flex; justify-content: space-between; margin: 14px 6px 0; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ink-soft); }
    .rv-score { display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 999px; background: var(--plum); color: var(--champ); font-weight: 700; font-size: 13px; animation: rvChipPop .45s var(--ease-pop); }
    .rv-emoji-row { display: flex; justify-content: space-between; gap: 4px; margin-top: 16px; }
    .rv-emoji { font-size: clamp(34px, 10vw, 44px); border-radius: 999px; padding: 6px; opacity: .5; filter: grayscale(.5); transition: transform .3s var(--ease-pop), opacity .2s, filter .2s, background .2s; }
    .rv-emoji:hover { opacity: 1; filter: none; transform: translateY(-4px) scale(1.12); }
    .rv-emoji.is-on { opacity: 1; filter: none; background: #fff; box-shadow: 0 0 0 3px var(--rose), 0 12px 20px -10px rgba(74,29,47,.5); transform: scale(1.15); }
    @keyframes rvTap { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-4px) } }

    /* ================= Service tiles (2 columns, also on phones) ================= */
    .rv-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .rv-svc {
        position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: flex-start; justify-content: space-between; gap: 14px;
        min-height: 108px; padding: 14px; border-radius: 22px; text-align: left; font-size: 14px; font-weight: 600; line-height: 1.25; color: var(--ink);
        background: #fff; border: 1.5px solid var(--line);
        transition: transform .35s var(--ease-pop), border-color .2s, box-shadow .3s, background .35s, color .35s;
    }
    .rv-svc:nth-child(4n+2) { background: linear-gradient(160deg, #fff, var(--blush)); }
    .rv-svc:active { transform: scale(.96); }
    @media (hover: hover) { .rv-svc:hover { border-color: var(--rose); transform: translateY(-3px); box-shadow: 0 16px 26px -18px rgba(104,45,67,.7); } }
    .rv-svc-ico { width: 40px; height: 40px; border-radius: 14px; display: grid; place-items: center; font-size: 19px; background: var(--champ); transition: all .35s; }
    .rv-svc::after { content: '→'; position: absolute; right: 14px; top: 16px; font-size: 15px; color: var(--rose); transition: transform .3s; }
    .rv-svc.is-on { color: var(--champ); border-color: transparent; background: linear-gradient(150deg, var(--plum-soft), var(--plum-deep)); box-shadow: 0 18px 30px -16px rgba(74,29,47,.95); animation: rvFlip .6s var(--ease-pop); }
    .rv-svc.is-on .rv-svc-ico { background: rgba(243,232,220,.15); box-shadow: inset 0 0 0 1px var(--champ-line); }
    .rv-svc.is-on::after { content: '✓'; color: var(--plum-deep); width: 24px; height: 24px; top: 12px; right: 12px; border-radius: 999px; display: grid; place-items: center; font-size: 12px; font-weight: 800; background: var(--champ); }
    @keyframes rvFlip { 0% { transform: perspective(600px) rotateY(0) } 50% { transform: perspective(600px) rotateY(-18deg) scale(1.03) } 100% { transform: perspective(600px) rotateY(0) } }

    /* ================= Single select ================= */
    .rv-tile {
        position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; gap: 12px; width: 100%;
        padding: 12px 14px 12px 12px; min-height: 60px; border-radius: 20px; text-align: left; font-size: 15px; font-weight: 500; color: var(--ink);
        background: #fff; border: 1.5px solid var(--line);
        transition: transform .3s var(--ease-pop), border-color .2s, box-shadow .3s, background .35s, color .35s;
    }
    @media (hover: hover) { .rv-tile:hover { border-color: var(--rose); transform: translateX(3px); } }
    .rv-tile:active { transform: scale(.98); }
    .rv-key { flex-shrink: 0; width: 34px; height: 34px; border-radius: 12px; display: grid; place-items: center; font-family: 'Fraunces', Georgia, serif; font-size: 15px; font-weight: 700; color: var(--plum); background: var(--champ); transition: all .35s var(--ease-pop); }
    .rv-radio { flex-shrink: 0; position: relative; width: 26px; height: 26px; border-radius: 999px; border: 2px solid var(--line); display: grid; place-items: center; transition: all .3s; }
    .rv-radio::after { content: '✓'; font-size: 13px; font-weight: 800; color: var(--plum-deep); transform: scale(0) rotate(-90deg); transition: transform .4s var(--ease-pop); }
    .rv-tile.is-on { color: var(--champ); border-color: transparent; background: linear-gradient(120deg, var(--plum-deep), var(--plum) 55%, var(--plum-soft)); box-shadow: 0 16px 30px -14px rgba(74,29,47,.9); transform: scale(1.02); }
    .rv-tile.is-on .rv-key { background: var(--champ); color: var(--plum-deep); transform: rotate(-10deg) scale(1.08); }
    .rv-tile.is-on .rv-radio { border-color: var(--champ); background: var(--champ); }
    .rv-tile.is-on .rv-radio::after { transform: scale(1) rotate(0); }
    .rv-tile.is-on .rv-radio::before { content: ''; position: absolute; inset: -2px; border-radius: 999px; border: 2px solid var(--champ); animation: rvRipple .8s ease-out forwards; }
    .rv-tile.is-on::before { content: ''; position: absolute; top: 0; bottom: 0; width: 40%; left: -50%; background: linear-gradient(100deg, transparent, rgba(243,232,220,.3), transparent); animation: rvSweep .9s ease-out forwards; }
    @keyframes rvRipple { from { transform: scale(1); opacity: .9 } to { transform: scale(2.6); opacity: 0 } }
    @keyframes rvSweep { to { left: 120%; } }

    /* ================= Multi select: chip cloud ================= */
    .rv-chips { display: flex; flex-wrap: wrap; gap: 9px; }
    .rv-chip {
        position: relative; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; user-select: none; max-width: 100%;
        padding: 9px 15px 9px 9px; border-radius: 999px; font-size: 14.5px; font-weight: 500; line-height: 1.25; color: var(--ink);
        background: #fff; border: 1.5px solid var(--line);
        transition: transform .3s var(--ease-pop), background .3s, color .3s, border-color .2s, box-shadow .3s;
        -webkit-tap-highlight-color: transparent;
    }
    @media (hover: hover) { .rv-chip:hover { border-color: var(--rose); transform: translateY(-2px); } }
    .rv-chip:active { transform: scale(.95); }
    .rv-chip input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
    .rv-chip:has(input:focus-visible) { outline: 3px solid var(--rose-soft); outline-offset: 2px; }
    .rv-chip-box { flex-shrink: 0; width: 26px; height: 26px; border-radius: 999px; display: grid; place-items: center; background: var(--champ); color: var(--plum); font-size: 15px; font-weight: 700; transition: all .4s var(--ease-pop); }
    .rv-chip-box::before { content: '+'; }
    .rv-chip.is-on { color: var(--champ); border-color: transparent; background: linear-gradient(135deg, var(--plum-soft), var(--plum-deep)); box-shadow: 0 12px 22px -12px rgba(74,29,47,.9), 0 0 0 3px var(--rose-soft); animation: rvChipPop .45s var(--ease-pop); }
    .rv-chip.is-on .rv-chip-box { background: var(--champ); color: var(--plum-deep); transform: rotate(360deg); }
    .rv-chip.is-on .rv-chip-box::before { content: '♥'; font-size: 12px; color: var(--plum); }
    @keyframes rvChipPop { 0% { transform: scale(.9) } 60% { transform: scale(1.07) } 100% { transform: scale(1) } }
    .rv-counter { display: inline-flex; align-items: center; gap: 4px; min-width: 42px; justify-content: center; padding: 4px 11px; border-radius: 999px; font-size: 12px; font-weight: 700; background: var(--champ); color: var(--plum); transition: all .3s; }
    .rv-counter.has { background: var(--plum); color: var(--champ); animation: rvChipPop .4s var(--ease-pop); }

    /* question progress */
    .rv-bar { position: relative; height: 10px; border-radius: 999px; background: var(--champ); }
    .rv-bar > div { position: relative; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--rose), var(--plum-soft), var(--plum)); transition: width .5s var(--ease-pop); }
    .rv-bar > div::after { content: '✦'; position: absolute; right: -7px; top: 50%; width: 20px; height: 20px; margin-top: -10px; border-radius: 999px; display: grid; place-items: center; font-size: 10px; color: var(--champ); background: var(--plum); box-shadow: 0 0 0 3px var(--paper), 0 4px 10px rgba(74,29,47,.4); }
    .rv-qcount { font-family: 'Fraunces', Georgia, serif; font-size: 14px; font-weight: 700; color: var(--plum); }

    /* inputs */
    .qr-page textarea, .qr-page input:not([type=checkbox]), .qr-page select { border-radius: 18px !important; border: 1.5px solid var(--line) !important; background: #fff; color: var(--ink); font-size: 16px !important; /* 16px stops iOS zoom */ }
    .qr-page textarea:focus, .qr-page input:focus, .qr-page select:focus { outline: none; border-color: var(--plum-soft) !important; box-shadow: 0 0 0 4px var(--rose-soft) !important; }
    .qr-page input[type=checkbox] { accent-color: var(--plum); }

    /* sticky action dock (thumb zone on phones) */
    .rv-dock { position: sticky; bottom: 0; z-index: 20; margin: 18px -18px 0; padding: 14px 18px calc(14px + env(safe-area-inset-bottom)); background: linear-gradient(180deg, rgba(255,251,246,0), var(--paper) 28%); }
    @media (min-width: 400px) { .rv-dock { margin-left: -22px; margin-right: -22px; padding-left: 22px; padding-right: 22px; } }

    /* ================= Buttons ================= */
    .qr-btn, .rv-btn {
        position: relative; overflow: hidden; color: var(--champ) !important; font-weight: 700; border-radius: 18px; min-height: 54px;
        background: linear-gradient(135deg, var(--plum-soft) 0%, var(--plum) 50%, var(--plum-deep) 100%);
        box-shadow: 0 16px 28px -14px rgba(74,29,47,.95), inset 0 1px 0 rgba(243,232,220,.22);
        transition: transform .2s, box-shadow .2s, filter .2s;
    }
    .qr-btn:hover { filter: brightness(1.08); }
    .qr-btn:active { transform: scale(.97); }
    .qr-btn::after { content: ''; position: absolute; top: 0; bottom: 0; width: 30%; left: -40%; background: linear-gradient(100deg, transparent, rgba(243,232,220,.28), transparent); animation: rvBtnShine 3.2s ease-in-out infinite; }
    @keyframes rvBtnShine { 0%, 55% { left: -40% } 100% { left: 130% } }
    .rv-ghost { min-height: 54px; border-radius: 18px; background: var(--champ); color: var(--plum) !important; font-weight: 700; transition: background .2s, transform .2s; }
    .rv-ghost:hover { background: #EBDCCD; }
    .rv-ghost:active { transform: scale(.97); }
    .rv-link { color: var(--plum-soft) !important; font-weight: 700; }

    /* ================= Choose your review ================= */
    .rv-skel { position: relative; overflow: hidden; border-radius: 24px; background: var(--blush); border: 1.5px dashed var(--line); }
    .rv-skel::after { content: ''; position: absolute; inset: 0; background: linear-gradient(100deg, transparent 20%, rgba(197,140,145,.25) 50%, transparent 80%); transform: translateX(-100%); animation: rvShine 1.4s ease-in-out infinite; }
    @keyframes rvShine { to { transform: translateX(100%); } }
    .rv-skel i { display: block; height: 9px; border-radius: 9px; background: #EBDDD0; margin: 0 18px 10px; }
    .rv-pen { display: inline-block; animation: rvWrite 1.2s ease-in-out infinite; }
    @keyframes rvWrite { 0%,100% { transform: translate(0,0) rotate(0) } 25% { transform: translate(4px,-2px) rotate(8deg) } 75% { transform: translate(-4px,2px) rotate(-8deg) } }

    .rv-review {
        position: relative; width: 100%; text-align: left; padding: 16px; border-radius: 24px;
        background: #fff; border: 1.5px solid var(--line);
        transition: transform .35s var(--ease-pop), border-color .2s, box-shadow .3s, background .3s;
    }
    .rv-review:active { transform: scale(.985); }
    .rv-review.is-on { border-color: var(--plum); background: linear-gradient(180deg, #FFF8F2, #FBEFEA); box-shadow: 0 20px 36px -20px rgba(74,29,47,.75), 0 0 0 4px var(--rose-soft); }
    .rv-review-head { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; font-size: 10.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--ink-soft); line-height: 1.3; }
    .rv-num { flex-shrink: 0; width: 32px; height: 32px; border-radius: 12px; display: grid; place-items: center; font-family: 'Fraunces', Georgia, serif; font-size: 15px; font-weight: 700; letter-spacing: 0; background: var(--champ); color: var(--plum); transition: all .35s var(--ease-pop); }
    .rv-review.is-on .rv-num { background: var(--plum); color: var(--champ); transform: rotate(-8deg) scale(1.08); }
    .rv-ai { margin-left: auto; flex-shrink: 0; display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 999px; font-size: 10px; letter-spacing: .06em; color: var(--champ); background: linear-gradient(110deg, var(--plum-deep), var(--plum-soft), var(--rose), var(--plum-soft), var(--plum-deep)); background-size: 250% 100%; animation: rvAi 4s linear infinite; }
    @keyframes rvAi { to { background-position: -250% 0; } }
    .rv-stamp { position: absolute; right: 14px; bottom: 12px; padding: 4px 10px; border: 2px solid var(--plum); border-radius: 8px; font-size: 10px; font-weight: 800; letter-spacing: .14em; color: var(--plum); text-transform: uppercase; transform: rotate(-8deg) scale(0); opacity: 0; transition: transform .45s var(--ease-pop), opacity .2s; background: rgba(255,251,246,.9); }
    .rv-review.is-on .rv-stamp { transform: rotate(-8deg) scale(1); opacity: 1; }
    .rv-review-text { font-size: 14.5px; line-height: 1.65; color: var(--ink); white-space: pre-line; padding-bottom: 6px; }
    .rv-review-text::before { content: '“'; font-family: 'Fraunces', Georgia, serif; font-size: 34px; line-height: 0; vertical-align: -12px; margin-right: 3px; color: var(--rose); }
    .rv-review.is-on .rv-review-text { padding-bottom: 22px; }
    .rv-own { border-style: dashed; border-color: var(--rose); background: repeating-linear-gradient(135deg, #fff 0 12px, #FDF6F0 12px 24px); }
    .rv-own.is-on { border-style: solid; }
    .rv-own .rv-review-text::before { content: none; }

    .rv-editor { border-radius: 24px; padding: 14px; background: var(--blush); border: 1px solid var(--line); }

    .rv-google-card { position: relative; overflow: hidden; border-radius: 26px; padding: 16px; color: var(--champ); background: linear-gradient(150deg, var(--plum) 0%, var(--plum-deep) 100%); box-shadow: 0 22px 40px -22px rgba(74,29,47,.95); }
    .rv-google-card::before { content: ''; position: absolute; right: -50px; top: -50px; width: 160px; height: 160px; border-radius: 999px; background: radial-gradient(circle, rgba(197,140,145,.5), transparent 70%); }
    .rv-google-steps { position: relative; display: flex; align-items: flex-start; gap: 12px; font-size: 13px; line-height: 1.5; color: var(--champ-dim); }
    .rv-g { flex-shrink: 0; width: 36px; height: 36px; border-radius: 12px; display: grid; place-items: center; background: #fff; }
    .qr-google { position: relative; overflow: hidden; min-height: 56px; color: var(--plum-deep) !important; font-weight: 800; border-radius: 18px; background: linear-gradient(135deg, #FFF8F1, var(--champ)); box-shadow: 0 12px 24px -12px rgba(0,0,0,.6); transition: transform .2s, filter .2s; }
    .qr-google:active { transform: scale(.97); }
    .qr-google::after { content: ''; position: absolute; top: 0; bottom: 0; width: 30%; left: -40%; background: linear-gradient(100deg, transparent, rgba(197,140,145,.4), transparent); animation: rvBtnShine 2.8s ease-in-out infinite; }

    /* ================= Thank you: a sealed thank-you letter ================= */
    /* shared sheet colours for the two moods */
    .rv-at-thanks .rv-sheet { padding-top: 26px; }
    .rv-at-thanks.rv-happy .rv-card, .rv-at-thanks.rv-happy .rv-sheet { background: #3A1524; }
    .rv-at-thanks.rv-happy .rv-sheet::before { background: var(--champ-line); }
    .rv-at-thanks.rv-happy footer { border-color: var(--champ-line) !important; }
    .rv-at-thanks.rv-happy footer div { color: var(--champ-dim) !important; }
    .rv-at-thanks.rv-happy footer span { color: var(--champ) !important; }
    .rv-at-thanks.rv-calm .rv-card, .rv-at-thanks.rv-calm .rv-sheet { background: #F5ECE3; }

    .rv-thanks { position: relative; isolation: isolate; padding: 8px 0 12px; text-align: center; }
    /* happy: slow champagne light rays behind the envelope */
    .rv-rays { position: absolute; z-index: -1; left: 50%; top: 10px; width: 560px; height: 560px; margin-left: -280px; border-radius: 50%; pointer-events: none;
        background: repeating-conic-gradient(from 0deg, rgba(243,232,220,.10) 0deg 7deg, transparent 7deg 20deg);
        mask-image: radial-gradient(circle, #000 0%, transparent 62%); -webkit-mask-image: radial-gradient(circle, #000 0%, transparent 62%);
        animation: rvSpin 60s linear infinite, rvFadeIn 1.2s ease both; }
    .rv-glow { position: absolute; z-index: -1; left: 50%; top: 70px; width: 320px; height: 320px; margin-left: -160px; border-radius: 50%; pointer-events: none; background: radial-gradient(circle, rgba(197,140,145,.45), transparent 65%); animation: rvFadeIn 1.2s ease both; }
    .rv-calm .rv-rays { display: none; }
    .rv-calm .rv-glow { background: radial-gradient(circle, rgba(255,255,255,.9), transparent 65%); }
    @keyframes rvSpin { to { transform: rotate(360deg) } }
    @keyframes rvFadeIn { from { opacity: 0 } to { opacity: 1 } }

    /* envelope */
    .rv-env { position: relative; width: 100%; max-width: 340px; margin: 0 auto; padding-top: 28px; animation: rvEnvIn .8s cubic-bezier(.2,.8,.2,1) both; }
    @keyframes rvEnvIn { from { opacity: 0; transform: translateY(40px) scale(.92) } to { opacity: 1; transform: none } }
    .rv-env-back { position: absolute; left: 0; right: 0; bottom: 0; height: 150px; border-radius: 10px 10px 18px 18px; background: linear-gradient(180deg, #5A2238, #4A1D2F); z-index: 0; }
    .rv-calm .rv-env-back { background: linear-gradient(180deg, #D9C4B4, #CDB5A3); }
    .rv-env-flap { position: absolute; left: 0; right: 0; bottom: 150px; height: 96px; z-index: 0; transform-origin: 50% 100%;
        background: linear-gradient(0deg, #6A2A42, #7E3A55); clip-path: polygon(0 100%, 50% 0, 100% 100%);
        animation: rvFlap .7s .45s cubic-bezier(.5,0,.3,1) both; }
    .rv-calm .rv-env-flap { background: linear-gradient(0deg, #D3BCAA, #E4D2C3); }
    @keyframes rvFlap { from { transform: rotateX(180deg); } to { transform: rotateX(0deg); } }
    .rv-env-front { position: absolute; left: 0; right: 0; bottom: 0; height: 132px; z-index: 3; border-radius: 0 0 18px 18px;
        background: linear-gradient(180deg, #7E3A55 0%, #682D43 100%);
        clip-path: polygon(0 0, 50% 58%, 100% 0, 100% 100%, 0 100%);
        box-shadow: inset 0 -10px 20px rgba(0,0,0,.15); }
    .rv-calm .rv-env-front { background: linear-gradient(180deg, #EBDCCD 0%, #DDC8B6 100%); }
    .rv-env-front::after { /* stitched edge */
        content: ''; position: absolute; left: 10px; right: 10px; bottom: 10px; height: 0; border-bottom: 1.5px dashed rgba(243,232,220,.35); }
    .rv-calm .rv-env-front::after { border-color: rgba(104,45,67,.25); }
    .rv-env-shadow { position: absolute; left: 8%; right: 8%; bottom: -16px; height: 24px; border-radius: 50%; background: radial-gradient(ellipse, rgba(0,0,0,.45), transparent 70%); z-index: -1; }
    .rv-calm .rv-env-shadow { background: radial-gradient(ellipse, rgba(74,29,47,.25), transparent 70%); }

    /* the letter that slides out */
    .rv-letter { position: relative; z-index: 2; margin: 0 14px; padding: 22px 20px 150px; text-align: left; border-radius: 6px;
        background: repeating-linear-gradient(180deg, transparent 0 31px, rgba(197,140,145,.14) 31px 32px) 0 58px / 100% 100% no-repeat, #FFFBF6;
        box-shadow: 0 1px 0 rgba(0,0,0,.04), 0 18px 30px -18px rgba(0,0,0,.5);
        animation: rvLetter 1s 1s cubic-bezier(.2,.9,.25,1.05) both; }
    @keyframes rvLetter { from { transform: translateY(150px); clip-path: inset(0 0 150px 0); } to { transform: translateY(0); clip-path: inset(0 0 0 0); } }
    .rv-letter::before { /* stationery inner frame */
        content: ''; position: absolute; inset: 8px; border: 1px solid rgba(197,140,145,.45); border-radius: 3px; pointer-events: none; }
    .rv-letter-in::before { content: ''; float: right; width: 78px; height: 92px; }
    .rv-letter-in { position: relative; opacity: 0; animation: rvRise .7s 1.7s ease both; }
    @keyframes rvRise { from { opacity: 0; transform: translateY(10px) } to { opacity: 1; transform: none } }
    .rv-letter-kicker { font-size: 10.5px; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; color: var(--rose); }
    .rv-letter-title { margin-top: 12px; padding-right: 6px; font-family: 'Fraunces', Georgia, serif; font-style: italic; font-weight: 500; font-size: clamp(22px, 6.6vw, 27px); line-height: 1.22; color: var(--plum-deep); letter-spacing: -.01em; }
    .rv-sign { margin-top: 18px; font-family: 'Fraunces', Georgia, serif; font-style: italic; font-size: 14px; color: var(--ink-soft); }
    .rv-sign b { display: block; margin-top: 2px; font-style: italic; font-weight: 700; font-size: 18px; color: var(--plum); }
    .rv-sign svg { display: block; margin-top: 4px; }
    .rv-sign path { stroke-dasharray: 220; stroke-dashoffset: 220; animation: rvInk 1.2s 2.2s ease forwards; }
    @keyframes rvInk { to { stroke-dashoffset: 0; } }

    /* postage stamp + postmark */
    .rv-stamp-post { position: absolute; z-index: 1; top: 14px; right: 14px; width: 63px; height: 72px; padding: 6px; transform: rotate(5deg);
        background: #FFFBF6; filter: drop-shadow(0 3px 4px rgba(74,29,47,.25));
        -webkit-mask: radial-gradient(circle 3px at 50% 50%, transparent 96%, #000) -4.5px -4.5px / 9px 9px, linear-gradient(#000 0 0) center / calc(100% - 9px) calc(100% - 9px) no-repeat;
        mask: radial-gradient(circle 3px at 50% 50%, transparent 96%, #000) -4.5px -4.5px / 9px 9px, linear-gradient(#000 0 0) center / calc(100% - 9px) calc(100% - 9px) no-repeat;
        animation: rvStampIn .5s 2s var(--ease-pop) both; }
    .rv-stamp-art { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; color: var(--champ);
        background: linear-gradient(160deg, var(--plum-soft), var(--plum-deep)); }
    .rv-calm .rv-stamp-art { background: linear-gradient(160deg, var(--rose), var(--plum-soft)); }
    .rv-stamp-art b { font-family: 'Fraunces', Georgia, serif; font-size: 22px; line-height: 1; }
    .rv-stamp-art small { font-size: 8px; font-weight: 700; letter-spacing: .14em; }
    @keyframes rvStampIn { from { opacity: 0; transform: rotate(-20deg) scale(1.8); } to { opacity: 1; transform: rotate(5deg) scale(1); } }
    .rv-postmark { position: absolute; z-index: 2; top: 54px; right: 40px; width: 58px; height: 58px; opacity: 0; animation: rvMark .35s 2.35s ease-out forwards; pointer-events: none; }
    .rv-postmark text { font-size: 9px; font-weight: 700; letter-spacing: 1.5px; fill: rgba(104,45,67,.55); font-family: 'DM Sans', sans-serif; }
    @keyframes rvMark { from { opacity: 0; transform: scale(1.4) rotate(-30deg); } to { opacity: 1; transform: scale(1) rotate(-12deg); } }

    /* wax seal on the envelope */
    .rv-seal { position: absolute; z-index: 4; left: 50%; bottom: 36px; width: 74px; height: 74px; margin-left: -37px; animation: rvSeal .55s .25s var(--ease-pop) both; filter: drop-shadow(0 6px 8px rgba(0,0,0,.35)); }
    .rv-seal svg { width: 100%; height: 100%; }
    .rv-seal span { position: absolute; inset: 0; display: grid; place-items: center; font-family: 'Fraunces', Georgia, serif; font-size: 26px; font-weight: 700; color: rgba(243,232,220,.92); text-shadow: 0 -1px 0 rgba(0,0,0,.35); }
    @keyframes rvSeal { from { opacity: 0; transform: scale(2.2) rotate(-25deg); } to { opacity: 1; transform: scale(1) rotate(0); } }

    .rv-thanks-body { animation: rvRise .8s 2.4s ease both; }
    .rv-copied { border-radius: 18px; text-align: left; }
    .rv-happy .rv-copied { background: rgba(243,232,220,.07); border: 1px solid var(--champ-line); color: var(--champ); }
    .rv-calm .rv-copied { background: #fff; border: 1px solid var(--line); color: var(--ink); }
    .rv-happy .rv-thanks .rv-sub { color: var(--champ-dim); }
    .rv-thanks-foot { margin-top: 26px; font-size: 12.5px; font-family: 'Fraunces', Georgia, serif; font-style: italic; animation: rvRise .8s 2.6s ease both; }
    .rv-happy .rv-thanks-foot { color: var(--champ-dim); }
    .rv-calm .rv-thanks-foot { color: var(--ink-soft); }

    /* ================= Effects layers (never block taps) ================= */
    #rv-fx, #rv-fx2 { position: fixed; inset: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 60; }
    .rv-pop { position: fixed; z-index: 65; pointer-events: none; font-size: 14px; will-change: transform, opacity; animation: rvPopOut .8s cubic-bezier(.15,.7,.3,1) forwards; }
    @keyframes rvPopOut { 0% { transform: translate(-50%,-50%) scale(.4); opacity: 1 } 100% { transform: translate(calc(-50% + var(--x)), calc(-50% + var(--y))) scale(1) rotate(var(--r)); opacity: 0 } }
    .rv-mood { position: fixed; inset: 0; z-index: 70; pointer-events: none; display: grid; place-items: center; overflow: hidden; }
    .rv-mood-bg { position: absolute; inset: 0; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); animation: rvFade 1.9s ease forwards; }
    .rv-mood.good .rv-mood-bg { background: radial-gradient(circle at 50% 50%, rgba(255,250,244,.98) 0%, rgba(243,232,220,.95) 35%, rgba(197,140,145,.8) 70%, rgba(104,45,67,.65)); }
    .rv-mood.mid .rv-mood-bg { background: radial-gradient(circle at 50% 50%, rgba(255,252,248,.98) 0%, rgba(255,250,240,.95) 40%, rgba(240,210,160,.7) 80%); }
    .rv-mood.low .rv-mood-bg { background: radial-gradient(circle at 50% 50%, rgba(255,252,248,.98) 0%, rgba(248,242,240,.95) 40%, rgba(170,150,165,.65) 85%); }
    .rv-mood-card { position: relative; text-align: center; padding: 0 24px; animation: rvMoodCard 1.9s var(--ease-pop) forwards; }
    .rv-mood-emoji { font-size: 104px; line-height: 1; display: inline-block; }
    .rv-mood.good .rv-mood-emoji { animation: rvJoy .9s ease-in-out 2; }
    .rv-mood.mid .rv-mood-emoji { animation: rvNod 1s ease-in-out 2; }
    .rv-mood.low .rv-mood-emoji { animation: rvSway 1.4s ease-in-out; }
    .rv-mood-text { margin-top: 14px; font-family: 'Fraunces', Georgia, serif; font-size: 26px; font-weight: 700; line-height: 1.2; color: var(--plum-deep); }
    .rv-mood-stars { margin-top: 8px; font-size: 20px; letter-spacing: 5px; color: var(--plum); }
    .rv-p { position: absolute; left: 50%; top: 50%; font-size: 22px; will-change: transform, opacity; }
    .rv-p.burst { animation: rvBurst 1.4s cubic-bezier(.15,.7,.3,1) forwards; }
    .rv-p.fall { top: -40px; animation: rvFall 1.8s ease-in forwards; }
    .rv-p.rise { top: auto; bottom: -40px; animation: rvUp 1.9s ease-out forwards; }
    @keyframes rvFade { 0% { opacity: 0 } 15% { opacity: 1 } 70% { opacity: 1 } 100% { opacity: 0 } }
    @keyframes rvMoodCard { 0% { opacity: 0; transform: scale(.4) } 18% { opacity: 1; transform: scale(1) } 72% { opacity: 1; transform: scale(1) } 100% { opacity: 0; transform: scale(.9) translateY(-20px) } }
    @keyframes rvJoy { 0%,100% { transform: rotate(0) scale(1) } 25% { transform: rotate(-12deg) scale(1.15) } 75% { transform: rotate(12deg) scale(1.15) } }
    @keyframes rvNod { 0%,100% { transform: translateY(0) } 50% { transform: translateY(8px) } }
    @keyframes rvSway { 0% { transform: rotate(0) } 30% { transform: rotate(-8deg) } 60% { transform: rotate(6deg) } 100% { transform: rotate(0) } }
    @keyframes rvBurst { 0% { transform: translate(-50%,-50%) scale(.3); opacity: 0 } 15% { opacity: 1 } 100% { transform: translate(calc(-50% + var(--x)), calc(-50% + var(--y))) scale(1.1) rotate(var(--r)); opacity: 0 } }
    @keyframes rvFall { 0% { transform: translateY(0) rotate(0); opacity: 0 } 15% { opacity: .9 } 100% { transform: translateY(110vh) rotate(var(--r)); opacity: 0 } }
    @keyframes rvUp { 0% { transform: translateY(0) scale(.6); opacity: 0 } 20% { opacity: .9 } 100% { transform: translateY(-110vh) scale(1.1); opacity: 0 } }

    .rv-enter { animation: rvSlideIn .5s cubic-bezier(.2,.8,.2,1) both; }
    @keyframes rvSlideIn { from { opacity: 0; transform: translateX(24px) } to { opacity: 1; transform: none } }

    @media (prefers-reduced-motion: reduce) {
        .qr-page *, .qr-page *::before, .qr-page *::after, .rv-mood * { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    }
</style>
@endpush
@section('body')
@php
    $config = [
        'startUrl' => route('qr.start', $campaign->public_id),
        'answersUrl' => route('qr.submit', [$campaign->public_id, '__S__']),
        'generateUrl' => route('qr.generate', [$campaign->public_id, '__S__']),
        'reviewUrl' => route('qr.review', [$campaign->public_id, '__S__']),
        'eventUrl' => route('qr.event', $campaign->public_id),
        'googleUrl' => $googleUrl,
        'aiAvailable' => $aiAvailable,
        'questions' => $questions,
        'items' => $items,
        'strings' => \App\View\QrStrings::all(),
        'languages' => $languages,
        'preview' => $preview ?? false,
         // 'defaultLang' => $profile->preferred_language ?: 'en',
        'defaultLang' => 'en',
        'thankYou' => $campaign->thank_you_message,
        'businessName' => $profile->name,
        'ownerName' => \App\Services\Ai\ReviewGenerator::ownerName($profile),
        'category' => $profile->category ?: ($profile->industry?->name ?? $profile->custom_industry),
        'city' => $profile->city,
        'previewReviewUrl' => $previewReviewUrl ?? null,
        // WhatsApp review tracking: GUID of the WhatsApp message this page was opened from (validated server-side).
        'waGuid' => $waGuid ?? null,
    ];
    $logo = $profile->logoUrl();
    $initial = mb_strtoupper(mb_substr(trim($profile->name), 0, 1)) ?: 'A';
    $btn = 'qr-btn w-full rounded-xl py-3.5 text-base font-semibold text-white transition disabled:opacity-50';
    $star = 'M12 2.5l2.9 6.06 6.6.8-4.88 4.53 1.27 6.53L12 17.2l-5.89 3.22 1.27-6.53L2.5 9.36l6.6-.8L12 2.5z';
@endphp
{{-- Star gradient used by the rating stars (visual only) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="rvStarGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#F0C9B4"/>
            <stop offset="45%" stop-color="#C58C91"/>
            <stop offset="100%" stop-color="#7E3A55"/>
        </linearGradient>
    </defs>
</svg>
<div class="qr-page qr-bg min-h-full" style="--brand: {{ $campaign->brand_color ?: '#4f46e5' }}">
<div x-data="qrFlow(@js($config))" x-cloak id="rv-root" :class="'rv-at-' + step + ' rv-r' + rating() + (['rating', 'welcome'].includes(step) ? '' : ' rv-compact') + (step === 'thanks' ? (isGood() ? ' rv-happy' : ' rv-calm') : '')" class="rv-shell mx-auto flex w-full max-w-md flex-col sm:py-8">
<div class="rv-card flex flex-1 flex-col">
    @if ($preview ?? false)<div class="px-4 py-2 text-center text-xs font-semibold" style="background: var(--champ); color: var(--plum)">Preview mode — responses are not saved.</div>@endif

    {{-- Business header (full on the first screen, compact afterwards) --}}
    <header class="qr-hero">
        <div class="rv-aurora" aria-hidden="true"><i></i><i></i><i></i></div>
        <span class="rv-spark s1" aria-hidden="true">✦</span><span class="rv-spark s2" aria-hidden="true">✦</span><span class="rv-spark s3" aria-hidden="true">✦</span><span class="rv-spark s4" aria-hidden="true">✦</span>
        <div class="rv-hero-in">
            <div class="rv-logo-wrap">
                <div class="rv-logo">
                    {{-- First letter of the name shows when there is no logo (or it fails to load) --}}
                    <span class="rv-initial">{{ $initial }}</span>
                    @if ($logo)
                        <img src="{{ $logo }}" alt="{{ $profile->name }} logo" onerror="this.remove()">
                    @endif
                </div>
                <span class="rv-verified" aria-hidden="true">★</span>
            </div>
            <div class="min-w-0">
                <h1 class="rv-name">{{ $profile->name }}</h1>
                <div class="rv-meta">
                    @if ($profile->city)<span class="rv-city">📍 {{ $profile->city }}</span>@endif
                    <!--<div class="rv-lang" role="group" aria-label="Language" x-show="Object.keys(languages).length > 1">-->
                    <!--    <template x-for="(name, code) in languages" :key="code">-->
                    <!--        <button type="button" @click="lang = code" :class="lang === code && 'is-on'" x-text="name"></button>-->
                    <!--    </template>-->
                    <!--</div>-->
                </div>
            </div>
        </div>
    </header>

    <main class="rv-sheet flex-1">
        {{-- Progress: 1 Rating → 2 Service → 3 Questions → 4 Your review --}}
        @if ($collecting)
        <ol class="rv-steps" x-show="stepNo() > 0" aria-label="Progress">
            <template x-for="(s, i) in stepList()" :key="s">
                <li class="rv-step" :class="i + 1 < stepNo() ? 'is-done' : (i + 1 === stepNo() ? 'is-now' : '')" :aria-current="i + 1 === stepNo() ? 'step' : null">
                    <span class="rv-step-ico" x-text="i + 1 < stepNo() ? '✓' : ({ rating: '★', service: '✦', questions: '?', review: '✎' }[s] || i + 1)"></span>
                    <span class="rv-step-lbl" x-text="t('step_' + s)"></span>
                </li>
            </template>
        </ol>
        @endif

        @unless ($collecting)
            @if ($expired ?? false)
                {{-- Subscription expired: renewal notice instead of the questions --}}
                <div class="rv-note mt-2 p-6 text-center">
                    <div class="text-5xl">⏳</div>
                    <h2 class="rv-h mt-3 text-xl" x-text="t('expired_title')"></h2>
                    <p class="rv-sub mt-2 text-sm" x-text="t('expired_help')"></p>
                    <p class="mt-4 text-xs" style="color: var(--rose)" x-text="t('expired_owner')"></p>
                </div>
            @else
                <div class="rv-note mt-2 p-6 text-center">
                    <div class="text-4xl">🔒</div>
                    <p class="rv-sub mt-3" x-text="t('closed')"></p>
                </div>
            @endif
        @else

        {{-- 1a. Overall rating (shown first when the questionnaire has a star / emoji question) --}}
        <section x-show="step === 'rating'" class="rv-enter">
            {{-- Hidden link to this review page's own generated URL (first page and thank-you page). --}}
            <a href="{{ $campaign->publicUrl() }}" class="rv-review-url" data-review-url hidden aria-hidden="true" tabindex="-1">{{ $campaign->publicUrl() }}</a>
            @if ($campaign->welcome_message)<p class="rv-note mb-4 px-4 py-3 text-center text-sm">{{ $campaign->welcome_message }}</p>@endif
            <template x-if="driver">
                <div class="rv-stage">
                    <div class="rv-mood-face" id="rv-face" x-text="['🤔', '😞', '😕', '😐', '😊', '🤩'][rating()] || '🤔'" aria-hidden="true"></div>
                    <h2 class="rv-h rv-title mt-3" x-text="driver.title"></h2>
                    <p class="rv-sub mt-1.5 text-sm" x-text="driver.help_text || t('tap_star')"></p>
                    <div x-show="driver.type === 'star_rating'">
                        <div class="rv-stars" :class="driver.options.length === 5 && 'rv-arc'" role="radiogroup">
                            <template x-for="n in driver.options" :key="n">
                                <button type="button" @click="rate(n)" :aria-label="n + ' stars'" :data-rv-rate="n" :data-rv-max="driver.options.length" class="qr-star rv-star" :class="rating() >= n && 'is-lit'">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $star }}"/></svg>
                                </button>
                            </template>
                        </div>
                        <div class="rv-scale" aria-hidden="true"><span>😞</span><span>🤩</span></div>
                    </div>
                    <div class="rv-emoji-row" x-show="driver.type === 'emoji_rating'">
                        <template x-for="(e, i) in driver.options" :key="i"><button type="button" @click="rate(i + 1)" :data-rv-rate="i + 1" :data-rv-max="driver.options.length" class="qr-star rv-emoji" :class="rating() === i + 1 && 'is-on'" x-text="e"></button></template>
                    </div>
                    <p class="mt-4 h-7" x-show="rating()"><span class="rv-score" x-text="'★ ' + rating() + ' / ' + driver.options.length"></span></p>
                    <p class="rv-err mt-4 text-sm" x-show="error" x-text="error"></p>
                </div>
            </template>
        </section>

        {{-- 1b. Welcome (questionnaires without a rating question) --}}
        <section x-show="step === 'welcome'" class="rv-enter">
            <div class="rv-stage">
                <div class="rv-mood-face">👋</div>
                @if ($campaign->welcome_message)<p class="rv-h rv-title mt-4">{{ $campaign->welcome_message }}</p>@else<p class="rv-h rv-title mt-4" x-text="t('welcome')"></p>@endif
                <button type="button" @click="begin()" class="{{ $btn }} mt-7" x-text="t('start')"></button>
            </div>
        </section>

        {{-- 2. Service / product used (from the business's Products & Services) --}}
        <section x-show="step === 'item'" class="rv-enter">
            <span class="rv-eyebrow" x-text="t('step_service')"></span>
            <h2 class="rv-h rv-title mt-2" x-text="t('choose_item')"></h2>
            <div class="rv-grid mt-4">
                <template x-for="item in items" :key="item.id">
                    <button type="button" @click="itemId = item.id; startSession()" :disabled="busy" class="qr-choice rv-svc" :class="itemId === item.id && 'is-on'">
                        <span class="rv-svc-ico" x-text="item.type === 'product' ? '🛍️' : '✨'"></span>
                        <span x-text="item.name"></span>
                    </button>
                </template>
            </div>
            <p class="rv-err mt-3 text-sm" x-show="error" x-text="error"></p>
            <div class="rv-dock flex gap-2.5">
                <button type="button" @click="error = ''; step = driver ? 'rating' : 'welcome'" class="rv-ghost flex-1 text-sm" x-text="t('back')"></button>
                <button type="button" @click="itemId = null; startSession()" :disabled="busy" class="rv-ghost flex-1 text-sm" x-text="t('skip')"></button>
            </div>
        </section>

        {{-- 3. Questions for this rating: only the current one is rendered (fresh inputs per question) --}}
        <section x-show="step === 'questions'">
            <div class="mb-6 flex items-center gap-4">
                <div class="rv-bar flex-1"><div :style="`width: ${Math.round(100 * (qi + 1) / (flow.length + 1))}%`"></div></div>
                <span class="rv-qcount" x-text="(qi + 1) + ' / ' + flow.length"></span>
            </div>
            <template x-for="q in (step === 'questions' && current() ? [current()] : [])" :key="'q-' + q.id">
                <div class="rv-enter">
                    <h2 class="rv-h rv-title" x-text="q.title"></h2>
                    <p class="rv-sub mt-1.5 text-sm" x-show="q.help_text" x-text="q.help_text"></p>
                    <div class="mt-5">
                        <template x-if="['single_select','like_dislike','yes_no'].includes(q.type)">
                            <div class="grid gap-2.5">
                                <template x-for="(o, oi) in q.options" :key="oi">
                                    <button type="button" @click="pick(q, o)" class="qr-choice rv-tile rv-burst" :class="answers[q.id] === o && 'is-on'">
                                        <span class="flex min-w-0 items-center gap-3">
                                            <span class="rv-key" x-text="String.fromCharCode(65 + oi)"></span>
                                            <span x-text="optLabel(q, o)"></span>
                                        </span>
                                        <span class="rv-radio"></span>
                                    </button>
                                </template>
                                <template x-if="q.allow_other">
                                    <button type="button" @click="setAnswer(q, '__other')" class="qr-choice rv-tile rv-burst" :class="answers[q.id] === '__other' && 'is-on'">
                                        <span class="flex min-w-0 items-center gap-3">
                                            <span class="rv-key">✎</span>
                                            <span x-text="t('other')"></span>
                                        </span>
                                        <span class="rv-radio"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'multi_select'">
                            <div>
                                <div class="mb-3.5 flex items-center justify-between gap-3">
                                    <span class="rv-eyebrow" x-text="({ en: 'Pick all that apply', hi: 'जो लागू हों, सभी चुनें', gu: 'લાગુ પડે તે બધું પસંદ કરો' }[lang] || 'Pick all that apply')"></span>
                                    <span class="rv-counter" :class="(multi[q.id] || []).length && 'has'" x-text="'♥ ' + (multi[q.id] || []).length"></span>
                                </div>
                                <div class="rv-chips">
                                    <template x-for="(o, oi) in q.options" :key="oi">
                                        <label class="qr-choice rv-chip rv-burst" :class="isChecked(q, o) && 'is-on'"><input type="checkbox" :checked="isChecked(q, o)" @change="toggle(q, o, $event.target.checked)" class="h-5 w-5 rounded"><span class="rv-chip-box" aria-hidden="true"></span><span x-text="o"></span></label>
                                    </template>
                                    <template x-if="q.allow_other">
                                        <label class="qr-choice rv-chip rv-burst" :class="isChecked(q, '__other') && 'is-on'"><input type="checkbox" :checked="isChecked(q, '__other')" @change="toggle(q, '__other', $event.target.checked)" class="h-5 w-5 rounded"><span class="rv-chip-box" aria-hidden="true"></span><span x-text="t('other')"></span></label>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="q.type === 'dropdown'">
                            <select @change="setAnswer(q, $event.target.value)" class="input rounded-xl py-3">
                                <option value="" x-text="t('select')"></option>
                                <template x-for="(o, oi) in q.options" :key="oi"><option :value="o" :selected="answers[q.id] === o" x-text="o"></option></template>
                                <template x-if="q.allow_other"><option value="__other" :selected="answers[q.id] === '__other'" x-text="t('other')"></option></template>
                            </select>
                        </template>
                        <template x-if="q.type === 'star_rating'">
                            <div class="rv-stars" role="radiogroup">
                                <template x-for="n in q.options" :key="n">
                                    <button type="button" @click="pick(q, n)" :aria-label="n" class="qr-star rv-star" :class="(Number(answers[q.id]) || 0) >= n && 'is-lit'">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $star }}"/></svg>
                                    </button>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'emoji_rating'">
                            <div class="rv-emoji-row">
                                <template x-for="(e, i) in q.options" :key="i"><button type="button" @click="pick(q, i + 1)" class="qr-star rv-emoji" :class="answers[q.id] === i + 1 && 'is-on'" x-text="e"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'short_text'"><input :value="answers[q.id] || ''" @input="setAnswer(q, $event.target.value)" :maxlength="q.max_chars || 200" :placeholder="q.placeholder || ''" class="input rounded-xl py-3"></template>
                        <template x-if="q.type === 'long_text'"><textarea @input="setAnswer(q, $event.target.value)" x-init="$el.value = answers[q.id] || ''" rows="4" :maxlength="q.max_chars || 500" :placeholder="q.placeholder || ''" class="input rounded-xl"></textarea></template>
                        <template x-if="q.allow_other && (answers[q.id] === '__other' || isChecked(q, '__other'))">
                            <input :value="others[q.id] || ''" @input="others[q.id] = $event.target.value" :placeholder="t('other_ph')" maxlength="200" class="input mt-3 rounded-xl py-3">
                        </template>
                    </div>
                </div>
            </template>
            <p class="rv-err mt-3 text-sm" x-show="error" x-text="error"></p>
            <div class="rv-dock flex gap-2.5">
                <button type="button" @click="prev()" class="rv-ghost w-[34%] text-sm" x-text="t('back')"></button>
                <button type="button" @click="next()" :disabled="busy" class="qr-btn flex-1 px-3 text-[15px] disabled:opacity-50" x-text="busy ? t('generating') : (qi >= flow.length - 1 ? t('show_options') : t('next'))"></button>
            </div>
        </section>

        {{-- 4. Every rating → choose your review: Option 1 (AI), Option 2 (AI), Option 3 (write my own) --}}
        <section x-show="step === 'compose'" class="rv-enter">
            <span class="rv-eyebrow" x-text="t('step_review')"></span>
            <h2 class="rv-h rv-title mt-2" x-text="t('choose_title')"></h2>
            <p class="rv-sub mt-1.5 text-sm" x-text="t('choose_help')"></p>
            <p class="rv-sub mt-2 text-xs opacity-80" x-show="aiAvailable && !preview" x-text="t('privacy')"></p>
            <p class="rv-note mt-3 px-3.5 py-2.5 text-xs" x-show="notice" x-text="notice"></p>

            <div class="mt-4 grid gap-3" role="radiogroup">
                {{-- Loading placeholders while the AI writes Options 1 and 2 --}}
                <template x-if="busy && mode === 'ai'">
                    <div class="grid gap-3">
                        <div class="rv-skel pt-5 pb-3"><i style="width:35%"></i><i></i><i style="width:80%"></i></div>
                        <div class="rv-skel pt-5 pb-3"><i style="width:35%"></i><i></i><i></i><i style="width:60%"></i></div>
                        <p class="rv-sub text-center text-sm"><span class="rv-pen mr-1">✍️</span><span x-text="t('generating')"></span></p>
                    </div>
                </template>
                <template x-for="(text, i) in (busy && mode === 'ai' ? [] : options)" :key="'opt-' + i + '-' + optionsVersion">
                    <button type="button" role="radio" :aria-checked="choice === i" @click="choose(i)" class="qr-choice rv-review rv-burst" :class="choice === i && 'is-on'">
                        <div class="rv-review-head">
                            <span class="rv-num" x-text="i + 1"></span>
                            <span class="min-w-0" x-text="optionLabel(i)"></span>
                            <span x-show="aiOptions" class="rv-ai">✨ AI</span>
                        </div>
                        <p class="rv-review-text" x-text="text"></p>
                        <span class="rv-stamp" aria-hidden="true">✓ Chosen</span>
                    </button>
                </template>
                {{-- Option 3: write my own --}}
                <button type="button" role="radio" :aria-checked="choice === 'own'" @click="chooseOwn()" x-show="!(busy && mode === 'ai')" class="qr-choice rv-review rv-own rv-burst" :class="choice === 'own' && 'is-on'">
                    <div class="rv-review-head" style="margin-bottom: 4px">
                        <span class="rv-num">✍️</span>
                        <span class="min-w-0" x-text="ownLabel()"></span>
                    </div>
                    <p class="rv-sub rv-review-text pl-[42px] text-sm" x-text="t('own_help')"></p>
                    <span class="rv-stamp" aria-hidden="true">✓ Chosen</span>
                </button>
            </div>

            {{-- The text that will be copied: the chosen option (editable) or the customer's own words --}}
            <div class="rv-editor mt-5" x-show="choice !== null && !(busy && mode === 'ai')">
                <label for="review-text" class="rv-h text-base" x-text="t('your_review')"></label>
                <p class="rv-sub text-xs" x-show="choice !== 'own'" x-text="t('preview_help')"></p>
                <textarea id="review-text" x-ref="reviewBox" :value="review" @input="onEdit($event.target.value)" rows="6" maxlength="5000" :placeholder="t('review_ph')" class="input mt-2 rounded-xl text-sm leading-relaxed"></textarea>
                <div class="rv-sub mt-1 text-right text-[11px]" x-text="review.length + ' / 5000'"></div>
            </div>

            <p class="rv-err mt-3 text-sm" x-show="error" x-text="error"></p>
            <p class="rv-ok mt-3 text-sm font-semibold" x-show="flash" x-text="flash"></p>

            <div class="mt-5 grid gap-2.5 pb-2">
                {{-- 4–5★ only: copy + save + open Google review page in a new tab --}}
                <template x-if="showGoogleButton()">
                    <div class="rv-google-card">
                        <div class="rv-google-steps">
                            <span class="rv-g" aria-hidden="true">
                                <svg width="19" height="19" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                            </span>
                            <p x-text="t('google_steps')"></p>
                        </div>
                        <button type="button" @click="copyAndGo()" :disabled="busy || !review.trim()" class="qr-google mt-4 flex w-full items-center justify-center gap-2 px-3 text-[15px] disabled:opacity-50">
                            <span x-text="({ en: 'Copy & Submit on Google Review', hi: 'कॉपी करें और Google रिव्यू पर सबमिट करें', gu: 'કૉપિ કરો અને Google રિવ્યૂ પર સબમિટ કરો' })[lang] || t('save_google')"></span><span aria-hidden="true">↗</span>
                        </button>
                    </div>
                </template>
                {{-- 1–3★ (or no Google link set): save in the database only --}}
                <button type="button" x-show="!showGoogleButton()" @click="submitReview()" :disabled="busy || !review.trim()" class="{{ $btn }}" x-text="t('submit_review')"></button>
                {{-- Copy Review: hidden on request (logic kept) --}}
                <button type="button" @click="copyOnly()" :disabled="busy || !review.trim()" class="rv-hidden" x-text="'📋 ' + t('copy')"></button>
                <button type="button" x-show="canRegenerate()" @click="regenerate()" :disabled="busy" class="rv-link w-full py-2 text-sm" x-text="'🔄 ' + t('regenerate')"></button>
                <button type="button" x-show="showGoogleButton()" @click="submitReview(true)" :disabled="busy" class="rv-sub w-full py-1 text-xs underline opacity-80" x-text="t('just_submit')"></button>
            </div>
        </section>

        {{-- 5. Thank you: a sealed thank-you letter (4–5★ celebratory, 1–3★ calm). Effects run from the visual script below. --}}
        <section x-show="step === 'thanks'" x-effect="step === 'thanks' && window.rvCelebrate && window.rvCelebrate(isGood())" class="rv-thanks">
            <a href="{{ $campaign->publicUrl() }}" class="rv-review-url" data-review-url hidden aria-hidden="true" tabindex="-1">{{ $campaign->publicUrl() }}</a>
            <template x-if="step === 'thanks'">
                <div>
                    <div class="rv-rays" aria-hidden="true"></div>
                    <div class="rv-glow" aria-hidden="true"></div>
                    <div class="rv-env">
                        <div class="rv-env-back" aria-hidden="true"></div>
                        <div class="rv-env-flap" aria-hidden="true"></div>
                        <div class="rv-letter">
                            <div class="rv-stamp-post" aria-hidden="true">
                                <div class="rv-stamp-art"><b x-text="isGood() ? '★' : '♥'"></b><small x-text="rating() ? rating() + ' / ' + (driver ? driver.options.length : 5) : 'THANKS'"></small></div>
                            </div>
                            <svg class="rv-postmark" viewBox="0 0 66 66" aria-hidden="true">
                                <defs><path id="rvMarkPath" d="M33,33 m-24,0 a24,24 0 1,1 48,0 a24,24 0 1,1 -48,0"/></defs>
                                <circle cx="33" cy="33" r="31" fill="none" stroke="rgba(104,45,67,.45)" stroke-width="1.5"/>
                                <circle cx="33" cy="33" r="17" fill="none" stroke="rgba(104,45,67,.35)" stroke-width="1"/>
                                <text><textPath href="#rvMarkPath" textLength="148" lengthAdjust="spacingAndGlyphs">✦ MY REVIEW ✦ RECEIVED</textPath></text>
                                <path d="M24 33h18" stroke="rgba(104,45,67,.5)" stroke-width="1.5"/>
                            </svg>
                            <div class="rv-letter-in">
                                <p class="rv-letter-kicker" x-text="isGood() ? ({ en: 'A note for you', hi: 'आपके लिए एक संदेश', gu: 'તમારા માટે એક સંદેશ' }[lang] || 'A note for you') : ({ en: 'We hear you', hi: 'हम आपकी बात सुन रहे हैं', gu: 'અમે તમારી વાત સાંભળીએ છીએ' }[lang] || 'We hear you')"></p>
                                <h2 class="rv-letter-title" x-text="thankYou || (isGood() ? t('thanks_good') : (isPoor() ? t('thanks_poor') : t('thanks')))"></h2>
                                <div class="rv-sign">
                                    <span x-text="({ en: 'With gratitude,', hi: 'आभार सहित,', gu: 'આભાર સાથે,' }[lang] || 'With gratitude,')"></span>
                                    <b>{{ $profile->name }}</b>
                                    <svg width="150" height="16" viewBox="0 0 150 16" aria-hidden="true"><path d="M2 10 C 20 2, 30 14, 48 8 S 80 2, 96 9 S 130 14, 148 5" fill="none" stroke="#C58C91" stroke-width="1.6" stroke-linecap="round"/></svg>
                                </div>
                            </div>
                        </div>
                        <div class="rv-env-front" aria-hidden="true"></div>
                        <div class="rv-seal" aria-hidden="true">
                            <svg viewBox="0 0 74 74">
                                <defs><radialGradient id="rvWax" cx="38%" cy="32%" r="70%"><stop offset="0%" stop-color="#9A4A68"/><stop offset="55%" stop-color="#682D43"/><stop offset="100%" stop-color="#3E1726"/></radialGradient></defs>
                                <path fill="url(#rvWax)" d="M37 2c6 0 8 4 13 5s9-1 12 4 1 9 4 13 7 7 6 13-5 8-5 13 3 10-2 13-9 1-13 4-6 6-12 6-8-4-13-5-9 2-12-3-1-9-4-13-7-6-6-12 5-8 5-13-4-10 1-13 9-1 13-4 5-11 11-11z"/>
                                <circle cx="37" cy="37" r="22" fill="none" stroke="rgba(243,232,220,.35)" stroke-width="1.5" stroke-dasharray="2 3"/>
                                <circle cx="37" cy="37" r="26" fill="none" stroke="rgba(0,0,0,.18)" stroke-width="2"/>
                            </svg>
                            <span>{{ $initial }}</span>
                        </div>
                        <div class="rv-env-shadow" aria-hidden="true"></div>
                    </div>
                </div>
            </template>
            <template x-if="wentToGoogle">
                <div class="rv-thanks-body">
                    <p class="rv-copied mt-8 px-4 py-3 text-sm" x-show="copied" x-text="'✅ ' + t('google_opened')"></p>
                    <p class="mt-3 text-xs" style="color: var(--rose)" x-show="!copied && review" x-text="t('manual_copy')"></p>
                    <p class="rv-copied mt-2 select-all whitespace-pre-line p-3 text-sm" x-show="!copied && review" x-text="review"></p>
                    <p class="rv-sub mt-3 text-xs" x-show="popupBlocked" x-text="t('popup_blocked')"></p>
                    {{-- In case the new tab was blocked or closed: open it again (also a new tab) --}}
                    <a :href="googleHref()" target="_blank" rel="noopener" class="qr-google mt-5 inline-flex w-full items-center justify-center gap-2 px-6"><span x-text="t('post_google')"></span><span aria-hidden="true">↗</span></a>
                </div>
            </template>
            <p class="rv-thanks-foot" x-show="step === 'thanks'" x-text="isGood() ? '✦ ✦ ✦' : '— ✦ —'" aria-hidden="true"></p>
        </section>
        @endunless
    </main>

    <footer class="px-5 py-5 text-center" style="border-top: 1px solid var(--line); padding-bottom: calc(20px + env(safe-area-inset-bottom))">
        {{-- "Write directly on Google": hidden on request (element + logic kept) --}}
        <a x-show="googleUrl && step !== 'thanks' && googleAllowed()" :href="googleHref()" target="_blank" rel="noopener" class="rv-hidden"><span aria-hidden="true">✍️</span><span x-text="t('direct')"></span></a>
        <div class="text-[11px]" style="color: var(--ink-soft)">Powered by <span class="rv-serif font-semibold" style="color: var(--plum)">My AI Reviews</span></div>
    </footer>
</div>
</div>
</div>

<script>
function qrFlow(cfg) {
    return {
        ...cfg, lang: cfg.defaultLang in cfg.languages ? cfg.defaultLang : Object.keys(cfg.languages)[0],
        step: 'welcome', qi: 0, itemId: null, popupBlocked: false, session: null, starting: null, answers: {}, multi: {}, others: {}, comments: '',
        flow: [], review: '', response: null, busy: false, error: '', copied: false,
        driver: null, submitted: false, wentToGoogle: false,
        // Choose-your-review screen: Option 1 + Option 2 (AI) and Option 3 (write my own)
        mode: null,            // 'ai' while AI options are being written
        options: [],           // two AI options, or two suggestions built from the answers when AI is off / failed
        optionsVersion: 0,     // bumps on regenerate so the option cards re-render
        aiOptions: false,      // true when `options` came from the AI
        choice: null,          // index into options, or 'own'
        ownText: '',           // what the customer typed under "Write my own" (kept when they switch back and forth)
        ownLogged: false,
        remaining: null,       // regenerations left (from the server)
        notice: '', flash: '',
        init() {
            this.questions.forEach(q => { if (q.type === 'multi_select') this.multi[q.id] = []; });
            // The first star / emoji question is the overall rating: asked first, and it decides the follow-up questions.
            this.driver = this.questions.find(q => ['star_rating', 'emoji_rating'].includes(q.type)) || null;
            // Always start with the star rating (step 1). The service step comes only after a rating.
            this.step = this.driver ? 'rating' : 'welcome';
        },
        t(k) { return (this.strings[this.lang] || this.strings.en)[k] || this.strings.en[k] || k; },
        optLabel(q, o) { const map = { Yes: 'yes', No: 'no', Partially: 'partially', Like: 'like', Dislike: 'dislike', Neutral: 'neutral' }; return ['yes_no','like_dislike'].includes(q.type) && map[o] ? this.t(map[o]) : o; },
        csrf() { return document.querySelector('meta[name=csrf-token]')?.content || ''; },
        url(u) { return u.replace('__S__', this.session); },
        googleHref() { return this.googleUrl + (this.session ? ('?s=' + this.session) : ''); },
        isDriver(q) { return !!(this.driver && q && q.id === this.driver.id); },
        async post(url, body, keepalive = false) {
            let r;
            try {
                r = await fetch(url, { method: 'POST', keepalive, credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() }, body: JSON.stringify(body) });
            } catch (e) { throw new Error('No internet connection. Please check your network and try again.'); }
            const data = await r.json().catch(() => ({}));
            if (r.status === 422) {
                const errors = data.errors || {};
                const field = Object.keys(errors)[0] || null;
                const err = new Error((field && errors[field][0]) || data.message || this.t('required'));
                err.field = field;
                throw err;
            }
            if (!r.ok) {
                const known = { 419: 'This page expired. Please reload the page and try again.', 429: 'Too many attempts from this network. Please wait a few minutes and try again.', 404: 'This review session has expired. Please scan the QR code again.' };
                throw new Error(data.error || known[r.status] || `Something went wrong (error ${r.status}). Please try again.`);
            }
            return data;
        },
        // One feedback session per visit, even if a star is tapped twice quickly.
        async ensureSession() {
            if (this.preview || this.session) return;
            if (!this.starting) {
                this.starting = this.post(this.startUrl, { language: this.lang, item_id: this.itemId, wa: this.waGuid || null })
                    .then(d => { if (!d.session) throw new Error(d.error || 'Could not start your feedback. Please try again.'); this.session = d.session; })
                    .finally(() => { this.starting = null; });
            }
            await this.starting;
        },

        /* ---- rating → poor / average / good ---- */
        rating() { const v = this.driver ? Number(this.answers[this.driver.id]) : 0; return Number.isInteger(v) && v > 0 ? v : 0; },
        bucket() {
            const d = this.driver, v = this.rating();
            if (!d || !v) return null;
            const max = d.type === 'emoji_rating' ? 5 : Math.max(3, d.scale || 5);
            const r = (v - 1) / Math.max(1, max - 1);
            return r < 0.4 ? 'poor' : (r <= 0.6 ? 'average' : 'good');
        },
        isPoor() { return this.bucket() === 'poor'; },
        // Only a good rating (or a questionnaire without a rating question) gets the review options + Google.
        isGood() { return !this.driver || this.bucket() === 'good'; },
        // Footer Google link: shown before rating and for good ratings; hidden once the rating is poor / average.
        googleAllowed() { return !this.driver || this.bucket() === null || this.bucket() === 'good'; },
        // Follow-up questions for the current rating (computed once per rating and stored in `flow`).
        computeFlow() {
            const b = this.bucket();
            return this.questions.filter(q => !this.isDriver(q) && (!(q.show_for || []).length || (b !== null && q.show_for.includes(b))));
        },
        current() { return this.flow[this.qi] || null; },
        rate(n) {
            if (this.submitted) return; // answers already saved: the rating can no longer change
            this.answers[this.driver.id] = Number(n); this.error = '';
            setTimeout(() => { if (this.step === 'rating') this.begin(); }, 250);
        },

        /* ---- answers (never written to the overall rating except by rate()) ---- */
        setAnswer(q, v) { if (this.isDriver(q)) return; this.answers[q.id] = v; this.error = ''; },
        isChecked(q, o) { return (this.multi[q.id] || []).includes(o); },
        toggle(q, o, on) {
            const list = (this.multi[q.id] || []).filter(x => x !== o);
            if (on) list.push(o);
            this.multi[q.id] = list; this.error = '';
        },

        /* ---- navigation ---- */
        // Star rating (or Start) → service / product (when the business has any) → questions for that rating.
        begin() { this.error = ''; this.items.length ? this.step = 'item' : this.startSession(); },
        async startSession() {
            if (this.busy) return;
            this.error = ''; this.busy = true;
            try { await this.ensureSession(); }
            catch (e) { this.error = e.message; this.busy = false; return; }
            this.busy = false;
            this.flow = this.computeFlow();
            this.qi = 0;
            this.flow.length ? this.step = 'questions' : this.finish();
        },
        stepList() { return this.items.length ? ['rating', 'service', 'questions', 'review'] : ['rating', 'questions', 'review']; },
        stepNo() {
            const key = { rating: 'rating', welcome: 'rating', item: 'service', questions: 'questions', compose: 'review' }[this.step];
            return key ? this.stepList().indexOf(key) + 1 : 0;
        },
        // After the last question: every rating gets the three review options.
        finish() { this.openCompose(); },
        // Google button only for 4–5★ (good) and only when the business has a Google review link.
        showGoogleButton() { return !!this.googleUrl && this.isGood(); },
        // NOTE: never name this "valueOf" — inside Alpine handlers that resolves to Object.prototype.valueOf and returns
        // the whole page state (that sent garbage as the rating and empty multi-select answers to the server).
        answerOf(q) { return q.type === 'multi_select' ? this.multi[q.id] : this.answers[q.id]; },
        valid(q) {
            const v = this.answerOf(q);
            const empty = v === undefined || v === null || (typeof v === 'string' && v.trim() === '') || (Array.isArray(v) && !v.length);
            if (q.required && empty) { this.error = this.t('required'); return false; }
            if (q.type === 'multi_select' && !empty && q.min_select && v.length < q.min_select) { this.error = `Select at least ${q.min_select}`; return false; }
            if (q.type === 'multi_select' && !empty && q.max_select && v.length > q.max_select) { this.error = `Select up to ${q.max_select}`; return false; }
            this.error = ''; return true;
        },
        pick(q, o) {
            this.setAnswer(q, o);
            // Auto-advance between questions only. The LAST question waits for "See my review options",
            // so the customer always finishes every question before the AI writes anything.
            if (q.allow_other || this.qi >= this.flow.length - 1) return;
            const at = this.qi;
            setTimeout(() => { if (this.step === 'questions' && this.qi === at) this.next(); }, 750); // 750ms so the "selected" animation is visible
        },
        next() {
            if (this.busy) return;
            const q = this.current();
            if (q && !this.valid(q)) return;
            this.qi < this.flow.length - 1 ? this.qi++ : this.finish();
        },
        prev() {
            this.error = '';
            if (this.step === 'final' && this.flow.length) { this.step = 'questions'; this.qi = this.flow.length - 1; return; }
            if (this.step === 'questions' && this.qi > 0) { this.qi--; return; }
            this.step = this.items.length ? 'item' : (this.driver ? 'rating' : 'welcome');
        },
        // Server rejected one answer (e.g. "answers.12"): open that question so the customer can see and fix it.
        showFieldError(e) {
            const m = /^answers\.(\d+)/.exec(e.field || '');
            if (!m) return false;
            const id = Number(m[1]);
            if (this.driver && this.driver.id === id) { this.step = 'rating'; this.error = e.message; return true; }
            const idx = this.flow.findIndex(q => q.id === id);
            if (idx < 0) return false;
            this.step = 'questions'; this.qi = idx; this.error = e.message; return true;
        },

        /* ---- saving ---- */
        payload() {
            const a = {};
            if (this.driver) a[this.driver.id] = { value: this.rating() || null, other: null };
            this.flow.forEach(q => {
                let v = this.answerOf(q);
                if (q.type === 'multi_select') v = Array.isArray(v) ? v.flat(Infinity).map(String) : [];
                else if (['star_rating', 'emoji_rating'].includes(q.type)) v = Number(v) || null;
                else v = (v === undefined || v === '') ? null : v;
                a[q.id] = { value: v, other: this.others[q.id] ? String(this.others[q.id]) : null };
            });
            return { answers: a, comments: this.comments, item_id: this.itemId };
        },
        async submitAnswers() {
            if (this.submitted || this.preview) { this.submitted = true; return; }
            await this.ensureSession();
            const d = await this.post(this.url(this.answersUrl), this.payload());
            this.aiAvailable = d.ai_available; this.submitted = true;
        },
        async saveReview(action, keepalive = false) {
            if (this.preview) return;
            try { await this.post(this.url(this.reviewUrl), { review: this.review, action }, keepalive); } catch (e) { /* the answers are already saved */ }
        },
        async run(fn) {
            if (this.busy) return;
            this.busy = true; this.error = '';
            try { await this.submitAnswers(); await fn(); }
            catch (e) { if (!this.showFieldError(e)) this.error = e.message; }
            this.busy = false; this.mode = null;
        },
        // 1–3★ "Submit Review" (and the small "just submit" link for 4–5★): saved in the database, no Google.
        submitReview(allowEmpty = false) {
            if (!allowEmpty && !this.review.trim()) { this.error = this.t('empty_review'); return; }
            if (allowEmpty) this.review = this.review.trim();
            this.run(async () => { await this.saveReview('submit'); this.step = 'thanks'; });
        },
        finishPrivately() { this.submitReview(true); },

        /* ---- professional suggestions built from the answers (used when AI is off / fails / preview) ---- */
        picksAndNotes() {
            const picks = [], notes = [];
            const add = (list, v) => { v = String(v ?? '').trim(); if (v && !list.includes(v)) list.push(v); };
            this.flow.forEach(q => {
                const v = this.answerOf(q);
                const other = (this.others[q.id] || '').trim();
                if (q.type === 'multi_select') (v || []).forEach(o => add(picks, o === '__other' ? other : o));
                else if (['single_select', 'dropdown'].includes(q.type)) add(picks, v === '__other' ? other : v);
                else if (['short_text', 'long_text'].includes(q.type)) add(notes, v);
            });
            return { picks, notes };
        },
        // Mirrors PublicReviewService::fallbackOptions(): complete sentences (not question order), a few random variants,
        // the business name, its category and the owner / main person. Meaningless answers ("nothing", "no") are skipped.
        meaningful(t) {
            const v = String(t || '').toLowerCase().replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
            return v.length >= 3 && !['nothing', 'no', 'none', 'na', 'n a', 'nil', 'not', 'ok', 'okay', 'nope', 'no comment', 'no comments', 'nothing much',
                'nothing else', 'all good', 'good', 'fine', 'nothing to say', 'no issues', 'no issue', 'not applicable', 'yes', 'test'].includes(v);
        },
        buildReviews() {
            const item = (this.items.find(i => i.id === this.itemId) || {}).name || '';
            const { picks, notes } = this.picksAndNotes();
            const phrase = p => p.trim().split(/\s+/).every(w => /^\p{Lu}?[\p{Ll}\p{M}\/&-]*$/u.test(w)) ? p.toLowerCase() : p;
            const optionPhrase = v => {
                const p = phrase(String(v)), l = p.toLowerCase();
                if (!l.includes(' ')) {
                    if (['helpful', 'friendly', 'polite', 'rude', 'caring', 'kind', 'knowledgeable', 'professional', 'supportive', 'courteous', 'attentive', 'experienced', 'skilled', 'unhelpful', 'patient'].includes(l)) return `the ${l} staff`;
                    if (/(ful|ive|ous|able|ible|ent|ant|ic|y)$/.test(l) && !/(ity|ty|ency|ancy|ery|ory|ary)$/.test(l)) return `the ${l} service`;
                }
                return /^(the|a|an|my|our|their|no|not|very|more|less|better|faster|shorter|cleaner|quicker)\b/i.test(p) ? p : 'the ' + p;
            };
            const join = a => a.length <= 1 ? (a[0] || '') : a.slice(0, -1).join(', ') + ' and ' + a[a.length - 1];
            const pick = a => a[Math.floor(Math.random() * a.length)];
            const list = join(picks.filter(p => p !== item).map(optionPhrase));
            const good = notes.filter(n => this.meaningful(n));
            const notesText = good.length ? ' ' + good.map(n => { n = n.charAt(0).toUpperCase() + n.slice(1); return /[.!?]$/.test(n) ? n : n + '.'; }).join(' ') : '';
            const b = this.businessName, f = item ? ` for ${phrase(item)}` : '';
            const owner = (this.ownerName || '').trim(), team = owner ? `${owner} and the team` : 'the team';
            const cat = (this.category || '').trim() ? phrase(this.category.trim()) : '', city = (this.city || '').trim();
            const bucket = this.bucket() || 'good';
            let short, long;
            if (bucket === 'poor') {
                short = pick([`Went to ${b}${f} and sadly it didn't go well.`, `Not a good experience at ${b}${f} this time.`, `I expected more from ${b}${f}.`])
                    + (list ? ' ' + pick([`The main problems were ${list}.`, `I was unhappy with ${list}.`, `My concerns were ${list}.`]) : '') + notesText;
                long = pick([`I was disappointed with my visit to ${b}${f}.`, `My visit to ${b}${f} did not meet my expectations.`])
                    + (list ? ' ' + pick([`The issues I ran into were ${list}.`, `In particular, there were problems with ${list}.`]) : '') + notesText
                    + '\n\n' + pick([`I hope ${team} look into this so the next visit is better.`, `Sharing this so ${team} can fix it for future customers.`]);
            } else if (bucket === 'average') {
                short = pick([`${b}${f} was okay, but there is room to improve.`, `Decent experience at ${b}${f}, though not perfect.`, `My visit to ${b}${f} was fine overall.`])
                    + (list ? ' ' + pick([`It would have been better with ${list}.`, `I would like to see ${list}.`]) : '') + notesText;
                long = pick([`I had an average experience at ${b}${f}.`, `Mixed feelings about my visit to ${b}${f}.`]) + ' '
                    + pick(['Some things were fine, but a few could be better.', 'It was alright, though a few things could be improved.'])
                    + (list ? ` Mainly, I would like to see ${list}.` : '') + notesText
                    + '\n\n' + pick([`I hope ${team} take this on board — I would be happy to come back and see the improvements.`, `With these changes, ${b} could easily be much better.`]);
            } else {
                short = pick([`Had a really good experience at ${b}${f}.`, `Really happy with my visit to ${b}${f}.`, `${b} did a great job${f}.`])
                    + (list ? ' ' + pick([`I especially liked ${list}.`, `What stood out for me was ${list}.`, `I really appreciated ${list}.`]) : '') + notesText
                    + (owner ? ' ' + pick([`Thank you, ${owner}!`, `Thanks to ${owner} and the team.`]) : '');
                long = pick([`I went to ${b}${f} and came away really happy.`, `Glad I chose ${b}${f}.`, `My visit to ${b}${f} went really well.`])
                    + (list ? ' ' + pick([`I especially appreciated ${list}.`, `What made the difference was ${list}.`]) : '') + notesText
                    + '\n\n' + pick([`Thanks to ${team} for taking such good care of me.`, `Many thanks to ${team} — I would happily go back.`])
                    + (cat ? ' ' + pick([`If you are looking for a good ${cat}` + (city ? ` in ${city}` : '') + ', I can recommend it.', `A ${cat} I would happily visit again.`]) : '');
            }
            return [short, long];
        },

        /* ---- choose your review: Option 1 + 2 (AI) or Option 3 (write my own) ---- */
        openCompose() {
            this.mode = 'ai'; this.notice = ''; this.flash = ''; this.options = []; this.choice = null;
            this.step = 'compose';
            this.run(async () => {
                await this.loadOptions();
                this.choose(0);
            }).then(() => {
                // Saving the answers failed in a way that kept us here: still offer suggestions + write my own.
                if (this.step === 'compose' && !this.options.length) this.setFallbackOptions('');
            });
        },
        setFallbackOptions(notice, list = null) {
            this.options = (list && list.length) ? list : this.buildReviews(); this.aiOptions = false; this.optionsVersion++;
            this.notice = notice;
        },
        // The server replies { ok, reviews: [option1, option2], fallback_reviews: [...], remaining_regenerations, ... }.
        async loadOptions() {
            if (this.preview) {
                // Owner's preview: the server writes the drafts with AI when it is set up (otherwise suggestions from the answers).
                if (this.previewReviewUrl) {
                    try {
                        const d = await this.post(this.previewReviewUrl, { ...this.payload(), language: this.lang });
                        if (d.reviews && d.reviews.length) { this.options = d.reviews; this.aiOptions = !!d.ai; this.optionsVersion++; this.notice = d.ai ? '' : this.t('no_ai'); return; }
                    } catch (e) { /* fall back below */ }
                }
                this.options = this.buildReviews(); this.aiOptions = false; this.optionsVersion++; return;
            }
            if (!this.aiAvailable) { this.setFallbackOptions(this.t('no_ai')); return; }
            try {
                const d = await this.post(this.url(this.generateUrl), { request_id: crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random() });
                this.response = d;
                const list = (d.reviews && d.reviews.length) ? d.reviews : (d.review ? [d.review] : []);
                if (d.ok && list.length) {
                    this.options = list; this.aiOptions = true; this.optionsVersion++; this.notice = '';
                    this.remaining = typeof d.remaining_regenerations === 'number' ? d.remaining_regenerations : this.remaining;
                } else {
                    if (d.code === 'regen_limit' || d.code === 'unavailable') this.remaining = 0;
                    this.setFallbackOptions(d.error || this.t('no_ai'), d.fallback_reviews);
                }
            } catch (e) {
                this.setFallbackOptions(e.message || this.t('no_ai'));
            }
        },
        optionLabel(i) {
            const style = this.aiOptions ? (i === 0 ? this.t('option_short') : this.t('option_detailed')) : this.t('suggestion');
            return `${this.t('option')} ${i + 1} · ${style}`;
        },
        ownLabel() { return `${this.t('option')} ${this.options.length + 1} · ✍️ ${this.t('own_option')}`; },
        choose(i) {
            if (this.choice === 'own') this.ownText = this.review;
            this.choice = this.options[i] !== undefined ? i : null;
            this.review = this.choice === null ? '' : this.options[i];
            this.error = ''; this.flash = '';
        },
        chooseOwn() {
            this.choice = 'own'; this.review = this.ownText; this.error = ''; this.flash = '';
            this.$nextTick(() => this.$refs.reviewBox && this.$refs.reviewBox.focus());
            if (!this.ownLogged && !this.preview && this.session) { this.ownLogged = true; this.post(this.eventUrl, { type: 'write_own', session: this.session }).catch(() => {}); }
        },
        onEdit(v) { this.review = v; if (this.choice === 'own') this.ownText = v; this.flash = ''; },
        canRegenerate() { return this.aiAvailable && this.aiOptions && !this.preview && (this.remaining === null || this.remaining > 0); },
        regenerate() {
            if (this.busy) return;
            this.mode = 'ai';
            this.run(async () => {
                const keepOwn = this.choice === 'own';
                await this.loadOptions();
                keepOwn ? this.chooseOwn() : this.choose(0);
            });
        },

        /* ---- clipboard ---- */
        // Must be called directly from the tap (before any await) — browsers only allow copying during a user gesture.
        async copyText(text) {
            try { await navigator.clipboard.writeText(text); return true; } catch (e) {
                try {
                    const ta = document.createElement('textarea');
                    ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
                    document.body.appendChild(ta); ta.select(); const ok = document.execCommand('copy'); ta.remove(); return ok;
                } catch (e2) { return false; }
            }
        },
        // "Copy Review": copy only, stay on the page.
        async copyOnly() {
            const text = this.review.trim();
            if (!text) { this.error = this.t('empty_review'); return; }
            this.error = '';
            const ok = await this.copyText(text); // first statement: still inside the tap
            this.copied = ok;
            this.flash = ok ? '✅ ' + this.t('copied') : '';
            if (!ok) { this.error = this.t('copy_failed'); this.$refs.reviewBox && this.$refs.reviewBox.select(); }
            if (ok && !this.preview) this.post(this.eventUrl, { type: 'copied', session: this.session }).catch(() => {});
        },
        // Synchronous copy (works inside the tap, before the new Google tab takes focus).
        copySync(text) {
            try {
                const ta = document.createElement('textarea');
                ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select(); ta.setSelectionRange(0, text.length);
                const ok = document.execCommand('copy'); ta.remove(); return ok;
            } catch (e) { return false; }
        },
        // 4–5★ "Save & Submit Review on Google":
        //   1. copy the review to the clipboard, 2. open the Google review page in a NEW TAB,
        //   3. save the review text (keepalive, so it is stored even if the customer leaves), 4. show thanks.
        // Steps 1 and 2 run synchronously in the tap — browsers block pop-ups / clipboard after an await.
        copyAndGo() {
            if (this.busy) return;
            const text = this.review.trim();
            if (!text) { this.error = this.t('empty_review'); return; }
            this.review = text; this.error = '';
            this.copied = this.copySync(text);
            const clip = (navigator.clipboard && window.isSecureContext)
                ? navigator.clipboard.writeText(text).then(() => true, () => false) : Promise.resolve(false);
            let win = null;
            if (!this.preview) {
                win = window.open(this.googleHref(), '_blank');
                if (win) { try { win.opener = null; } catch (e) {} }
            }
            this.popupBlocked = !this.preview && !win;
            this.wentToGoogle = true; this.step = 'thanks';
            clip.then(ok => {
                if (ok) this.copied = true;
                if (this.copied && !this.preview) this.post(this.eventUrl, { type: 'copied', session: this.session }).catch(() => {});
            });
            this.saveReview('google', true);
        },
    };
}
</script>

{{-- ===== Purely visual effects (no review logic here): rating mood overlay + thank-you fireworks ===== --}}
<script>
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var palLight = ['#C58C91', '#7E3A55', '#682D43', '#E2A65A', '#D9738A', '#B8546E', '#F0C27B', '#A8455F'];
    var palNight = ['#F3E8DC', '#C58C91', '#F0C27B', '#FFD9A0', '#E9B7A8', '#ffffff', '#D9738A', '#F6B8C0'];
    var pal = palLight, blend = 'source-over';

    function currentLang() {
        try { var r = document.getElementById('rv-root'); return (window.Alpine && r) ? (Alpine.$data(r).lang || 'en') : 'en'; } catch (e) { return 'en'; }
    }
    var moods = {
        5: { cls: 'good', face: '🤩', fx: ['⭐', '💖', '🎉', '✨', '🌟', '🥳'], mode: 'burst', n: 26,
             txt: { en: 'You made our day!', hi: 'आपने हमारा दिन बना दिया!', gu: 'તમે અમારો દિવસ બનાવી દીધો!' } },
        4: { cls: 'good', face: '😍', fx: ['⭐', '💗', '✨', '🌟', '🎊'], mode: 'burst', n: 20,
             txt: { en: 'Awesome, thank you!', hi: 'बहुत बढ़िया, धन्यवाद!', gu: 'સરસ, આભાર!' } },
        3: { cls: 'mid', face: '🙂', fx: ['💭', '🌤️', '✨', '🫧'], mode: 'rise', n: 12,
             txt: { en: 'Thanks! Help us get to 5 ★', hi: 'धन्यवाद! हमें 5 ★ तक पहुँचने में मदद करें', gu: 'આભાર! અમને 5 ★ સુધી પહોંચવામાં મદદ કરો' } },
        2: { cls: 'low', face: '😕', fx: ['🍂', '💧', '🤍'], mode: 'fall', n: 12,
             txt: { en: 'We hear you', hi: 'हम आपकी बात सुन रहे हैं', gu: 'અમે તમારી વાત સાંભળીએ છીએ' } },
        1: { cls: 'low', face: '😞', fx: ['💧', '🤍', '🍂'], mode: 'fall', n: 12,
             txt: { en: 'So sorry — tell us what went wrong', hi: 'हमें खेद है — बताइए क्या गलत हुआ', gu: 'માફ કરશો — શું ખોટું થયું તે જણાવો' } },
    };

    function showMood(n, max) {
        // map any scale (3–10) onto 1–5
        var s = max && max !== 5 ? Math.max(1, Math.min(5, Math.round(1 + (n - 1) * 4 / Math.max(1, max - 1)))) : n;
        var m = moods[s]; if (!m) return;
        var old = document.querySelector('.rv-mood'); if (old) old.remove();
        var wrap = document.createElement('div');
        wrap.className = 'rv-mood ' + m.cls; wrap.setAttribute('aria-hidden', 'true');
        var lang = currentLang();
        wrap.innerHTML = '<div class="rv-mood-bg"></div><div class="rv-mood-card"><div class="rv-mood-emoji">' + m.face + '</div>'
            + '<div class="rv-mood-text"></div><div class="rv-mood-stars">' + '★'.repeat(s) + '<span style="opacity:.25">' + '★'.repeat(5 - s) + '</span></div></div>';
        wrap.querySelector('.rv-mood-text').textContent = m.txt[lang] || m.txt.en;
        if (!reduce) {
            for (var i = 0; i < m.n; i++) {
                var p = document.createElement('span');
                p.className = 'rv-p ' + m.mode;
                p.textContent = m.fx[i % m.fx.length];
                var a = (Math.PI * 2 * i) / m.n + Math.random() * .4, d = 120 + Math.random() * 160;
                p.style.setProperty('--x', Math.cos(a) * d + 'px');
                p.style.setProperty('--y', Math.sin(a) * d + 'px');
                p.style.setProperty('--r', (Math.random() * 360 - 180) + 'deg');
                p.style.fontSize = (16 + Math.random() * 18) + 'px';
                if (m.mode !== 'burst') { p.style.left = (Math.random() * 100) + '%'; p.style.animationDelay = (Math.random() * .6) + 's'; }
                wrap.appendChild(p);
            }
        }
        document.body.appendChild(wrap);
        if (navigator.vibrate && s >= 4) { try { navigator.vibrate(s === 5 ? [20, 40, 20] : 20); } catch (e) {} }
        setTimeout(function () { wrap.remove(); }, 2000);
        if (s >= 4 && !reduce) fireworks(s === 5 ? 3 : 2, 1600, true);
    }

    // Listen for taps on the overall-rating stars / emojis (the rating itself is still set by rate() in qrFlow).
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-rv-rate]');
        if (!b) return;
        var face = document.getElementById('rv-face');
        if (face) { face.classList.remove('bump'); void face.offsetWidth; face.classList.add('bump'); }
        showMood(Number(b.getAttribute('data-rv-rate')), Number(b.getAttribute('data-rv-max')) || 5);
    });

    // Small sparkle burst from the tapped answer / option, only when it becomes selected.
    var burstFx = ['✦', '♥', '✧', '•', '✦'], burstCol = ['#C58C91', '#7E3A55', '#E2A65A', '#682D43'];
    document.addEventListener('click', function (e) {
        var el = e.target.closest && e.target.closest('.rv-burst');
        if (!el || reduce) return;
        var x = e.clientX, y = e.clientY;
        if (!x && !y) { var rc = el.getBoundingClientRect(); x = rc.left + rc.width / 2; y = rc.top + rc.height / 2; }
        setTimeout(function () {
            if (!el.classList.contains('is-on')) return;
            for (var i = 0; i < 12; i++) {
                var p = document.createElement('span'), a = Math.PI * 2 * i / 12 + Math.random() * .5, d = 40 + Math.random() * 40;
                p.className = 'rv-pop'; p.textContent = burstFx[i % burstFx.length];
                p.style.left = x + 'px'; p.style.top = y + 'px'; p.style.color = burstCol[i % burstCol.length];
                p.style.fontSize = (10 + Math.random() * 10) + 'px';
                p.style.setProperty('--x', Math.cos(a) * d + 'px'); p.style.setProperty('--y', Math.sin(a) * d + 'px');
                p.style.setProperty('--r', (Math.random() * 300 - 150) + 'deg');
                document.body.appendChild(p);
                setTimeout(function (n) { return function () { n.remove(); }; }(p), 850);
            }
            if (navigator.vibrate) { try { navigator.vibrate(8); } catch (err) {} }
        }, 30);
    });

    /* ---- canvas fireworks ---- */
    var cv, ctx, cv2, ctx2, parts = [], rockets = [], raf = null, until = 0, spawnEvery = 0, lastSpawn = 0, soft = false;
    function ensureCanvas() {
        if (cv) return;
        cv = document.createElement('canvas'); cv.id = 'rv-fx'; cv.setAttribute('aria-hidden', 'true');
        document.body.appendChild(cv); ctx = cv.getContext('2d');
        cv2 = document.createElement('canvas'); cv2.id = 'rv-fx2'; cv2.setAttribute('aria-hidden', 'true');
        document.body.appendChild(cv2); ctx2 = cv2.getContext('2d'); size();
        window.addEventListener('resize', size);
    }
    function size() { if (!cv) return; var d = window.devicePixelRatio || 1; [[cv, ctx], [cv2, ctx2]].forEach(function (c) { c[0].width = innerWidth * d; c[0].height = innerHeight * d; c[1].setTransform(d, 0, 0, d, 0, 0); }); }
    function launch() {
        var x = innerWidth * (.15 + Math.random() * .7);
        rockets.push({ x: x, y: innerHeight + 10, vx: (Math.random() - .5) * 1.5, vy: -(innerHeight / 75) - Math.random() * 3,
                       ty: innerHeight * (.12 + Math.random() * .35), c: pal[Math.floor(Math.random() * pal.length)] });
    }
    function explode(r) {
        var n = soft ? 40 : 70 + Math.floor(Math.random() * 40), c2 = pal[Math.floor(Math.random() * pal.length)], ring = Math.random() < .35;
        for (var i = 0; i < n; i++) {
            var a = Math.PI * 2 * i / n, sp = ring ? 4.2 : Math.random() * 5 + 1;
            parts.push({ x: r.x, y: r.y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, life: 1, decay: .010 + Math.random() * .012,
                         c: i % 3 ? r.c : c2, s: 1.6 + Math.random() * 1.6, tw: Math.random() < .3 });
        }
        for (var k = 0; k < 14; k++) { // crackle sparks
            parts.push({ x: r.x, y: r.y, vx: (Math.random() - .5) * 2.5, vy: (Math.random() - .5) * 2.5, life: 1, decay: .03, c: '#F0C27B', s: 1.1, tw: true });
        }
    }
    function tick(t) {
        ctx.globalCompositeOperation = 'destination-out';
        ctx.fillStyle = 'rgba(0,0,0,.22)'; ctx.fillRect(0, 0, innerWidth, innerHeight);
        ctx.globalCompositeOperation = blend;
        ctx2.clearRect(0, 0, innerWidth, innerHeight);
        if (t < until && t - lastSpawn > spawnEvery) { launch(); if (!soft && Math.random() < .45) launch(); lastSpawn = t; }
        for (var i = rockets.length - 1; i >= 0; i--) {
            var r = rockets[i]; r.x += r.vx; r.y += r.vy; r.vy += .06;
            ctx.strokeStyle = 'rgba(226,166,90,.7)'; ctx.lineWidth = 2; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(r.x - r.vx * 3, r.y - r.vy * 3); ctx.lineTo(r.x, r.y); ctx.stroke();
            ctx.fillStyle = r.c; ctx.beginPath(); ctx.arc(r.x, r.y, 2.4, 0, 7); ctx.fill();
            if (r.y <= r.ty || r.vy >= -.5) { explode(r); rockets.splice(i, 1); }
        }
        for (var j = parts.length - 1; j >= 0; j--) {
            var p = parts[j];
            if (p.k === 'paper' || p.k === 'petal') {
                p.ph += p.sp; p.rot += p.vr;
                if (p.k === 'paper') { p.vx *= .985; p.vy = Math.min(p.vy * .985 + .11, 3.2); p.x += p.vx + Math.sin(p.ph) * .6; }
                else { p.x += p.vx + Math.sin(p.ph) * .9; }
                p.y += p.vy;
                if (p.y > innerHeight + 30) { parts.splice(j, 1); continue; }
                ctx2.save(); ctx2.translate(p.x, p.y); ctx2.rotate(p.rot); ctx2.globalAlpha = p.a;
                ctx2.fillStyle = p.c;
                if (p.k === 'paper') {
                    ctx2.scale(1, Math.cos(p.ph)); // flutter
                    if (p.curl) { ctx2.strokeStyle = p.c; ctx2.lineWidth = 2.4; ctx2.beginPath(); ctx2.arc(0, 0, p.w, 0, Math.PI * 1.3); ctx2.stroke(); }
                    else ctx2.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                } else {
                    ctx2.scale(1, .55 + .45 * Math.abs(Math.cos(p.ph)));
                    ctx2.beginPath(); ctx2.moveTo(0, -p.h); ctx2.bezierCurveTo(p.w, -p.h * .4, p.w * .6, p.h * .7, 0, p.h); ctx2.bezierCurveTo(-p.w * .6, p.h * .7, -p.w, -p.h * .4, 0, -p.h); ctx2.fill();
                }
                ctx2.restore(); continue;
            }
            p.x += p.vx; p.y += p.vy; p.vx *= .975; p.vy = p.vy * .975 + .05; p.life -= p.decay;
            if (p.life <= 0) { parts.splice(j, 1); continue; }
            ctx.globalAlpha = p.tw ? p.life * (Math.random() * .6 + .4) : p.life;
            ctx.fillStyle = p.c; ctx.beginPath(); ctx.arc(p.x, p.y, p.s, 0, 7); ctx.fill();
        }
        ctx.globalAlpha = 1;
        if (t < until || rockets.length || parts.length) { raf = requestAnimationFrame(tick); }
        else { ctx.clearRect(0, 0, innerWidth, innerHeight); ctx2.clearRect(0, 0, innerWidth, innerHeight); raf = null; }
    }
    function fireworks(rate, ms, gentle, night) {
        if (reduce) return;
        ensureCanvas(); soft = !!gentle;
        pal = night ? palNight : palLight; blend = night ? 'lighter' : 'source-over';
        var now = performance.now();
        until = Math.max(until, now + ms); spawnEvery = 1000 / rate; lastSpawn = 0;
        if (!raf) raf = requestAnimationFrame(tick);
    }

    // Paper confetti cannon from the envelope (4–5★) and slow rose petals (1–3★).
    function cannon(n) {
        var env = document.querySelector('.rv-env'), r = env ? env.getBoundingClientRect() : { left: innerWidth / 2, width: 0, top: innerHeight / 2 };
        var cx = r.left + r.width / 2, cy = Math.max(80, r.top + 40), cols = ['#F3E8DC', '#C58C91', '#E2A65A', '#F0C27B', '#7E3A55', '#E9B7A8'];
        for (var i = 0; i < n; i++) {
            var a = -Math.PI / 2 + (Math.random() - .5) * 1.9, v = 7 + Math.random() * 9;
            parts.push({ k: 'paper', x: cx + (Math.random() - .5) * 60, y: cy, vx: Math.cos(a) * v, vy: Math.sin(a) * v,
                w: 6 + Math.random() * 6, h: 9 + Math.random() * 8, rot: Math.random() * 6, vr: (Math.random() - .5) * .25,
                ph: Math.random() * 6, sp: .1 + Math.random() * .15, c: cols[i % cols.length], a: 1, curl: Math.random() < .18 });
        }
    }
    function petals(n) {
        var cols = ['#C58C91', '#E9B7A8', '#D9A3A8', '#F3E8DC', '#B87A84'];
        for (var i = 0; i < n; i++) {
            parts.push({ k: 'petal', x: Math.random() * innerWidth, y: -20 - Math.random() * innerHeight * .9, vx: .2 + Math.random() * .5, vy: .7 + Math.random() * .9,
                w: 6 + Math.random() * 5, h: 8 + Math.random() * 6, rot: Math.random() * 6, vr: (Math.random() - .5) * .03,
                ph: Math.random() * 6, sp: .02 + Math.random() * .03, c: cols[i % cols.length], a: .85 });
        }
    }
    function run() { ensureCanvas(); if (!raf) raf = requestAnimationFrame(tick); }

    // Called from the thank-you section (x-effect). Big show for 4–5★, a softer, shorter one for the rest.
    var celebrated = false;
    window.rvCelebrate = function (good) {
        if (celebrated) return; celebrated = true;
        if (reduce) return;
        if (good) {
            // timed with the envelope: seal → flap → letter rises → confetti + a few champagne bursts
            setTimeout(function () { blend = 'source-over'; cannon(150); run(); }, 1500);
            setTimeout(function () { fireworks(1.4, 3600, true, true); }, 2100);
            setTimeout(function () { cannon(90); run(); }, 3800);
        } else {
            setTimeout(function () { blend = 'source-over'; petals(26); run(); }, 1300);
        }
    };
})();
</script>
@endsection

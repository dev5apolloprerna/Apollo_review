# Apollo Review — Front page redesign

apollo-review/
├── index.html      Page markup (all sections)
├── css/style.css   Palette, type, layout, animations, responsive
└── js/
    ├── scene.js    Three.js hero: particle nebula → star → QR grid
    └── main.js     Loader, cursor, magnetic buttons, tilt, scroll effects, demo card

Palette: Midnight Plum #682D43 · Champagne #F3E8DC · Dusty Rose #C58C91
Fonts (Google Fonts): Fraunces · Hanken Grotesk · JetBrains Mono
Three.js r160 loads from unpkg via an import map — no build step.

Run: upload the folder as-is, or locally `python3 -m http.server` and open http://localhost:8000
(ES modules need a server; opening index.html by double-click won't load the 3D scene.)

Links use relative paths (register/, login/, blog/ …) — update them to your real URLs.

V4: creative.js adds interactive journey, industry previews and CSS dimensional illustrations. QR graphics and review drafts are illustrative.

V6: a companion 3D star flies down the whole page between sections (comet trail, scroll-driven spin), hero headline is layered 3D type that follows the cursor.
V5: js/depth.js + css/depth.css add a glossy 3D hero star with orbit rings and shards (Three.js), scroll-driven perspective tilt on cards, parallax layers, skewing marquee, 3D footer wordmark, scroll progress bar and click bursts. Remove those two files and their tags in index.html to return to V4.

V7: js/sections.js + css/sections.css rebuild three sections: How it works (pinned 3D drum turned by scroll), Features (3D block terrain that rises toward the cursor), Industries (steerable 3D sphere of links). They read their text from the original markup in index.html.

V8: css/v8.css + js/v8.js (loaded last) redesign: "See it in action" (pinned answer slips + feedback ticket),
How it works (postcard trail on a scroll-drawn path, no numbers), tighter Features, premium Industries,
hanging price tags, partner client-card deck, floating-questions contact block, rose footer
(Company incl. FAQs · Legal · More policies · Support). Section tags have no numbers; headings use
grotesk + soft-serif italic with a hand-drawn underline. creative.js now only keeps the FAQ accordion;
the old How-it-works drum was removed from sections.js.

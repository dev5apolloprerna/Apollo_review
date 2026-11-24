{{--
  Front-end assets.
  - If `npm run build` has been run (public/build/manifest.json) or `npm run dev` is running (public/hot), use Vite.
  - Otherwise fall back to CDN builds of Tailwind, Alpine, Chart.js and SortableJS so the app works without Node.js.
    For production, run `npm install && npm run build` (faster, no third-party CDN).
--}}
@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script src="https://cdn.tailwindcss.com/3.4.15?plugins=forms,typography"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                colors: { brand: { 50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe', 500: '#6366f1', 600: '#4f46e5', 700: '#4338ca', 800: '#3730a3', 900: '#312e81' } },
            } },
        };
    </script>
    <style type="text/tailwindcss">
        @layer components {
            .btn { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed; }
            .btn-primary { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition bg-brand-600 text-white hover:bg-brand-700 disabled:opacity-50; }
            .btn-secondary { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50 disabled:opacity-50; }
            .btn-danger { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition bg-rose-600 text-white hover:bg-rose-700; }
            .btn-sm { @apply px-3 py-1.5 text-xs; }
            .input { @apply block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500; }
            .label { @apply mb-1 block text-sm font-medium text-slate-700; }
            .help { @apply mt-1 text-xs text-slate-500; }
            .card { @apply rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200; }
            .badge { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium; }
            .badge-green { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20; }
            .badge-amber { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-amber-600/20; }
            .badge-red { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-rose-50 text-rose-700 ring-1 ring-rose-600/20; }
            .badge-gray { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-slate-100 text-slate-700; }
            .badge-blue { @apply inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-brand-50 text-brand-700 ring-1 ring-brand-600/20; }
            .table { @apply min-w-full divide-y divide-slate-200 text-sm; }
            .table th { @apply whitespace-nowrap bg-slate-50 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-500; }
            .table td { @apply whitespace-nowrap px-3 py-2 text-slate-700; }
            .h1 { @apply text-2xl font-bold tracking-tight text-slate-900; }
            .h2 { @apply text-lg font-semibold text-slate-900; }
            .muted { @apply text-sm text-slate-500; }
        }
    </style>
    <style>[x-cloak] { display: none !important; }</style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js"></script>
    <script src="{{ asset('js/apollo.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
@endif

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Sortable from 'sortablejs';

window.Alpine = Alpine;
window.Chart = Chart;
window.Sortable = Sortable;

/** Drag-and-drop ordering: <ul data-sortable="POST-URL"> with <li data-id="..."> children. */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-sortable]').forEach((el) => {
        Sortable.create(el, {
            handle: '[data-handle]',
            animation: 150,
            onEnd: () => {
                const ids = [...el.querySelectorAll('[data-id]')].map((li) => li.dataset.id);
                fetch(el.dataset.sortable, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ ids }),
                });
            },
        });
    });

    document.querySelectorAll('canvas[data-chart]').forEach((c) => new Chart(c, JSON.parse(c.dataset.chart)));

    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('submit', (e) => {
            if (!window.confirm(el.dataset.confirm)) e.preventDefault();
        });
    });
});

Alpine.start();

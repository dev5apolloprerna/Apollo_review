{{--
    Country → State / GST switch (signup and reseller "Add customer").
    India (or empty): the State list and the GST number are shown. Any other country: a typed State box
    (#state_text) replaces the list, and the GST number is hidden and cleared (a GSTIN is Indian only).
    Expects #country, #state (select), #state_text (input) and an element with data-gst-field around the GST number.
--}}
<script>
(function () {
    function setup() {
        var country = document.getElementById('country'), list = document.getElementById('state'), text = document.getElementById('state_text');
        if (!country || !list || !text) return;
        var gst = document.querySelector('[data-gst-field]');
        var isIndia = function (v) { v = (v || '').trim().toLowerCase(); return v === '' || ['india', 'bharat', 'in', 'ind'].indexOf(v) !== -1; };
        // setProperty(..., 'important'): some form styles force display on inputs.
        var show = function (el, on) { if (!el) return; var box = el.closest('[data-state-box]') || el; if (on) box.style.removeProperty('display'); else box.style.setProperty('display', 'none', 'important'); };
        var apply = function () {
            var india = isIndia(country.value);
            list.disabled = !india; text.disabled = india;
            show(list, india); show(text, !india);
            if (gst) {
                show(gst, india);
                var g = gst.querySelector('input'); if (g) { g.disabled = !india; if (!india) g.value = ''; }
            }
        };
        country.addEventListener('input', apply);
        apply();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup); else setup();
})();
</script>

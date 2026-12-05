/*
 * Theme switcher: accent colour, top bar style and sidebar style.
 * The choice is kept in localStorage and set as data-* attributes on <html>;
 * theme-modern.css turns those into colours. base.html.twig applies the
 * saved choice in <head> before the page is drawn, so there is no flash.
 */
(function () {
    var KEY = 'tbTheme';
    var DEFAULTS = { style: 'colorful', accent: 'blue', topbar: 'accent', sidebar: 'light' };
    var ACCENTS = [
        ['blue', '#2563eb'], ['indigo', '#4f46e5'], ['teal', '#0d9488'], ['green', '#16a34a'],
        ['purple', '#7c3aed'], ['rose', '#e11d48'], ['orange', '#ea580c'], ['slate', '#475569']
    ];
    var STYLES = [['light', 'Light'], ['dark', 'Dark'], ['accent', 'Colour']];

    function load() {
        var saved = {};
        try { saved = JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) {}
        return {
            style: saved.style || DEFAULTS.style,
            accent: saved.accent || DEFAULTS.accent,
            topbar: saved.topbar || DEFAULTS.topbar,
            sidebar: saved.sidebar || DEFAULTS.sidebar
        };
    }
    function apply(t) {
        var root = document.documentElement;
        root.setAttribute('data-style', t.style);
        root.setAttribute('data-accent', t.accent);
        root.setAttribute('data-topbar', t.topbar);
        root.setAttribute('data-sidebar', t.sidebar);
    }
    function save(t) {
        try { localStorage.setItem(KEY, JSON.stringify(t)); } catch (e) {}
    }

    var theme = load();
    apply(theme);

    // module of the current page (first URL segment), e.g. tb-mod-accounting,
    // so module-wide layouts can be scoped in CSS
    (function () {
        var seg = (location.pathname.split('/')[1] || '').replace(/[^a-z0-9-]/gi, '').toLowerCase();
        if (seg) { document.documentElement.classList.add('tb-mod-' + seg); }
    })();

    function build() {
        if (document.getElementById('tb-theme-panel')) { return; }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.id = 'tb-theme-toggle';
        btn.title = 'Theme colours';
        btn.innerHTML = '<i class="fa fa-paint-brush"></i>';

        var panel = document.createElement('div');
        panel.id = 'tb-theme-panel';
        panel.setAttribute('hidden', '');

        var html = '<div class="tb-tp-head">Theme<button type="button" class="tb-tp-close" aria-label="Close">&times;</button></div>';
        html += '<div class="tb-tp-label">Style</div><div class="tb-tp-seg">'
            + '<button type="button" data-key="style" data-val="colorful">Colourful</button>'
            + '<button type="button" data-key="style" data-val="minimal">Minimal</button></div>';
        html += '<div class="tb-tp-label">Accent colour</div><div class="tb-tp-swatches">';
        ACCENTS.forEach(function (a) {
            html += '<button type="button" class="tb-tp-swatch" data-key="accent" data-val="' + a[0] + '" title="' + a[0] + '" style="background:' + a[1] + '"></button>';
        });
        html += '</div>';
        [['topbar', 'Top bar'], ['sidebar', 'Sidebar']].forEach(function (g) {
            html += '<div class="tb-tp-label">' + g[1] + '</div><div class="tb-tp-seg">';
            STYLES.forEach(function (s) {
                html += '<button type="button" data-key="' + g[0] + '" data-val="' + s[0] + '">' + s[1] + '</button>';
            });
            html += '</div>';
        });
        html += '<button type="button" class="tb-tp-reset">Reset to default</button>';
        panel.innerHTML = html;

        document.body.appendChild(btn);
        document.body.appendChild(panel);

        function mark() {
            var opts = panel.querySelectorAll('[data-key]');
            for (var i = 0; i < opts.length; i++) {
                var o = opts[i];
                o.classList.toggle('is-on', theme[o.getAttribute('data-key')] === o.getAttribute('data-val'));
            }
        }
        mark();

        btn.addEventListener('click', function () {
            if (panel.hasAttribute('hidden')) { panel.removeAttribute('hidden'); } else { panel.setAttribute('hidden', ''); }
        });
        panel.addEventListener('click', function (e) {
            var t = e.target.closest('button');
            if (!t) { return; }
            if (t.classList.contains('tb-tp-close')) { panel.setAttribute('hidden', ''); return; }
            if (t.classList.contains('tb-tp-reset')) {
                theme = { style: DEFAULTS.style, accent: DEFAULTS.accent, topbar: DEFAULTS.topbar, sidebar: DEFAULTS.sidebar };
            } else if (t.hasAttribute('data-key')) {
                theme[t.getAttribute('data-key')] = t.getAttribute('data-val');
            } else {
                return;
            }
            apply(theme);
            save(theme);
            mark();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { panel.setAttribute('hidden', ''); }
        });
    }

    /*
     * Status tabs (All / Created / Done ...) sit at the top of a panel body.
     * Move them into the panel's header bar, between the title and the
     * buttons, so the header, tabs and actions share one line. The links
     * themselves are unchanged.
     */
    function tabsIntoHeader() {
        var panels = document.querySelectorAll('.page-content .portlet.box');
        for (var i = 0; i < panels.length; i++) {
            var title = panels[i].querySelector(':scope > .portlet-title');
            var body = panels[i].querySelector(':scope > .portlet-body');
            if (!title || !body || title.querySelector('.tabs')) { continue; }
            var tabs = body.querySelectorAll('.tabs');
            if (tabs.length !== 1) { continue; }
            var caption = title.querySelector(':scope > .caption');
            title.insertBefore(tabs[0], caption ? caption.nextSibling : title.firstChild);
            title.classList.add('has-tabs');
        }
    }

    /*
     * Payment-method dropdowns (Cash / Bank / Mobile ...) shown as tabs.
     * The real <select> stays in the form (hidden) and keeps the value; a
     * click sets it and fires "change" so the page's own handlers (which
     * show the bank / mobile fields) run exactly as before.
     */
    // select.tb-method-tabs: any other method select that opts in; its
    // data-tb-default names the tab to start on (default: Cash)
    var METHOD_SELECT = 'select.transactionMethod, select[id$="_transactionMethod"], select.tb-method-tabs';

    function methodTabs(root) {
        var selects = (root || document).querySelectorAll(METHOD_SELECT);
        for (var i = 0; i < selects.length; i++) {
            var sel = selects[i];
            if (sel.dataset.tbTabs || sel.multiple) { continue; }
            var opts = [];
            for (var j = 0; j < sel.options.length; j++) {
                if (sel.options[j].value !== '') { opts.push(sel.options[j]); }
            }
            if (opts.length < 2 || opts.length > 6) { continue; }
            sel.dataset.tbTabs = '1';

            // nothing chosen yet: default to Cash, or the select's data-tb-default
            // (or the first real option)
            if (sel.value === '') {
                var def = opts[0];
                var want = (sel.dataset.tbDefault || 'cash').toLowerCase();
                for (var d = 0; d < opts.length; d++) {
                    if (opts[d].text.trim().toLowerCase() === want) { def = opts[d]; break; }
                }
                sel.value = def.value;
                if (window.jQuery) { window.jQuery(sel).trigger('change'); }
                else { sel.dispatchEvent(new Event('change', { bubbles: true })); }
            }

            var bar = document.createElement('div');
            bar.className = 'tb-seg-tabs';
            bar.setAttribute('role', 'tablist');
            opts.forEach(function (o) {
                var b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('role', 'tab');
                b.dataset.value = o.value;
                b.textContent = o.text;
                bar.appendChild(b);
            });
            sel.parentNode.insertBefore(bar, sel.nextSibling);
            sel.classList.add('tb-seg-source');

            (function (sel, bar) {
                function sync() {
                    var btns = bar.querySelectorAll('button');
                    for (var k = 0; k < btns.length; k++) {
                        var on = btns[k].dataset.value === sel.value;
                        btns[k].classList.toggle('is-on', on);
                        btns[k].setAttribute('aria-selected', on ? 'true' : 'false');
                    }
                }
                bar.addEventListener('click', function (e) {
                    var b = e.target.closest('button');
                    if (!b || b.dataset.value === sel.value) { return; }
                    sel.value = b.dataset.value;
                    if (window.jQuery) { window.jQuery(sel).trigger('change'); }
                    else { sel.dispatchEvent(new Event('change', { bubbles: true })); }
                    sync();
                });
                sel.addEventListener('change', sync);
                if (window.jQuery) { window.jQuery(sel).on('change', sync); }
                sync();
            })(sel, bar);
        }
    }

    /*
     * A form's action bar (.form-actions, not a heading) that ends its panel
     * becomes the panel footer: edge to edge along the bottom, however deep
     * the template nests it. Its edges are stretched to the panel body's
     * edges by measuring both.
     */
    function lastVisibleIn(container, el) {
        // true when nothing visible follows el inside container
        var walker = el;
        while (walker && walker !== container) {
            var sib = walker.nextElementSibling;
            while (sib) {
                if (sib.offsetHeight > 0 && !/^(SCRIPT|STYLE|INPUT)$/.test(sib.tagName)) { return false; }
                sib = sib.nextElementSibling;
            }
            walker = walker.parentElement;
        }
        return walker === container;
    }

    function actionBarFooters(root) {
        var bars = (root || document).querySelectorAll('.page-content .form-actions, .dialogModal .form-actions');
        for (var i = 0; i < bars.length; i++) {
            var bar = bars[i];
            if (bar.querySelector(':scope > .portlet-title') || !bar.offsetHeight) { continue; }
            var body = bar.closest('.portlet.box > .portlet-body');
            if (!body || !lastVisibleIn(body, bar)) { continue; }
            bar.classList.add('tb-panel-footer');
            var b = body.getBoundingClientRect(), r = bar.getBoundingClientRect();
            var cs = getComputedStyle(body), bs = getComputedStyle(bar);
            // how far the bar still is from the body's inner edges
            var left = r.left - (b.left + parseFloat(cs.borderLeftWidth));
            var right = (b.right - parseFloat(cs.borderRightWidth)) - r.right;
            var bottom = (b.bottom - parseFloat(cs.borderBottomWidth)) - r.bottom;
            // move it by that much from where its margins put it now
            bar.style.setProperty('margin-left', (parseFloat(bs.marginLeft) - left) + 'px', 'important');
            bar.style.setProperty('margin-right', (parseFloat(bs.marginRight) - right) + 'px', 'important');
            bar.style.setProperty('margin-bottom', (parseFloat(bs.marginBottom) - bottom) + 'px', 'important');
        }
    }

    /*
     * The legacy Metronic script writes an inline "min-height: <window
     * height>px !important" on .page-content, ignoring the fixed top bar, so
     * every short page scrolled by ~43px. Size it to what is left below the
     * point where the content starts. Runs after Metronic (and again after
     * resizes, which Metronic also handles).
     */
    function fitContentHeight() {
        var pc = document.querySelector('.page-content');
        if (!pc) { return; }
        var top = pc.getBoundingClientRect().top + window.pageYOffset;
        var h = Math.max(0, window.innerHeight - top);
        pc.style.setProperty('min-height', h + 'px', 'important');
    }

    function ready() {
        build();
        tabsIntoHeader();
        methodTabs();
        actionBarFooters();
        fitContentHeight();
        setTimeout(fitContentHeight, 300);   // after Metronic's own sizing
        window.addEventListener('load', fitContentHeight);
        window.addEventListener('resize', function () {
            actionBarFooters();
            setTimeout(fitContentHeight, 100);
        });
        // forms loaded later into the pop-up (.dialogModal) get tabs too
        if (window.MutationObserver) {
            new MutationObserver(function (list) {
                for (var m = 0; m < list.length; m++) {
                    for (var n = 0; n < list[m].addedNodes.length; n++) {
                        var node = list[m].addedNodes[n];
                        if (node.nodeType === 1 && (node.matches(METHOD_SELECT) || node.querySelector(METHOD_SELECT))) {
                            methodTabs(node.parentNode || document);
                        }
                        if (node.nodeType === 1 && node.querySelector && node.querySelector('.form-actions')) {
                            setTimeout(actionBarFooters, 50);
                        }
                    }
                }
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready);
    } else {
        ready();
    }
})();

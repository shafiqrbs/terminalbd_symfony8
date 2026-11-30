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

    function ready() {
        build();
        tabsIntoHeader();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready);
    } else {
        ready();
    }
})();

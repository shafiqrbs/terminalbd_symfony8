/*
 * PDF and Print for every report page (MIS layout and admin report pages).
 *
 *   <script src="/assets/js/report-export.js" data-pdf-url="{{ path('report_pdf') }}"
 *           data-token="{{ csrf_token('report_pdf') }}" [data-add-buttons]></script>
 *
 * Buttons: any element with [data-report-pdf] or [data-report-print]. With
 * data-add-buttons (admin report pages) a PDF + Print pair is added to the page
 * header. Both take the report as it is on screen, so filters and AJAX-loaded
 * tables are included, drop the filter form and buttons, and either post it to
 * /report-pdf (App\Report\Controller\ReportPdfController) or print it.
 * Also: empty startDate / endDate date filters show today.
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var config = {
        pdfUrl: script ? script.getAttribute('data-pdf-url') : '',
        token: script ? script.getAttribute('data-token') : '',
        addButtons: script ? script.hasAttribute('data-add-buttons') : false
    };

    function hasContent(el) {
        return el && !el.closest('#print-container') && el.textContent.trim() !== '';
    }

    /* the part of the page that is the report */
    function reportRoot() {
        var candidates = [
            document.querySelector('[data-report-root]'),
            document.getElementById('print-area'),
            document.getElementById('pdf-area'),
            document.querySelector('.page-content > .container-fluid'),
            document.querySelector('.page-content')
        ];
        for (var i = 0; i < candidates.length; i++) {
            if (hasContent(candidates[i])) { return candidates[i]; }
        }
        return null;
    }

    function companyName() {
        return (document.title.split('|')[0] || '').trim();
    }

    function reportTitle() {
        var el = document.querySelector('.print-header p + p, #pdf-area .col-md-4.text-center p + p, .page-content h3.page-title, .page-content h3[class$="-title"], .page-content .portlet-title .caption');
        var text = el ? el.textContent : document.title;
        return text.replace(/^\s*name of report\s*:\s*/i, '').replace(/\s+/g, ' ').trim() || 'Report';
    }

    /* a copy of the report without filters, buttons, page header and pagination */
    function cleanCopy() {
        var root = reportRoot();
        if (!root) { return null; }
        var copy = root.cloneNode(true);
        copy.removeAttribute('id');
        // a form that holds the report table: keep the table, drop the form tag
        copy.querySelectorAll('form').forEach(function (form) {
            if (form.querySelector('table')) {
                while (form.firstChild) { form.parentNode.insertBefore(form.firstChild, form); }
            }
            form.remove();
        });
        copy.querySelectorAll([
            '.print-bar', '.search-form', '.no-print', '.hidden-print', '.hide', '.loader-double', '#print-container',
            'h3.page-title', 'h3[class$="-title"]', 'ul.breadcrumb', '.tb-report-actions',
            '.pagination', '.dataTables_paginate', '.dataTables_length', '.dataTables_filter', '.dataTables_info',
            '.select2-container', '.select2-drop', '.btn', 'button', 'input', 'select', 'textarea',
            'script', 'style', 'iframe', '.actions', '.tools', '[data-report-skip]'
        ].join(',')).forEach(function (el) { el.remove(); });

        // reports without their own title block get company + report name
        if (!copy.querySelector('.print-header, .col-md-4.text-center')) {
            var title = document.createElement('div');
            title.className = 'tb-pdf-title';
            var company = document.createElement('p');
            var strong = document.createElement('strong');
            strong.textContent = companyName();
            company.appendChild(strong);
            var name = document.createElement('p');
            name.textContent = reportTitle();
            title.appendChild(company);
            title.appendChild(name);
            copy.insertBefore(title, copy.firstChild);
        }
        return copy;
    }

    function isWide(copy) {
        var widest = 0;
        copy.querySelectorAll('tr').forEach(function (tr) {
            var cols = 0;
            for (var i = 0; i < tr.children.length; i++) { cols += parseInt(tr.children[i].getAttribute('colspan') || '1', 10); }
            if (cols > widest) { widest = cols; }
        });
        return widest >= 7;
    }

    function pdf(button) {
        var copy = cleanCopy();
        if (!copy || !config.pdfUrl) { return; }
        var now = new Date();
        var two = function (n) { return String(n).padStart(2, '0'); };
        var printedAt = two(now.getDate()) + '-' + two(now.getMonth() + 1) + '-' + now.getFullYear() + ' ' + two(now.getHours()) + ':' + two(now.getMinutes());
        var form = document.createElement('form');
        form.method = 'post';
        form.action = config.pdfUrl;
        form.style.display = 'none';
        [['_token', config.token], ['title', reportTitle()], ['printedAt', printedAt],
            ['orientation', isWide(copy) ? 'landscape' : 'portrait'], ['html', copy.innerHTML]]
            .forEach(function (pair) {
                var input = document.createElement('textarea');
                input.name = pair[0];
                input.value = pair[1];
                form.appendChild(input);
            });
        document.body.appendChild(form);
        if (button) {
            button.classList.add('is-busy');
            setTimeout(function () { button.classList.remove('is-busy'); }, 4000);
        }
        form.submit();
        setTimeout(function () { form.remove(); }, 1000);
    }

    function print() {
        var copy = cleanCopy();
        if (!copy) { window.print(); return; }
        var old = document.getElementById('tb-report-print');
        if (old) { old.remove(); }
        var holder = document.createElement('div');
        holder.id = 'tb-report-print';
        holder.appendChild(copy);
        document.body.appendChild(holder);
        if (window.jQuery && window.jQuery.fn.kinziPrint && document.body.classList.contains('body')) {
            // MIS layout: its own print plugin and print CSS
            holder.style.display = 'none';
            window.jQuery(copy).kinziPrint({importCSS: true});
            setTimeout(function () { holder.remove(); }, 3000);
        } else {
            // admin pages: theme-modern.css shows only #tb-report-print while printing
            document.documentElement.classList.add('tb-printing-report');
            window.print();
            document.documentElement.classList.remove('tb-printing-report');
            holder.remove();
        }
    }

    /* admin report pages: PDF + Print next to the date in the page header */
    function addButtons() {
        if (!config.addButtons || document.querySelector('[data-report-pdf]')) { return; }
        var header = document.querySelector('.page-content ul.breadcrumb');
        if (!header) { return; }
        var li = document.createElement('li');
        li.className = 'pull-right tb-report-actions';
        li.innerHTML = '<a href="#" class="btn mini" data-report-pdf title="Download this report as a PDF"><i class="icon-file"></i> PDF</a>'
            + '<a href="#" class="btn mini" data-report-print title="Print this report"><i class="icon-print"></i> Print</a>';
        var date = header.querySelector(':scope > li.pull-right');
        header.insertBefore(li, date ? date.nextSibling : null);
    }

    /* empty start / end date filters show today */
    function defaultDates() {
        var now = new Date();
        var today = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        document.querySelectorAll('input[type="date"][name="startDate"], input[type="date"][name="endDate"], input[type="date"][name$="[startDate]"], input[type="date"][name$="[endDate]"]')
            .forEach(function (input) {
                if (!input.value && !input.hasAttribute('data-no-default')) { input.value = today; }
            });
        // date + time filters (Hospital reports): the whole of today
        document.querySelectorAll('input[type="datetime-local"][name="startDate"], input[type="datetime-local"][name="endDate"]')
            .forEach(function (input) {
                if (!input.value && !input.hasAttribute('data-no-default')) {
                    input.value = today + (input.name === 'startDate' ? 'T00:00' : 'T23:59');
                }
            });
    }

    document.addEventListener('click', function (event) {
        var pdfButton = event.target.closest('[data-report-pdf]');
        var printButton = event.target.closest('[data-report-print]');
        if (pdfButton) { event.preventDefault(); event.stopImmediatePropagation(); pdf(pdfButton); }
        if (printButton) { event.preventDefault(); event.stopImmediatePropagation(); print(); }
    }, true);

    function ready() { addButtons(); defaultDates(); }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready);
    } else {
        ready();
    }

    window.tbReport = {pdf: pdf, print: print};
})();

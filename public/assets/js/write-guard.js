/*
 * Sends the write_guard CSRF token with requests to routes that change data
 * (see App\Security\WriteRouteGuard). The server refuses those routes
 * without the token, so loading the bare URL - a prefetch, a crawler, an
 * <img src> on another site - no longer deletes or approves anything.
 *
 *  - every same-origin jQuery AJAX request carries the X-CSRF-Token header;
 *  - a click on a plain link to one of those routes is sent as a POST form
 *    with the token, instead of a GET.
 *
 * window.writeGuard = {token, base, patterns} is set in base.html.twig.
 */
(function ($, cfg) {
    if (!$ || !cfg || !cfg.token) {
        return;
    }

    $.ajaxPrefilter(function (options, originalOptions, jqXHR) {
        if (!options.crossDomain) {
            jqXHR.setRequestHeader('X-CSRF-Token', cfg.token);
        }
    });

    if (!cfg.patterns || !cfg.patterns.length) {
        return;
    }
    var base = (cfg.base || '').replace(/[.*+?^${}()|[\]\\\/]/g, '\\$&');
    var guarded = new RegExp('^' + base + '(?:' + cfg.patterns.join('|') + ')/?$');

    $(document).on('click', 'a[href]', function (e) {
        // Another handler took the click (AJAX button, confirm cancelled),
        // or the user opens the link in a new tab/window.
        if (e.isDefaultPrevented() || e.which > 1 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }
        var link = this;
        if (link.host !== window.location.host || !guarded.test(link.pathname)) {
            return;
        }
        e.preventDefault();
        var form = $('<form method="post" style="display:none"></form>').attr('action', link.href);
        if (link.target) {
            form.attr('target', link.target);
        }
        $('<input type="hidden" name="_token">').val(cfg.token).appendTo(form);
        form.appendTo(document.body).trigger('submit');
    });
})(window.jQuery, window.writeGuard);

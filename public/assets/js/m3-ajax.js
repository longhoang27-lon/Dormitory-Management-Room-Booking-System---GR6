/**
 * Module 3 (Viet) progressive AJAX table filtering (Bonus Phase 5).
 * Enhances any <form class="filter-bar" data-ajax-filter> so searching/filtering
 * updates the table without reloading the whole page. Falls back to normal GET if JS is disabled.
 */
(function () {
    document.querySelectorAll('form[data-ajax-filter]').forEach(function (form) {
        var wrap = form.nextElementSibling;
        if (!wrap || !wrap.classList.contains('table-wrap')) {
            return;
        }

        function loadFiltered(url) {
            wrap.style.opacity = '0.55';
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var nextWrap = doc.querySelector('.table-wrap');
                    if (nextWrap) {
                        wrap.innerHTML = nextWrap.innerHTML;
                    }
                    // Keep export links (if any) in sync with current query string
                    var exportBtn = document.querySelector('[data-export-link]');
                    if (exportBtn) {
                        var parsed = new URL(url, window.location.origin);
                        exportBtn.href = exportBtn.dataset.exportLink + parsed.search;
                    }
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', url);
                    }
                })
                .catch(function () {
                    window.location.href = url;
                })
                .finally(function () {
                    wrap.style.opacity = '1';
                });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var params = new URLSearchParams(new FormData(form));
            var url = form.action + (params.toString() ? '?' + params.toString() : '');
            loadFiltered(url);
        });

        form.querySelectorAll('select').forEach(function (sel) {
            sel.addEventListener('change', function () {
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            });
        });
    });
})();

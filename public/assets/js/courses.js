/**
 * Course catalog: live search by name, department filter, sort and
 * pagination (6 per page), all without reloading the page.
 *
 * courses.php renders every card with data-name, data-department and
 * data-duration. This script re-orders, shows and hides those cards and
 * rebuilds the page links. It applies the same rules as the server
 * (app/catalog.php), so a copied address shows the same result for
 * someone without JavaScript.
 */
(function () {
    'use strict';

    var form = document.getElementById('catalog-filters');
    var grid = document.getElementById('course-grid');
    if (!form || !grid) return;

    var search = document.getElementById('course-search');
    var department = document.getElementById('course-department');
    var sort = document.getElementById('course-sort');
    var count = document.getElementById('results-count');
    var empty = document.getElementById('empty-state');
    var clear = document.getElementById('clear-filters');
    var pagination = document.getElementById('pagination');
    var perPage = parseInt(grid.getAttribute('data-per-page'), 10) || 6;
    var cards = Array.prototype.slice.call(grid.querySelectorAll('.course-card'));
    var page = parseInt(new URLSearchParams(window.location.search).get('page'), 10) || 1;
    var timer = null;

    // The no-JS sort form and its hidden mirror field are not needed with JavaScript.
    var mirror = form.querySelector('[data-sort-mirror]');
    if (mirror) mirror.remove();

    /** Lower case without accents: "eng" finds "Engineering", "cafe" finds "Café". */
    function fold(text) {
        return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    /** Same order as PHP's strcasecmp() for course names. */
    function byName(a, b) {
        var x = a.getAttribute('data-name').toLowerCase();
        var y = b.getAttribute('data-name').toLowerCase();
        return x < y ? -1 : x > y ? 1 : 0;
    }

    var sorters = {
        'name': byName,
        'name-desc': function (a, b) { return -byName(a, b); },
        'duration': function (a, b) {
            return (parseInt(a.getAttribute('data-duration'), 10) - parseInt(b.getAttribute('data-duration'), 10)) || byName(a, b);
        }
    };

    function pageLink(label, target, extra) {
        var link = document.createElement('a');
        link.href = '#';
        link.textContent = label;
        if (extra) link.className = extra;
        link.addEventListener('click', function (event) {
            event.preventDefault();
            page = target;
            render();
            // Move focus to the result count so keyboard and screen-reader users start at the new page.
            count.setAttribute('tabindex', '-1');
            count.focus({ preventScroll: true });
            grid.scrollIntoView({ block: 'start' });
        });
        return link;
    }

    function disabled(label) {
        var span = document.createElement('span');
        span.className = 'is-disabled';
        span.setAttribute('aria-disabled', 'true');
        span.textContent = label;
        return span;
    }

    function renderPagination(pages) {
        pagination.innerHTML = '';
        pagination.hidden = pages <= 1;
        if (pages <= 1) return;
        pagination.appendChild(page > 1 ? pageLink('Previous', page - 1) : disabled('Previous'));
        for (var n = 1; n <= pages; n++) {
            if (n === page) {
                var current = document.createElement('span');
                current.className = 'page-number';
                current.setAttribute('aria-current', 'page');
                current.innerHTML = '<span class="visually-hidden">Page </span>' + n;
                pagination.appendChild(current);
            } else {
                var link = pageLink(String(n), n, 'page-number');
                link.innerHTML = '<span class="visually-hidden">Page </span>' + n;
                pagination.appendChild(link);
            }
        }
        pagination.appendChild(page < pages ? pageLink('Next', page + 1) : disabled('Next'));
    }

    function render() {
        var query = fold(search.value.trim());
        var dept = department.value;
        var sortKey = sorters[sort.value] ? sort.value : 'name';

        // Re-order the cards in the grid.
        cards.sort(sorters[sortKey]).forEach(function (card) { grid.appendChild(card); });

        var matching = cards.filter(function (card) {
            return (!dept || card.getAttribute('data-department') === dept)
                && (!query || fold(card.getAttribute('data-name')).indexOf(query) !== -1);
        });
        var pages = Math.max(1, Math.ceil(matching.length / perPage));
        page = Math.min(Math.max(page, 1), pages);
        var onPage = matching.slice((page - 1) * perPage, page * perPage);

        cards.forEach(function (card) { card.hidden = onPage.indexOf(card) === -1; });
        count.textContent = matching.length + (matching.length === 1 ? ' course' : ' courses');
        empty.hidden = matching.length !== 0;
        renderPagination(pages);

        // Keep the address shareable, without a history entry per keystroke.
        var params = new URLSearchParams();
        if (search.value.trim()) params.set('q', search.value.trim());
        if (dept) params.set('department', dept);
        if (sortKey !== 'name') params.set('sort', sortKey);
        if (page > 1) params.set('page', String(page));
        window.history.replaceState(null, '', window.location.pathname + (params.toString() ? '?' + params.toString() : ''));
    }

    // Any change to the search or filters starts again from page 1.
    function refilter() { page = 1; render(); }

    search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(refilter, 120);
    });
    department.addEventListener('change', refilter);
    sort.addEventListener('change', refilter);
    form.addEventListener('submit', function (event) {
        event.preventDefault(); // the Search button filters in place
        refilter();
    });
    sort.form.addEventListener('submit', function (event) { event.preventDefault(); });

    clear.addEventListener('click', function (event) {
        event.preventDefault();
        search.value = '';
        department.value = '';
        sort.value = 'name';
        refilter();
        search.focus();
    });

    render();
})();

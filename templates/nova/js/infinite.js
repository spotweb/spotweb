// Loads the next page of spots when the end of the list comes into view;
// a "Load more" button stays as fallback while there is a next page.
(function () {
  function qs(sel, root) { return (root || document).querySelector(sel); }
  // Translated texts from the page header; this file isn't bundled
  function text(s) { return (window.spotwebText && window.spotwebText[s]) || s; }
  function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  var VIEWS = {
    cards: { list: '.cardsGrid', items: '.cardsGrid .spotCard', oldPager: '.cardsPager' },
    table: { list: 'table.spots tbody#spots', items: 'table.spots tbody#spots > tr:not(.noresults)', oldPager: 'table.footer' }
  };

  var view = null;
  var busy = false;
  var pager = null;
  var button = null;

  function nextPage() { var el = qs('#nextPage'); return el ? parseInt(el.value, 10) : -1; }
  function getURLParams() { var el = qs('#getURL'); return el ? el.value : ''; }

  function buildNextUrl() {
    var np = nextPage();
    if (!(np > 0)) { return null; }
    var base = new URL(window.location.href);
    base.hash = '';
    base.searchParams.set('direction', 'next');
    base.searchParams.set('pagenr', String(np));
    base.searchParams.set('view', view);
    // #getURL holds the server-side sort and filter parameters ('&key=val...')
    var extra = getURLParams();
    if (extra) {
      try {
        var tmp = new URL(base.origin + base.pathname + '?' + extra.replace(/^&+/, '').replace(/&amp;/g, '&'));
        // Keys like search[value][] repeat: replace them as a whole, keeping every value
        var keys = [];
        tmp.searchParams.forEach(function (v, k) { if (keys.indexOf(k) === -1) { keys.push(k); } });
        keys.forEach(function (k) { base.searchParams.delete(k); });
        tmp.searchParams.forEach(function (v, k) { base.searchParams.append(k, v); });
      } catch (e) {}
    }
    return base.toString();
  }

  function appendFrom(html) {
    var cfg = VIEWS[view];
    var tmp = document.createElement('div');
    tmp.innerHTML = html;
    var items = qsa(cfg.items, tmp);
    var fetched = items.length;
    var list = qs(cfg.list);
    // New spots shift the pages: skip ones already in the list
    var shown = {};
    qsa('a.spotlink', list).forEach(function (l) { shown[(l.getAttribute('href') || '').split('#')[0]] = true; });
    items = items.filter(function (n) {
      var l = n.querySelector('a.spotlink');
      return !l || !shown[(l.getAttribute('href') || '').split('#')[0]];
    });
    items.forEach(function (n) { list.appendChild(n); });
    // The first page gets its image tooltips in initSpotwebJs()
    if (window.jQuery && window.applyTipTip) { jQuery(items).find('.showTipTip a.spotlink').each(window.applyTipTip); }

    // The fetched page knows whether there is yet another page
    var npEl = tmp.querySelector('#nextPage');
    var cur = qs('#nextPage');
    if (cur) { cur.value = (npEl && fetched > 0) ? npEl.value : '0'; }
  }

  function updatePager() {
    if (!pager) { return; }
    pager.hidden = !(nextPage() > 0);
    button.textContent = busy ? text('Loading…') : text('Load more');
    button.setAttribute('aria-busy', busy ? 'true' : 'false');
  }

  function loadMore() {
    if (busy) { return; }
    var url = buildNextUrl();
    if (!url) { updatePager(); return; }
    busy = true;
    updatePager();
    var failed = false;
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
      .then(appendFrom)
      .catch(function () { failed = true; })
      .then(function () {
        busy = false;
        updatePager();
        // Re-observing fires again if the end is still near; after a failure "Load more" retries by hand
        if (observer && !failed && nextPage() > 0) { observer.unobserve(pager); observer.observe(pager); }
      });
  }

  var observer = null;

  // Called after closing a spot: the list is visible again, check the end once more
  window.novaRecheckPager = function () {
    if (observer && pager && nextPage() > 0) { observer.unobserve(pager); observer.observe(pager); }
  };

  function init() {
    if (qs('.cardsGrid')) { view = 'cards'; } else if (qs('table.spots tbody#spots')) { view = 'table'; } else { return; }
    var cfg = VIEWS[view];

    // Replace the server's previous/next links with a single "Load more"
    qsa(cfg.oldPager).forEach(function (el) { el.parentNode.removeChild(el); });

    pager = document.createElement('div');
    pager.className = 'listPager ' + (view === 'cards' ? 'cardsPager' : 'tablePager');
    button = document.createElement('a');
    button.href = '#';
    button.className = 'loadMore';
    button.addEventListener('click', function (ev) { ev.preventDefault(); loadMore(); });
    pager.appendChild(button);

    var anchor = view === 'cards' ? qs(cfg.list) : qs('table.spots');
    anchor.parentNode.insertBefore(pager, anchor.nextSibling);
    updatePager();

    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver(function (entries) {
        // Not while a spot is open; novaRecheckPager checks again on close
        if (entries[0].isIntersecting && !document.body.classList.contains('spotinfo')) { loadMore(); }
      }, { rootMargin: '0px 0px 800px 0px' });
      observer.observe(pager);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

// Toolbar controls: cards/table switch and appearance picker (style, light/dark).
// Until the user picks a mode it follows the system setting.
(function () {
  var THEME_KEY = 'spotweb_theme';
  var VIEW_KEY = 'spotweb_view';
  var STYLE_KEY = 'spotweb_style';
  // Texts come translated from the page header (window.spotwebText)
  function t(s) { return (window.spotwebText && window.spotwebText[s]) || s; }
  var NARROW_COOKIE = 'spotweb_narrow';
  var narrowQuery = window.matchMedia ? window.matchMedia('(max-width: 640px)') : null;
  var ICONS = {
    menu: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>',
    search: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>',
    palette: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.8-.8 1.8-1.8 0-.5-.2-.9-.5-1.2-.3-.3-.5-.7-.5-1.2 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4C21 6.6 17 3 12 3z"></path><circle cx="7.5" cy="11" r="1"></circle><circle cx="10.5" cy="7" r="1"></circle><circle cx="15" cy="7.5" r="1"></circle></svg>'
  };
  var STYLES = [
    { id: 'soft', name: 'Soft', hint: t('Lavender, violet-pink gradient'), colors: ['#F7F4FC', '#8B5CF6', '#D946EF', '#F472B6'] },
    { id: 'graphite', name: 'Graphite', hint: t('Neutral grey, one blue accent'), colors: ['#111317', '#F4F5F7', '#2457D6', '#6E9BFF'] },
    { id: 'retro', name: 'Terminal', hint: t('Monospace, phosphor green'), colors: ['#060A07', '#0F1A12', '#39FF88', '#F2EEDF'] },
    { id: 'cinema', name: 'Cinema', hint: t('Poster cards, sunset gradient'), colors: ['#0B090D', '#FF7A1A', '#FF4A4A', '#FF2E7E'] },
    { id: 'bold', name: 'Minimal', hint: t('Black and white, few accents'), colors: ['#FFFFFF', '#E6E6E6', '#111111', '#000000'] }
  ];

  function read(key, fallback) { try { return localStorage.getItem(key) || fallback; } catch (e) { return fallback; } }
  function write(key, value) { try { localStorage.setItem(key, value); } catch (e) {} }
  function prefersDark() { return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches); }
  function isChosen(pref) { return pref === 'light' || pref === 'dark'; }
  function resolve(pref) { return isChosen(pref) ? pref : (prefersDark() ? 'dark' : 'light'); }

  function applyTheme(pref) {
    document.documentElement.setAttribute('data-theme', resolve(pref));
    document.documentElement.setAttribute('data-style', currentStyle());
  }

  function setTheme(pref) {
    if (isChosen(pref)) { write(THEME_KEY, pref); } else { try { localStorage.removeItem(THEME_KEY); } catch (e) {} }
    applyTheme(pref);
  }

  // Phones always get cards; the server reads this cookie too
  function isNarrow() { return !!(narrowQuery && narrowQuery.matches); }
  function syncNarrowCookie() {
    var had = new RegExp('(?:^|; )' + NARROW_COOKIE + '=1').test(document.cookie);
    try { document.cookie = NARROW_COOKIE + '=' + (isNarrow() ? '1' : '0') + '; path=/; max-age=' + (60 * 60 * 24 * 365); } catch (e) {}
    return had !== isNarrow();
  }

  // The view in the URL wins; otherwise the stored preference
  function currentView() {
    if (isNarrow()) { return 'cards'; }
    try {
      var v = new URL(location.href).searchParams.get('view');
      if (v === 'table' || v === 'cards') { return v; }
    } catch (e) {}
    return read(VIEW_KEY, 'cards');
  }

  function setView(view) {
    write(VIEW_KEY, view);
    try { document.cookie = 'spotweb_view=' + view + '; path=/; max-age=' + (60 * 60 * 24 * 365); } catch (e) {}
    var u = new URL(location.href);
    u.searchParams.set('view', view);
    location.href = u.toString();
  }

  function iconButton(id, label, icon) {
    var b = document.createElement('button');
    b.type = 'button';
    b.id = id;
    b.className = 'iconButton ' + id;
    b.title = label;
    b.setAttribute('aria-label', label);
    b.setAttribute('aria-expanded', 'false');
    b.innerHTML = icon;
    return b;
  }

  // Below 900px the sidebar slides in from the left
  function setDrawer(open) {
    document.documentElement.classList.toggle('drawer-open', open);
    var b = document.getElementById('menuToggle');
    if (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); }
  }

  // hasSidebar: called before the sidebar (#filter) is parsed, which follows the toolbar
  function buildMobileControls(toolbar, hasSidebar) {
    if ((hasSidebar || document.getElementById('filter')) && !document.getElementById('menuToggle')) {
      var menu = iconButton('menuToggle', t('Menu'), ICONS.menu);
      menu.setAttribute('aria-controls', 'filter');
      menu.onclick = function (ev) { ev.stopPropagation(); setDrawer(!document.documentElement.classList.contains('drawer-open')); };
      toolbar.insertBefore(menu, toolbar.firstChild);

      var backdrop = document.createElement('div');
      backdrop.id = 'drawerBackdrop';
      backdrop.onclick = function () { setDrawer(false); };
      document.body.appendChild(backdrop);
      document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { setDrawer(false); } });
      // Following a link closes it (filters, quick links)
      document.addEventListener('click', function (ev) {
        var a = ev.target.closest('#filter a[href]');
        if (a && a.getAttribute('href').charAt(0) !== '#') { setDrawer(false); }
      });
    }

    // On phones the search box sits behind a button, open when there is a search
    var form = document.getElementById('filterform');
    if (form && !document.getElementById('searchToggle')) {
      var search = iconButton('searchToggle', t('Search'), ICONS.search);
      var box = form.querySelector('input.searchbox');
      search.onclick = function () {
        var open = !document.documentElement.classList.contains('search-open');
        document.documentElement.classList.toggle('search-open', open);
        search.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && box) { box.focus(); }
      };
      if (box && box.value) {
        document.documentElement.classList.add('search-open');
        search.setAttribute('aria-expanded', 'true');
      }
      toolbar.appendChild(search);
    }
  }

  function buildControls(toolbar, hasSidebar) {
    buildMobileControls(toolbar, hasSidebar);
    if (!document.getElementById('viewSwitch')) {
      var view = currentView();
      var wrap = document.createElement('div');
      wrap.className = 'viewSwitch segmented';
      wrap.id = 'viewSwitch';
      wrap.setAttribute('role', 'group');
      wrap.setAttribute('aria-label', t('View'));
      ['cards', 'table'].forEach(function (v) {
        var a = document.createElement('a');
        a.href = '#';
        a.textContent = v === 'cards' ? t('Cards') : t('Table');
        a.setAttribute('aria-pressed', v === view ? 'true' : 'false');
        a.onclick = function () { if (v !== currentView()) { setView(v); } return false; };
        wrap.appendChild(a);
      });
      toolbar.appendChild(wrap);
    }

    if (!document.getElementById('themeSwitch')) {
      toolbar.appendChild(buildAppearance());
    }
  }

  function buildAppearance() {
    var wrap = document.createElement('div');
    wrap.className = 'appearance';

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.id = 'themeSwitch';
    btn.className = 'iconButton';
    btn.title = t('Appearance');
    btn.setAttribute('aria-label', t('Appearance'));
    btn.setAttribute('aria-haspopup', 'true');
    btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = ICONS.palette;

    var menu = document.createElement('div');
    menu.className = 'appearanceMenu';
    menu.hidden = true;

    var html = '';
    if (!lockedStyle()) {
      html += '<p class="label">' + t('Style') + '</p><div class="styleList">';
      STYLES.forEach(function (s) {
        html += '<button type="button" data-style="' + s.id + '"><span class="swatch">' +
          s.colors.map(function (c) { return '<i style="background:' + c + '"></i>'; }).join('') +
          '</span><span>' + s.name + '<small>' + s.hint + '</small></span></button>';
      });
      html += '</div>';
    }
    html += '<p class="label">' + t('Mode') + '</p><div class="segmented modeSwitch" role="group" aria-label="' + t('Mode') + '">' +
      '<a href="#" data-mode="light">' + t('Light') + '</a><a href="#" data-mode="dark">' + t('Dark') + '</a><a href="#" data-mode="auto">' + t('Auto') + '</a></div>';
    menu.innerHTML = html;

    function sync() {
      var style = currentStyle();
      var mode = isChosen(read(THEME_KEY, '')) ? read(THEME_KEY, '') : 'auto';
      Array.prototype.forEach.call(menu.querySelectorAll('[data-style]'), function (b) {
        b.setAttribute('aria-pressed', b.getAttribute('data-style') === style ? 'true' : 'false');
      });
      Array.prototype.forEach.call(menu.querySelectorAll('[data-mode]'), function (a) {
        a.setAttribute('aria-pressed', a.getAttribute('data-mode') === mode ? 'true' : 'false');
      });
    }
    function open(on) {
      menu.hidden = !on;
      btn.setAttribute('aria-expanded', on ? 'true' : 'false');
      if (on) { sync(); }
    }

    btn.onclick = function (ev) { ev.stopPropagation(); open(menu.hidden); };
    menu.addEventListener('click', function (ev) {
      ev.stopPropagation();
      var s = ev.target.closest('[data-style]');
      var m = ev.target.closest('[data-mode]');
      if (s) { setStyle(s.getAttribute('data-style')); }
      if (m) { ev.preventDefault(); setTheme(m.getAttribute('data-mode')); }
      sync();
    });
    document.addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !menu.hidden) { open(false); btn.focus(); } });

    wrap.appendChild(btn);
    wrap.appendChild(menu);
    return wrap;
  }

  // A theme built on Nova can fix the style (data-style-locked on <html>)
  function lockedStyle() {
    var root = document.documentElement;
    return root.hasAttribute('data-style-locked') ? root.getAttribute('data-style') : '';
  }
  function currentStyle() {
    if (lockedStyle()) { return lockedStyle(); }
    var s = read(STYLE_KEY, 'soft');
    return STYLES.some(function (x) { return x.id === s; }) ? s : 'soft';
  }
  function setStyle(style) {
    if (lockedStyle()) { return; }
    write(STYLE_KEY, style);
    document.documentElement.setAttribute('data-style', style);
  }

  function init() {
    applyTheme(read(THEME_KEY, 'auto'));

    var toolbar = document.getElementById('toolbar');
    if (toolbar) {
      buildControls(toolbar);
      applyTheme(read(THEME_KEY, 'auto'));

      try {
        // A phone that got the table (first visit, or rotated) reloads once as cards
        var gotTable = !!document.querySelector('table.spots');
        var gotCards = !!document.querySelector('.cardsGrid');
        if (syncNarrowCookie() && ((isNarrow() && gotTable) || (!isNarrow() && gotCards && currentView() === 'table'))) {
          location.reload();
          return;
        }
        // Keep the stored view in effect when the URL doesn't say otherwise; only the spot list
        // has a view (a reload elsewhere, e.g. after saving settings, would lose the open section)
        var u = new URL(location.href);
        var stored = read(VIEW_KEY, '');
        // Only when the server rendered another view: it already follows the cookie, so
        // reloading every search result page just showed it twice
        if (gotCards && !isNarrow() && !u.searchParams.has('view') && stored === 'table') {
          try { document.cookie = 'spotweb_view=table; path=/; max-age=' + (60 * 60 * 24 * 365); } catch (e) {}
          u.searchParams.set('view', stored);
          location.replace(u.toString());
          return;
        }
        if (!document.cookie.match(/(?:^|; )spotweb_view=/)) {
          document.cookie = 'spotweb_view=' + currentView() + '; path=/; max-age=' + (60 * 60 * 24 * 365);
        }
      } catch (e) {}
    }

    try {
      var mql = window.matchMedia('(prefers-color-scheme: dark)');
      var onChange = function () { if (!isChosen(read(THEME_KEY, ''))) { applyTheme('auto'); } };
      if (mql.addEventListener) { mql.addEventListener('change', onChange); } else if (mql.addListener) { mql.addListener(onChange); }
    } catch (e) {}
  }

  // Sticky parts below the toolbar follow its real height (status bar open, wrapped toolbar)
  var headerTracked = false;
  function trackHeaderHeight() {
    var bar = document.getElementById('toolbar');
    if (!bar || headerTracked) { return; }
    headerTracked = true;
    var update = function () {
      document.documentElement.style.setProperty('--header-h', bar.offsetHeight + 'px');
    };
    update();
    if (window.ResizeObserver) { new ResizeObserver(update).observe(bar); } else { window.addEventListener('resize', update); }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', trackHeaderHeight);
  } else {
    trackHeaderHeight();
  }

  // Called inline right after the toolbar, so its controls are there before it is first drawn
  function early() {
    var toolbar = document.getElementById('toolbar');
    if (!toolbar) { return; }
    buildControls(toolbar, true);
    var sab = toolbar.querySelector('.sabStatusBar');
    if (sab && read('spotweb_sabbar', '0') === '1') {
      sab.hidden = false;
      var btn = toolbar.querySelector('.sabToggle');
      if (btn) { btn.setAttribute('aria-pressed', 'true'); }
    }
    trackHeaderHeight();
  }

  window.SpotwebTheme = { init: init, set: setTheme, early: early };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

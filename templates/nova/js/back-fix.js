window.addEventListener('DOMContentLoaded', function () {
  var loc = window.location.search || '';
  var href = window.location.href || '';
  var targets = [
    '?page=editsettings',
    '?page=edituserprefs',
    '?page=usermanagement',
    'tplname=usermanagement'
  ];
  if (targets.some(function (needle) {
    return loc.indexOf(needle) !== -1 || href.indexOf(needle) !== -1;
  })) {
    document.body.classList.add('nova-config');
  }

  // Settings/preference labels are "Label<br>Explanation": show the explanation as a hint
  function splitLabelHints(root) {
    Array.prototype.forEach.call((root || document).querySelectorAll('fieldset dt label'), function (label) {
      if (label.querySelector('.hint')) { return; }
      var br = label.querySelector('br');
      if (!br) { return; }
      var hint = document.createElement('span');
      hint.className = 'hint';
      while (br.nextSibling) { hint.appendChild(br.nextSibling); }
      label.removeChild(br);
      if (hint.textContent.trim()) { label.appendChild(hint); }
    });
  }
  // Some option labels start with &nbsp;&nbsp;&nbsp; as spacing; the layout spaces them now
  Array.prototype.forEach.call(document.querySelectorAll('fieldset dd label'), function (label) {
    var t = label.firstChild;
    if (t && t.nodeType === 3) { t.nodeValue = t.nodeValue.replace(/^[\s ]+/, ''); }
  });
  splitLabelHints(document);

  // Every section starts with its name, like the user and group lists do
  function addPanelHeads(root) {
    Array.prototype.forEach.call(root.querySelectorAll('.ui-tabs > ul > li > a'), function (a) {
      var tabs = a.closest('.ui-tabs');
      var panel = jQuery(tabs).children('.ui-tabs-panel').get(jQuery(a).closest('li').index());
      if (!panel || panel.querySelector('.umHead') || !panel.children.length) { return; }
      var head = document.createElement('div');
      head.className = 'umHead panelHead';
      head.innerHTML = '<h2></h2>';
      head.firstChild.textContent = a.textContent.trim();
      panel.insertBefore(head, panel.firstChild);
    });
  }

  // Sections that save on their own (filters, listed spotters) don't use the save bar
  function updateSaveBar(tabs) {
    var a = jQuery(tabs).find('> ul > li.ui-tabs-selected > a').get(0);
    // jQuery UI keeps the URL of a section it loads separately in load.tabs
    var own = !!a && !!jQuery.data(a, 'load.tabs');
    jQuery(tabs).closest('form').toggleClass('ownSaving', own);
  }

  if (window.jQuery) {
    addPanelHeads(document);
    jQuery('.ui-tabs').each(function () { updateSaveBar(this); });
    jQuery(document).ajaxComplete(function () { splitLabelHints(document); addPanelHeads(document); });
    // Another settings/preferences section starts at the top, not at the old scroll position
    jQuery(document).on('tabsshow', '.ui-tabs', function (ev, ui) {
      if (ev.target !== this) { return; }
      if (window.scrollY > 0) { window.scrollTo(0, 0); }
      // Configuration pages scroll inside the form (or the tabs), not the window
      var scroller = jQuery(this).closest('body.nova-config > form, body.nova-config > .ui-tabs').get(0);
      if (scroller) { scroller.scrollTop = 0; }
      updateSaveBar(this);
    });

    // Saving reloads the page; novaInitialTab() then reopens the section that is open now
    document.addEventListener('submit', function (ev) {
      var $tabs = jQuery(ev.target).find('.ui-tabs').first();
      if (!$tabs.data('tabs')) { return; }
      try {
        sessionStorage.setItem(novaTabKey(), $tabs.tabs('option', 'selected'));
        sessionStorage.setItem(NOVA_RESTORE_KEY, novaTabKey());
      } catch (e) {}
    }, true);
  }

  // Settings/preferences pages: Cancel leaves without saving (to the main view);
  // Save shows it is busy, and the page comes back with a "saved" message
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest && ev.target.closest('.editSettingsButtons input[type="submit"], .editprefsButtons input[type="submit"]');
    if (!btn) { return; }
    if (/\[submitcancel\]$/.test(btn.name)) {
      ev.preventDefault();
      var back = document.querySelector('.closeeditsettings a, .closeuserpreferences a');
      location.href = back ? back.href : location.pathname;
    } else if (/\[submitedit\]$/.test(btn.name) && !btn.closest('.ui-dialog')) {
      // After the submit has picked up the button, not before (a disabled button isn't sent)
      setTimeout(function () {
        btn.classList.add('busy');
        btn.value = (window.spotwebText && window.spotwebText['Saving…']) || 'Saving…';
      }, 0);
    }
  }, true);

  // Drop ?saved=1 so a reload doesn't show the message again
  if (/[?&]saved=1/.test(location.search) && window.history && history.replaceState) {
    history.replaceState(null, '', location.href.replace(/[?&]saved=1/, '').replace(/\?&/, '?'));
  }

  // Links that only have an onclick (watch star, send to download client, panel toggles)
  // can't be reached with Tab: make them focusable buttons, also when loaded later
  var KB_SEL = 'a[onclick]:not([href]):not([tabindex])';
  function keyboardify(root) {
    var links = Array.prototype.slice.call(root.querySelectorAll(KB_SEL));
    if (root.matches && root.matches(KB_SEL)) { links.push(root); }
    links.forEach(function (a) {
      a.setAttribute('tabindex', '0');
      a.setAttribute('role', 'button');
      if (!a.textContent.trim() && !a.getAttribute('aria-label') && a.title) { a.setAttribute('aria-label', a.title); }
    });
  }
  keyboardify(document);
  document.addEventListener('keydown', function (ev) {
    if ((ev.key === 'Enter' || ev.key === ' ') && ev.target.matches && ev.target.matches('a[role="button"]:not([href])')) {
      ev.preventDefault();
      ev.target.click();
    }
  });
  if (window.MutationObserver) {
    new MutationObserver(function (list) {
      list.forEach(function (m) { Array.prototype.forEach.call(m.addedNodes, function (n) { if (n.nodeType === 1) { keyboardify(n); } }); });
    }).observe(document.body, { childList: true, subtree: true });
  }
});


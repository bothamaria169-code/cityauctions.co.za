/* City Auctions — small vanilla helpers: theme, menu, favourites, grid/list view, tabs, gallery, copy link. */
(function () {
  'use strict';
  var body = document.body;
  var base = body.dataset.base || '';

  // theme
  var themeBtn = document.getElementById('themeBtn');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var root = document.documentElement;
      var now = root.getAttribute('data-theme') ||
        (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      var next = now === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('ca-theme', next); } catch (e) {}
    });
  }

  // phone menu
  var navBtn = document.getElementById('navBtn');
  var nav = document.getElementById('nav');
  if (navBtn && nav) {
    navBtn.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      navBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && nav.classList.contains('is-open')) { navBtn.click(); navBtn.focus(); }
    });
  }

  // favourites
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-fav]');
    if (!btn) { return; }
    if (body.dataset.user !== '1') {
      window.location.href = base + '/login.php?next=' + encodeURIComponent('listings.php');
      return;
    }
    btn.disabled = true;
    var data = new FormData();
    data.append('listing_id', btn.dataset.fav);
    data.append('csrf', body.dataset.csrf);
    fetch(base + '/ajax/favourite.php', { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) { throw new Error(j.error || 'Could not save'); }
        document.querySelectorAll('[data-fav="' + btn.dataset.fav + '"]').forEach(function (b) {
          b.classList.toggle('is-on', j.saved);
          b.setAttribute('aria-pressed', j.saved ? 'true' : 'false');
          var icon = b.querySelector('i');
          if (icon) { icon.className = (j.saved ? 'fa-solid' : 'fa-regular') + ' fa-bookmark'; }
          var label = b.querySelector('span');
          if (label) { label.textContent = j.saved ? 'Saved' : 'Save'; }
        });
        if (!j.saved && btn.closest('[data-fav-list]')) {
          var card = btn.closest('.lot');
          if (card) { card.remove(); }
        }
      })
      .catch(function (err) { alert(err.message); })
      .finally(function () { btn.disabled = false; });
  });

  // grid / list view
  var lots = document.getElementById('lots');
  var switches = document.querySelectorAll('[data-view]');
  function setView(v) {
    if (!lots) { return; }
    lots.classList.toggle('is-list', v === 'list');
    switches.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.view === v ? 'true' : 'false'); });
    try { localStorage.setItem('ca-view', v); } catch (e) {}
  }
  if (lots && switches.length) {
    var saved = 'grid';
    try { saved = localStorage.getItem('ca-view') || 'grid'; } catch (e) {}
    setView(saved);
    switches.forEach(function (b) { b.addEventListener('click', function () { setView(b.dataset.view); }); });
  }

  // tabs on the lot page (question / offer)
  var tabs = document.querySelectorAll('[data-tab]');
  function showTab(name) {
    tabs.forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === name ? 'true' : 'false'); });
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== name; });
    var kind = document.getElementById('kind');
    if (kind) { kind.value = name; }
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { showTab(t.dataset.tab); }); });
  document.querySelectorAll('[data-open-tab]').forEach(function (a) {
    a.addEventListener('click', function () { showTab(a.dataset.openTab); });
  });
  // photo gallery on the lot page
  var hero = document.getElementById('heroPhoto');
  var thumbs = document.querySelectorAll('[data-photo]');
  var counter = document.getElementById('photoCount');
  thumbs.forEach(function (t) {
    t.addEventListener('click', function () {
      if (!hero) { return; }
      hero.src = t.dataset.photo;
      thumbs.forEach(function (o) { o.setAttribute('aria-pressed', o === t ? 'true' : 'false'); });
      if (counter) { counter.textContent = t.dataset.n + ' / ' + thumbs.length; }
    });
  });

  // copy the lot link
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var label = b.querySelector('span');
      var done = function () {
        if (!label) { return; }
        label.textContent = 'Link copied';
        setTimeout(function () { label.textContent = 'Copy link'; }, 2500);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(b.dataset.copy).then(done, function () { window.prompt('Copy this link', b.dataset.copy); });
      } else {
        window.prompt('Copy this link', b.dataset.copy);
      }
    });
  });
})();

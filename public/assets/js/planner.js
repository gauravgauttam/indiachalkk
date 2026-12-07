/* Trip builder: build a plan of stops [{destination_id, nights, experience_ids[]}],
   keep it in localStorage and in the URL (#plan=...), and send it as a lead. */
(function () {
  'use strict';

  var data = window.IC_PLANNER;
  if (!data) return;
  var C = data.catalogue;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var track = window.ICtrack || function () {};

  var byId = function (list) { var m = {}; list.forEach(function (x) { m[x.id] = x; }); return m; };
  var D = byId(C.destinations), E = byId(C.experiences), R = byId(C.regions);
  var color = function (destId) { var d = D[destId]; return (d && R[d.region_id] && R[d.region_id].color) || '#1C1B17'; };
  var plural = function (n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); };

  /* ---------- state ---------- */
  var plan = [];
  function valid(p) {
    return (Array.isArray(p) ? p : []).filter(function (s) { return s && D[s.destination_id]; }).map(function (s) {
      return { destination_id: +s.destination_id, nights: Math.max(0, Math.min(30, +s.nights || 0)), experience_ids: (s.experience_ids || []).map(Number).filter(function (id) { return E[id]; }) };
    });
  }
  function fromHash() {
    var m = location.hash.match(/plan=([^&]+)/);
    if (!m) return null;
    try { return JSON.parse(decodeURIComponent(escape(atob(m[1])))); } catch (e) { return null; }
  }
  function toHash() { return btoa(unescape(encodeURIComponent(JSON.stringify(plan)))); }
  function save() {
    try { localStorage.setItem('ic_plan', JSON.stringify(plan)); } catch (e) { /* ignore */ }
    var url = location.pathname + location.search + (plan.length ? '#plan=' + toHash() : '');
    history.replaceState(null, '', url);
  }

  if (data.initial && data.initial.length) plan = valid(data.initial);
  else if (fromHash()) plan = valid(fromHash());
  else { try { plan = valid(JSON.parse(localStorage.getItem('ic_plan') || '[]')); } catch (e) { plan = []; } }

  /* ---------- toast ---------- */
  var toastEl = document.createElement('div');
  toastEl.className = 'toast'; toastEl.setAttribute('role', 'status'); document.body.appendChild(toastEl);
  var toastTimer;
  function toast(msg) { toastEl.textContent = msg; toastEl.classList.add('is-on'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.classList.remove('is-on'); }, 2200); }

  /* ---------- actions ---------- */
  function addPlace(id) {
    var d = D[id];
    plan.push({ destination_id: id, nights: d.nights || 2, experience_ids: [] });
    track('builder_add_place', { place: d.name });
    toast(d.name + ' added, ' + plural(d.nights || 2, 'night'));
    render();
  }
  function addExperience(id) {
    var e = E[id];
    var stop = plan.filter(function (s) { return s.destination_id === e.destination_id; })[0];
    if (!stop) { stop = { destination_id: e.destination_id, nights: (D[e.destination_id] || {}).nights || 2, experience_ids: [] }; plan.push(stop); }
    if (stop.experience_ids.indexOf(id) === -1) stop.experience_ids.push(id);
    track('builder_add_experience', { experience: e.title });
    toast('Added to ' + D[e.destination_id].name + ': ' + e.title);
    render();
  }
  function loadClassic(slug) {
    var c = C.classics.filter(function (x) { return x.slug === slug; })[0];
    if (!c) return;
    if (plan.length && !confirm('Replace your current plan with ' + c.title + '?')) return;
    plan = valid(c.plan);
    track('builder_load_classic', { journey: c.title });
    toast(c.title + ' loaded. Make it yours.');
    render();
    if (window.innerWidth < 1040) $('[data-album-panel]').classList.add('is-open');
  }

  /* ---------- render catalogue ---------- */
  var regionFilter = '';
  function renderRegions() {
    var box = $('[data-region-filter]');
    var used = C.regions.filter(function (r) { return C.destinations.some(function (d) { return d.region_id === r.id; }); });
    box.innerHTML = '<button class="chip' + (regionFilter ? '' : ' is-active') + '" data-region="">All regions</button>' +
      used.map(function (r) { return '<button class="chip' + (regionFilter == r.id ? ' is-active' : '') + '" style="--c:' + r.color + '" data-region="' + r.id + '"><i></i>' + esc(r.name) + '</button>'; }).join('');
  }
  function renderPlaces() {
    var inPlan = plan.map(function (s) { return s.destination_id; });
    $('[data-places]').innerHTML = C.destinations.filter(function (d) { return !regionFilter || d.region_id == regionFilter; }).map(function (d) {
      var added = inPlan.indexOf(d.id) !== -1;
      var expCount = C.experiences.filter(function (e) { return e.destination_id === d.id; }).length;
      return '<article class="cat-item"><div class="cat-item__media"><img src="' + esc(d.image) + '" alt="" loading="lazy">' +
        '<span class="card__chip" style="--c:' + color(d.id) + '"><i></i>' + esc((R[d.region_id] || {}).name || 'India') + '</span></div>' +
        '<div class="cat-item__body"><h3>' + esc(d.name) + '</h3><p>' + esc(d.tagline || '') + '</p>' +
        '<div class="row"><span class="count">' + (expCount ? plural(expCount, 'experience') : 'Suggested ' + plural(d.nights, 'night')) + '</span>' +
        '<button class="add-btn' + (added ? ' is-added' : '') + '" data-add-place="' + d.id + '" aria-label="Add ' + esc(d.name) + ' to your trip">' + (added ? 'Add again' : 'Add') + '</button></div></div></article>';
    }).join('');
  }
  function renderExperiences() {
    var sel = $('[data-exp-filter]');
    if (sel.options.length <= 1) {
      C.destinations.filter(function (d) { return C.experiences.some(function (e) { return e.destination_id === d.id; }); })
        .forEach(function (d) { var o = document.createElement('option'); o.value = d.id; o.textContent = d.name; sel.appendChild(o); });
    }
    var f = sel.value;
    var inPlan = [].concat.apply([], plan.map(function (s) { return s.experience_ids; }));
    $('[data-experiences]').innerHTML = C.experiences.filter(function (e) { return !f || e.destination_id == f; }).map(function (e) {
      var added = inPlan.indexOf(e.id) !== -1, d = D[e.destination_id] || {};
      return '<article class="cat-item"><div class="cat-item__media"><img src="' + esc(e.image) + '" alt="" loading="lazy">' +
        (d.name ? '<span class="card__chip" style="--c:' + color(e.destination_id) + '"><i></i>' + esc(d.name) + '</span>' : '') + '</div>' +
        '<div class="cat-item__body"><h3>' + esc(e.title) + '</h3><p>' + esc([e.host ? 'With ' + e.host : '', e.duration].filter(Boolean).join(', ')) + '</p>' +
        '<div class="row"><span></span><button class="add-btn' + (added ? ' is-added' : '') + '" ' + (added ? 'disabled' : '') + ' data-add-exp="' + e.id + '">' + (added ? 'In your trip' : 'Add') + '</button></div></div></article>';
    }).join('');
  }
  function renderClassics() {
    $('[data-classics]').innerHTML = C.classics.map(function (c) {
      return '<article class="classic"><div class="denom-mini"><div><b>' + c.nights + '</b>nights</div></div><div><h3>' + esc(c.title) + '</h3><p>' + esc(c.route || '') + '</p>' +
        '<button class="add-btn" data-classic="' + esc(c.slug) + '">Start from this journey</button></div></article>';
    }).join('');
  }

  /* ---------- render plan ---------- */
  function render() {
    save();
    renderPlaces(); renderExperiences();
    var total = plan.reduce(function (n, s) { return n + s.nights; }, 0);
    var route = plan.map(function (s) { return D[s.destination_id].name; }).join(' – ');
    var summary = plan.length ? plural(total, 'night') + ', ' + plural(plan.length, 'stop') + ': ' + route : 'Nothing added yet.';
    $('[data-summary]').textContent = summary;
    $('[data-summary-short]').textContent = plan.length ? 'Your trip: ' + plural(plan.length, 'stop') + ', ' + plural(total, 'night') : 'Your trip is empty';
    $('[data-plan-empty]').hidden = plan.length > 0;
    ['[data-send]', '[data-copy]', '[data-clear]'].forEach(function (s) { $(s).disabled = !plan.length; });

    var day = 1;
    $('[data-plan]').innerHTML = plan.map(function (s, i) {
      var d = D[s.destination_id], span = Math.max(1, s.nights), from = day, to = day + span - 1;
      day += span;
      var suggestions = C.experiences.filter(function (e) { return e.destination_id === s.destination_id && s.experience_ids.indexOf(e.id) === -1; }).slice(0, 3);
      return '<li class="plan-stop stamp" style="--c:' + color(s.destination_id) + '" draggable="true" data-i="' + i + '"><div class="stamp__inner">' +
        '<img class="plan-stop__img" src="' + esc(d.image) + '" alt="">' +
        '<div><div class="plan-stop__top"><div><span class="days"><b></b>' + (from === to ? 'Day ' + from : 'Days ' + from + '–' + to) + '</span><h3>' + esc(d.name) + '</h3></div>' +
        '<div class="stop-tools"><button class="icon-btn" data-up="' + i + '" ' + (i === 0 ? 'disabled' : '') + ' aria-label="Move ' + esc(d.name) + ' earlier">&uarr;</button>' +
        '<button class="icon-btn" data-down="' + i + '" ' + (i === plan.length - 1 ? 'disabled' : '') + ' aria-label="Move ' + esc(d.name) + ' later">&darr;</button>' +
        '<button class="icon-btn" data-remove="' + i + '" aria-label="Remove ' + esc(d.name) + '">&times;</button></div></div>' +
        '<div class="stepper"><button data-minus="' + i + '" ' + (s.nights <= 0 ? 'disabled' : '') + ' aria-label="One night fewer in ' + esc(d.name) + '">&minus;</button><output>' + (s.nights ? plural(s.nights, 'night') : 'Day visit') + '</output><button data-plus="' + i + '" ' + (s.nights >= 30 ? 'disabled' : '') + ' aria-label="One more night in ' + esc(d.name) + '">+</button></div></div>' +
        (s.experience_ids.length ? '<div class="stop-exps">' + s.experience_ids.map(function (id) {
          return '<div class="stop-exp"><span>' + esc(E[id].title) + '</span><button class="icon-btn" data-remove-exp="' + i + ':' + id + '" aria-label="Remove ' + esc(E[id].title) + '">&times;</button></div>';
        }).join('') + '</div>' : '') +
        (suggestions.length ? '<div class="stop-suggest"><span>Add here:</span>' + suggestions.map(function (e) { return '<button data-add-exp="' + e.id + '">' + esc(e.title) + '</button>'; }).join('') + '</div>' : '') +
        '</div></li>';
    }).join('');
  }

  /* ---------- events ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('button');
    if (!t || !t.closest('[data-planner]')) return;
    var a;
    if ((a = t.getAttribute('data-add-place'))) addPlace(+a);
    else if ((a = t.getAttribute('data-add-exp'))) addExperience(+a);
    else if ((a = t.getAttribute('data-classic'))) loadClassic(a);
    else if (t.hasAttribute('data-region')) { regionFilter = t.getAttribute('data-region'); renderRegions(); renderPlaces(); }
    else if ((a = t.getAttribute('data-plus'))) { plan[+a].nights++; render(); }
    else if ((a = t.getAttribute('data-minus'))) { plan[+a].nights = Math.max(0, plan[+a].nights - 1); render(); }
    else if ((a = t.getAttribute('data-remove'))) { var n = D[plan[+a].destination_id].name; plan.splice(+a, 1); toast(n + ' removed'); render(); }
    else if ((a = t.getAttribute('data-up'))) { var i = +a; plan.splice(i - 1, 0, plan.splice(i, 1)[0]); render(); }
    else if ((a = t.getAttribute('data-down'))) { var j = +a; plan.splice(j + 1, 0, plan.splice(j, 1)[0]); render(); }
    else if ((a = t.getAttribute('data-remove-exp'))) {
      var parts = a.split(':'), s = plan[+parts[0]];
      s.experience_ids = s.experience_ids.filter(function (id) { return id !== +parts[1]; }); render();
    }
  });

  $('[data-exp-filter]').addEventListener('change', renderExperiences);

  /* Tabs (with arrow-key support) */
  var tabs = $$('[data-tab]');
  function selectTab(tab) {
    tabs.forEach(function (t) {
      var on = t === tab;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
    });
    tab.focus();
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { selectTab(t); });
    t.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') selectTab(tabs[(i + 1) % tabs.length]);
      if (e.key === 'ArrowLeft') selectTab(tabs[(i - 1 + tabs.length) % tabs.length]);
    });
  });

  /* Drag to reorder (desktop) */
  var dragFrom = null, list = $('[data-plan]');
  list.addEventListener('dragstart', function (e) { var li = e.target.closest('.plan-stop'); if (!li) return; dragFrom = +li.dataset.i; li.classList.add('is-dragging'); e.dataTransfer.effectAllowed = 'move'; });
  list.addEventListener('dragover', function (e) { e.preventDefault(); $$('.drop-above', list).forEach(function (x) { x.classList.remove('drop-above'); }); var li = e.target.closest('.plan-stop'); li && li.classList.add('drop-above'); });
  list.addEventListener('drop', function (e) {
    e.preventDefault(); var li = e.target.closest('.plan-stop');
    if (li && dragFrom !== null) { var to = +li.dataset.i; var item = plan.splice(dragFrom, 1)[0]; plan.splice(to, 0, item); render(); }
    dragFrom = null;
  });
  list.addEventListener('dragend', function () { dragFrom = null; $$('.is-dragging, .drop-above', list).forEach(function (x) { x.classList.remove('is-dragging', 'drop-above'); }); });

  /* Mobile album sheet */
  var panel = $('[data-album-panel]'), toggle = $('[data-album-toggle]');
  toggle.addEventListener('click', function () {
    var open = !panel.classList.contains('is-open');
    panel.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.lastElementChild.textContent = open ? 'Hide' : 'Show';
  });

  /* Copy / clear */
  $('[data-copy]').addEventListener('click', function () {
    var url = location.origin + location.pathname + '#plan=' + toHash();
    (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { toast('Link copied. Share it with whoever you are travelling with.'); }, function () { prompt('Copy this link:', url); });
    track('builder_copy_link');
  });
  $('[data-clear]').addEventListener('click', function () { if (confirm('Clear your plan and start again?')) { plan = []; render(); } });

  /* Send dialog */
  var dialog = $('[data-send-dialog]');
  window.ICplannerSync = function () { $('[data-plan-input]').value = JSON.stringify(plan); };
  function openDialog() {
    window.ICplannerSync();
    var total = plan.reduce(function (n, s) { return n + s.nights; }, 0);
    $('[data-send-summary]').textContent = plural(total, 'night') + ' across ' + plan.map(function (s) { return D[s.destination_id].name; }).join(', ') + '. A planner will check the routing, suggest stays and send a costed proposal.';
    dialog.classList.add('is-open'); dialog.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden';
    setTimeout(function () { $('#b-name').focus(); }, 250);
    track('builder_open_send', { nights: total, stops: plan.length });
  }
  function closeDialog() { dialog.classList.remove('is-open'); dialog.setAttribute('aria-hidden', 'true'); document.body.style.overflow = ''; $('[data-send]').focus(); }
  $('[data-send]').addEventListener('click', openDialog);
  $('[data-send-close]').addEventListener('click', closeDialog);
  dialog.addEventListener('click', function (e) { if (e.target === dialog) closeDialog(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && dialog.classList.contains('is-open')) closeDialog(); });
  dialog.addEventListener('ic:lead-sent', function () {
    try { localStorage.removeItem('ic_plan'); } catch (e) { /* ignore */ }
  });

  renderRegions(); renderClassics(); render();
})();

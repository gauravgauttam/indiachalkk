/* India Chalk — site behaviour (no build step, no framework). */
(function () {
  'use strict';

  var IC = window.IC || {};
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  function track(event, params) {
    try {
      if (window.gtag) window.gtag('event', event, params || {});
      if (window.dataLayer) window.dataLayer.push(Object.assign({ event: event }, params || {}));
      if (window.fbq && event === 'generate_lead') window.fbq('track', 'Lead');
    } catch (e) { /* analytics must never break the page */ }
  }
  window.ICtrack = track;

  function store(key, value) {
    try { if (value === undefined) return localStorage.getItem(key); localStorage.setItem(key, value); } catch (e) { return null; }
  }

  /* UTM capture: remember the first campaign that brought this visitor. */
  (function () {
    var p = new URLSearchParams(location.search), utm = {};
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'].forEach(function (k) { if (p.get(k)) utm[k] = p.get(k); });
    if (Object.keys(utm).length && !store('ic_utm')) store('ic_utm', JSON.stringify(utm));
  })();

  /* Header: transparent over dark heroes, solid once scrolled, hides on scroll down. */
  var header = $('[data-header]');
  if (header) {
    var lastY = 0, light = header.classList.contains('site-header--light');
    var onScroll = function () {
      var y = window.scrollY;
      if (!light) header.classList.toggle('is-solid', y > 40);
      document.body.classList.toggle('bar-hidden', y > 40);
      header.classList.toggle('is-hidden', y > 300 && y > lastY && !document.body.classList.contains('menu-open'));
      lastY = y;
      var sticky = $('[data-sticky-cta]');
      if (sticky) sticky.classList.toggle('is-on', y > window.innerHeight * 0.9);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* Mobile menu */
  var menu = $('[data-menu]'), openBtn = $('[data-menu-open]');
  function setMenu(open) {
    if (!menu) return;
    menu.classList.toggle('is-open', open);
    menu.setAttribute('aria-hidden', open ? 'false' : 'true');
    openBtn && openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.body.classList.toggle('menu-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) { var f = $('a, button', menu); f && f.focus(); } else openBtn && openBtn.focus();
  }
  openBtn && openBtn.addEventListener('click', function () { setMenu(true); });
  $$('[data-menu-close]').forEach(function (b) { b.addEventListener('click', function () { setMenu(false); }); });

  /* One quiet reveal for marked blocks. */
  if ('IntersectionObserver' in window && !reduceMotion) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -10% 0px' });
    $$('[data-reveal]').forEach(function (el) {
      if (el.getBoundingClientRect().top > window.innerHeight) { el.classList.add('will-rise'); io.observe(el); }
    });
  } else {
    $$('[data-reveal]').forEach(function (el) { el.classList.add('is-in'); });
  }

  /* Any image that fails to load falls back to the branded placeholder instead of a broken icon. */
  document.addEventListener('error', function (e) {
    var el = e.target;
    if (el.tagName === 'IMG' && !el.dataset.fallback) { el.dataset.fallback = '1'; el.src = '/images/placeholder.svg'; el.alt = el.alt || ''; }
  }, true);

  /* Hero: the stamp window straightens and opens to full bleed as you scroll — the one orchestrated moment. */
  window.addEventListener('load', function () {
    var stamp = $('[data-hero-stamp]');
    if (!stamp || reduceMotion || !window.gsap || !window.ScrollTrigger) return;
    gsap.registerPlugin(ScrollTrigger);
    var mm = gsap.matchMedia();
    mm.add('(min-width: 761px)', function () {
      gsap.timeline({ scrollTrigger: { trigger: '[data-hero]', start: 'top top', end: 'bottom top', scrub: 0.6 } })
        .to(stamp, { rotate: 0, scale: 1.35, xPercent: -8, yPercent: 6, ease: 'none' }, 0)
        .to('.hero__grid', { yPercent: -30, opacity: 0, ease: 'none' }, 0)
        .to('.postmark', { rotate: 60, opacity: 0, ease: 'none' }, 0);
    });
  });

  /* Signature list: a stamp peeks under the cursor with the experience photo. */
  var peek = $('[data-peek-card]');
  if (peek && window.matchMedia('(hover: hover) and (min-width: 900px)').matches) {
    var img = $('img', peek), x = 0, y = 0, raf;
    $$('[data-peek]').forEach(function (row) {
      row.addEventListener('mouseenter', function () { img.src = row.getAttribute('data-peek'); peek.classList.add('is-on'); });
      row.addEventListener('mouseleave', function () { peek.classList.remove('is-on'); });
    });
    document.addEventListener('mousemove', function (e) {
      x = e.clientX + 170; y = e.clientY;
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(function () { peek.style.left = x + 'px'; peek.style.top = y + 'px'; });
    }, { passive: true });
  }

  /* Table of contents: highlight the section in view. */
  var tocLinks = $$('[data-toc-link]');
  if (tocLinks.length && 'IntersectionObserver' in window) {
    var heads = tocLinks.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); }).filter(Boolean);
    var tio = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) tocLinks.forEach(function (a) { a.classList.toggle('is-active', a.getAttribute('href') === '#' + e.target.id); });
      });
    }, { rootMargin: '-20% 0px -70% 0px' });
    heads.forEach(function (h) { tio.observe(h); });
  }

  /* Lead forms: every form with [data-lead-form] posts to /enquire as JSON. */
  function showMsg(form, text, isError) {
    var box = $('[data-form-msg]', form) || $('[data-form-msg-for="' + form.getAttribute('data-type') + '"]');
    if (!box) { alert(text); return; }
    box.className = (box.hasAttribute('data-form-msg') ? 'form-msg' : 'muted') + (isError ? ' is-error' : '');
    box.textContent = text;
  }

  $$('[data-lead-form]').forEach(function (form) {
    var started = false;
    form.addEventListener('input', function () {
      if (!started) { started = true; track('form_start', { form_type: form.getAttribute('data-type') }); }
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (form.hasAttribute('data-builder-form') && typeof window.ICplannerSync === 'function') window.ICplannerSync();

      var email = form.querySelector('[name="email"]');
      var name = form.querySelector('[name="name"]');
      if (name && name.required && !name.value.trim()) { showMsg(form, 'Add your name so we know who to write to.', true); name.focus(); return; }
      if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) { showMsg(form, 'Add a valid email address so we can reply.', true); email && email.focus(); return; }

      var fd = new FormData(form);
      fd.append('type', form.getAttribute('data-type') || 'enquiry');
      fd.append('source_url', location.href);
      try { var utm = JSON.parse(store('ic_utm') || '{}'); Object.keys(utm).forEach(function (k) { fd.append('utm[' + k + ']', utm[k]); }); } catch (err) { /* ignore */ }

      var btn = form.querySelector('[type="submit"]'), label = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }

      fetch(IC.leadsUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': IC.csrf, 'Accept': 'application/json' }, body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
        .then(function (res) {
          if (res.ok && res.body.ok) {
            showMsg(form, res.body.message, false);
            form.reset();
            store('ic_lead_sent', '1');
            track('generate_lead', { form_type: form.getAttribute('data-type'), lead_reference: res.body.reference });
            form.dispatchEvent(new CustomEvent('ic:lead-sent', { bubbles: true, detail: res.body }));
          } else {
            var errs = res.body.errors ? Object.values(res.body.errors).map(function (a) { return a[0]; }).join(' ') : res.body.message;
            showMsg(form, errs || 'That did not go through. Check the form and try again.', true);
          }
        })
        .catch(function () { showMsg(form, 'We could not reach the server. Check your connection, or email us directly.', true); })
        .then(function () { if (btn) { btn.disabled = false; btn.textContent = label; } });
    });
  });

  /* "Request a quote" — one modal for every card and page, carrying what was clicked. */
  var quote = $('[data-quote-dialog]'), quoteFrom;
  function openQuote(btn) {
    if (!quote) return;
    var title = btn.getAttribute('data-quote-title') || '', kind = btn.getAttribute('data-quote-kind') || '', id = btn.getAttribute('data-quote-id') || '';
    $('[data-quote-heading]', quote).textContent = title || 'Tell us about your trip';
    $('[data-quote-kicker]', quote).textContent = title ? 'Request a quote for' : 'Request a quote';
    $('[data-quote-itinerary]', quote).value = kind === 'journey' ? id : '';
    $('[data-quote-experience]', quote).value = kind === 'experience' ? id : '';
    $('[data-quote-context]', quote).value = title ? (kind ? kind.charAt(0).toUpperCase() + kind.slice(1) + ': ' : '') + title : (btn.getAttribute('data-quote-context') || location.pathname);
    var msg = $('[data-form-msg]', quote); if (msg) { msg.textContent = ''; msg.className = ''; }
    quoteFrom = btn;
    quote.classList.add('is-open'); quote.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden';
    setTimeout(function () { var f = $('#q-name'); f && f.focus(); }, 250);
    track('quote_open', { item: title || 'general', kind: kind || 'general' });
  }
  function closeQuote() {
    quote.classList.remove('is-open'); quote.setAttribute('aria-hidden', 'true'); document.body.style.overflow = '';
    quoteFrom && quoteFrom.focus && quoteFrom.focus();
  }
  if (quote) {
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-quote]');
      if (b) { e.preventDefault(); openQuote(b); }
    });
    $('[data-quote-close]', quote).addEventListener('click', closeQuote);
    quote.addEventListener('click', function (e) { if (e.target === quote) closeQuote(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && quote.classList.contains('is-open')) closeQuote(); });
    quote.addEventListener('ic:lead-sent', function () { store('ic_lead_sent', '1'); });
  }

  /* Filter panels: toggle on small screens, live count of chosen filters. */
  $$('[data-filter-toggle]').forEach(function (btn) {
    var panel = document.getElementById(btn.getAttribute('aria-controls'));
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      panel.classList.toggle('is-open', open);
    });
  });
  $$('[data-filter-form]').forEach(function (form) {
    form.addEventListener('change', function (e) {
      if (e.target.matches('input[type=checkbox], select')) form.submit();
    });
  });

  /* Mega menus: open on hover (desktop) and on click/keyboard (everywhere). */
  $$('[data-mega]').forEach(function (item) {
    var btn = $('button', item), panel = $('.mega', item), t;
    var set = function (open) { item.classList.toggle('is-open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); };
    btn.addEventListener('click', function () { set(!item.classList.contains('is-open')); });
    item.addEventListener('mouseenter', function () { if (window.matchMedia('(hover: hover)').matches) { clearTimeout(t); set(true); } });
    item.addEventListener('mouseleave', function () { t = setTimeout(function () { set(false); }, 150); });
    item.addEventListener('keydown', function (e) { if (e.key === 'Escape') { set(false); btn.focus(); } });
    item.addEventListener('focusout', function (e) { if (!item.contains(e.relatedTarget)) set(false); });
  });

  /* Section tabs on journey pages: highlight the section in view. */
  var tabLinks = $$('[data-section-tab]');
  if (tabLinks.length && 'IntersectionObserver' in window) {
    var sio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) tabLinks.forEach(function (a) { a.classList.toggle('is-active', a.getAttribute('href') === '#' + en.target.id); });
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    tabLinks.forEach(function (a) { var s = document.getElementById(a.getAttribute('href').slice(1)); s && sio.observe(s); });
  }

  /* Click tracking for key CTAs */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-track]');
    if (t) track('cta_click', { cta: t.getAttribute('data-track') });
  });

  /* Lead pop-up — shown once the visitor has genuinely engaged:
     after N seconds on site AND a minimum scroll depth, or on exit intent (desktop).
     Never on the planner/contact pages, never after a lead, and not again for 14 days once closed. */
  var popup = $('[data-popup]');
  var cfg = IC.popup || {};
  if (popup && cfg.enabled && !cfg.suppress) {
    var dismissedAt = parseInt(store('ic_popup_closed') || '0', 10);
    var blocked = store('ic_lead_sent') === '1' || (Date.now() - dismissedAt) < 14 * 864e5;
    var sessionStart = Date.now();
    try { sessionStart = parseInt(sessionStorage.getItem('ic_session_start') || '0', 10) || Date.now(); } catch (e) { /* ignore */ }
    try { sessionStorage.setItem('ic_session_start', String(sessionStart)); } catch (e) { /* ignore */ }
    var maxScroll = 0, shown = false, lastFocus;

    var scrolledEnough = function () { return maxScroll >= (cfg.minScroll || 0); };
    window.addEventListener('scroll', function () {
      var h = document.documentElement.scrollHeight - window.innerHeight;
      if (h > 0) maxScroll = Math.max(maxScroll, Math.round(window.scrollY / h * 100));
    }, { passive: true });

    var open = function (reason) {
      if (shown || blocked) return;
      if (document.querySelector('.popup.is-open') || document.body.classList.contains('menu-open')) return;
      shown = true; lastFocus = document.activeElement;
      popup.classList.add('is-open'); popup.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      setTimeout(function () { var f = $('input', popup); f && f.focus(); }, 300);
      track('popup_view', { trigger: reason });
    };
    var close = function () {
      popup.classList.remove('is-open'); popup.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
      store('ic_popup_closed', String(Date.now()));
      lastFocus && lastFocus.focus && lastFocus.focus();
    };

    var timer = setInterval(function () {
      var elapsed = (Date.now() - sessionStart) / 1000;
      if (elapsed >= (cfg.delay || 30) && scrolledEnough()) { clearInterval(timer); open('time_scroll'); }
    }, 1000);

    document.addEventListener('mouseout', function (e) {
      if (!e.relatedTarget && e.clientY <= 0 && (Date.now() - sessionStart) > 8000) open('exit_intent');
    });

    $$('[data-popup-close]', popup).forEach(function (b) { b.addEventListener('click', close); });
    popup.addEventListener('click', function (e) { if (e.target === popup) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && popup.classList.contains('is-open')) close(); });
    popup.addEventListener('ic:lead-sent', function () { blocked = true; setTimeout(close, 3500); });
  }
})();

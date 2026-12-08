/*
 * Scotland Tours website. Talks to the platform API (/api/v1) for places, prices,
 * bookings, "manage my booking" and enquiries. No framework, no build step.
 * Signed-in visitors are recognised through their session (Sanctum first-party mode);
 * guests manage bookings with the manage token returned by the API.
 */
(function () {
  'use strict';

  var CFG = window.ST_CONFIG || {};
  var API = CFG.api || '/api/v1';
  var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // ---------------------------------------------------------------- helpers
  function api(method, path, body, headers) {
    var h = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF };
    if (body !== undefined) h['Content-Type'] = 'application/json';
    Object.keys(headers || {}).forEach(function (k) { if (headers[k]) h[k] = headers[k]; });
    return fetch(API + path, { method: method, headers: h, credentials: 'same-origin', body: body !== undefined ? JSON.stringify(body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) {
            var msg = data.message || 'Something went wrong. Please try again.';
            if (data.errors) { var first = Object.keys(data.errors)[0]; if (first) msg = data.errors[first][0]; }
            var err = new Error(msg); err.status = res.status; err.data = data; throw err;
          }
          return data;
        });
      });
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function debounce(fn, ms) { var t; return function () { var a = arguments, me = this; clearTimeout(t); t = setTimeout(function () { fn.apply(me, a); }, ms); }; }
  function pad(n) { return String(n).padStart(2, '0'); }
  function localInput(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  // All pick-up times are UK time (the business runs on it), whatever the visitor's own time zone.
  // Inputs hold UK wall-clock time ("2026-12-01T14:30") and are sent as is; the API reads them as UK time.
  var UK = 'Europe/London';
  function ukLocal(v) {
    var d = v instanceof Date ? v : new Date(v); if (isNaN(d)) return '';
    var p = {}; new Intl.DateTimeFormat('en-GB', { timeZone: UK, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
      .formatToParts(d).forEach(function (x) { p[x.type] = x.value; });
    return p.year + '-' + p.month + '-' + p.day + 'T' + p.hour + ':' + p.minute;
  }
  function tomorrowAt(h) { return ukLocal(new Date(Date.now() + 86400000)).slice(0, 10) + 'T' + pad(h) + ':00'; }
  function hasZone(v) { return /([zZ]|[+-]\d\d:?\d\d)$/.test(String(v)); }
  function fmtDate(v) {
    if (!v) return ''; var d = new Date(v); if (isNaN(d)) return '';
    var o = hasZone(v) ? { timeZone: UK } : {};
    return d.toLocaleDateString('en-GB', Object.assign({ weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }, o)) + ', ' +
      d.toLocaleTimeString('en-GB', Object.assign({ hour: '2-digit', minute: '2-digit' }, o));
  }
  function toIso(local) { return local ? String(local).slice(0, 16) : null; }
  var store = {
    get: function (k) { try { return JSON.parse(sessionStorage.getItem(k)); } catch (e) { return null; } },
    set: function (k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* private mode */ } }
  };
  function show(el, msg) { if (!el) return; el.textContent = msg || ''; el.hidden = !msg; }
  function busy(btn, on, label) {
    if (!btn) return; var l = btn.querySelector('.label') || btn;
    if (on) { btn.dataset.label = l.textContent; l.textContent = label || 'Please wait…'; btn.disabled = true; }
    else { l.textContent = btn.dataset.label || l.textContent; btn.disabled = false; }
  }

  // Remember where the visitor came from, for enquiries and bookings.
  (function () {
    var p = new URLSearchParams(location.search), t = store.get('st:tracking') || {};
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'].forEach(function (k) { if (p.get(k)) t[k] = p.get(k); });
    if (!t.landing_page) t.landing_page = location.pathname;
    store.set('st:tracking', t);
  })();
  function tracking() { return store.get('st:tracking') || {}; }

  // ---------------------------------------------------------------- catalogue
  var catalogue = null;
  function loadCatalogue() {
    if (catalogue) return Promise.resolve(catalogue);
    var cached = store.get('st:catalogue');
    if (cached && cached.at > Date.now() - 300000) { catalogue = cached.data; return Promise.resolve(catalogue); }
    return api('GET', '/catalogue').then(function (data) { catalogue = data; store.set('st:catalogue', { at: Date.now(), data: data }); return data; });
  }

  // ---------------------------------------------------------------- places
  // Each place input keeps the resolved place on input._place: {location_id} or {address, latitude, longitude}.
  var placeCache = {};
  function placePayload(p) {
    if (!p) return null;
    return p.location_id ? { location_id: p.location_id } : { address: p.address || p.label, postcode: p.postcode || null, latitude: p.latitude, longitude: p.longitude };
  }
  function searchPlaces(q) {
    q = (q || '').trim(); if (q.length < 2) return Promise.resolve([]);
    if (placeCache[q.toLowerCase()]) return Promise.resolve(placeCache[q.toLowerCase()]);
    return api('GET', '/places?q=' + encodeURIComponent(q)).then(function (d) { placeCache[q.toLowerCase()] = d.places || []; return placeCache[q.toLowerCase()]; }).catch(function () { return []; });
  }
  function bindPlace(input, datalist, onChange) {
    var combo = input.closest('.qb-combo') || input.parentElement;
    if (combo && !combo.classList.contains('qb-combo')) combo.classList.add('qb-combo');

    var dropdown = combo ? combo.querySelector('.qb-dropdown') : null;
    if (!dropdown && combo) {
      dropdown = document.createElement('ul');
      dropdown.className = 'qb-dropdown';
      dropdown.hidden = true;
      dropdown.setAttribute('role', 'listbox');
      combo.appendChild(dropdown);
    }

    var selectedIndex = -1;
    var currentList = [];

    function iconForType(type) {
      type = (type || '').toLowerCase();
      if (type === 'airport') {
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2L15 22L11 13L2 9L22 2Z"/></svg>';
      } else if (type === 'hotel') {
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M9 8h1M9 12h1M9 16h1M14 8h1M14 12h1M14 16h1M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>';
      } else if (type === 'station') {
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="16" rx="2"/><path d="M4 11h16M12 3v8M8 19l-3 3M16 19l3 3M8 15h.01M16 15h.01"/></svg>';
      } else if (type === 'port') {
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="3"/><line x1="12" y1="22" x2="12" y2="8"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/></svg>';
      }
      return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>';
    }

    function badgeForType(p) {
      if (p.code) return p.code;
      var t = (p.type || '').toLowerCase();
      if (t === 'airport') return 'AIRPORT';
      if (t === 'hotel') return 'HOTEL';
      if (t === 'station') return 'STATION';
      if (t === 'port') return 'CRUISE PORT';
      return p.postcode ? p.postcode : 'SCOTLAND';
    }

    function renderItems(list, groupByCategory) {
      currentList = list || [];
      selectedIndex = -1;
      if (!dropdown) return;

      if (!currentList.length) {
        dropdown.innerHTML = '<li class="qb-empty">No destinations found. You can enter any UK address or postcode.</li>';
        dropdown.hidden = false;
        return;
      }

      var html = '';
      if (groupByCategory) {
        var groups = {
          'Scottish Gateways & Airports': [],
          'Luxury Hotels & Golf Resorts': [],
          'Stations & Regional Hubs': []
        };
        currentList.forEach(function (p) {
          var t = (p.type || '').toLowerCase();
          if (t === 'airport') groups['Scottish Gateways & Airports'].push(p);
          else if (t === 'hotel') groups['Luxury Hotels & Golf Resorts'].push(p);
          else groups['Stations & Regional Hubs'].push(p);
        });

        Object.keys(groups).forEach(function (cat) {
          if (!groups[cat].length) return;
          html += '<li class="qb-category-header">' + esc(cat) + '</li>';
          groups[cat].forEach(function (p) {
            html += itemHtml(p);
          });
        });
      } else {
        currentList.forEach(function (p) {
          html += itemHtml(p);
        });
      }

      dropdown.innerHTML = html;
      dropdown.hidden = false;

      var itemEls = dropdown.querySelectorAll('.qb-item');
      itemEls.forEach(function (el) {
        el.addEventListener('mousedown', function (e) {
          e.preventDefault();
          var idx = Number(el.dataset.index);
          selectPlace(currentList[idx]);
        });
      });
    }

    function itemHtml(p) {
      var globalIdx = currentList.indexOf(p);
      var meta = p.address || (p.postcode ? p.postcode + ', Scotland' : 'Executive Transfer Service');
      return '<li class="qb-item" data-index="' + globalIdx + '" role="option">' +
        '<span class="qb-item-icon">' + iconForType(p.type) + '</span>' +
        '<span class="qb-item-content">' +
          '<span class="qb-item-label">' + esc(p.label) + '</span>' +
          '<span class="qb-item-meta">' + esc(meta) + '</span>' +
        '</span>' +
        '<span class="qb-item-badge">' + esc(badgeForType(p)) + '</span>' +
      '</li>';
    }

    function selectPlace(p) {
      if (!p) return;
      input.value = p.label;
      input._place = p;
      if (dropdown) dropdown.hidden = true;
      if (onChange) onChange(p);
    }

    function showCurated() {
      loadCatalogue().then(function (c) {
        var locs = (c.locations || []).map(function (l) {
          return { label: l.name, location_id: l.id, latitude: l.latitude, longitude: l.longitude, type: l.type, code: l.code, address: l.meeting_point || l.name };
        });
        renderItems(locs, true);
      });
    }

    var doSearch = debounce(function () {
      var val = (input.value || '').trim();
      if (val.length === 0) {
        showCurated();
        return;
      }
      loadCatalogue().then(function (c) {
        var q = val.toLowerCase();
        var localMatches = (c.locations || []).filter(function (l) {
          return l.name.toLowerCase().indexOf(q) !== -1 || (l.code && l.code.toLowerCase().indexOf(q) !== -1);
        }).map(function (l) {
          return { label: l.name, location_id: l.id, latitude: l.latitude, longitude: l.longitude, type: l.type, code: l.code };
        });

        if (localMatches.length >= 4 || val.length < 3) {
          renderItems(localMatches, false);
        } else {
          searchPlaces(val).then(function (apiMatches) {
            var combined = localMatches.slice();
            (apiMatches || []).forEach(function (am) {
              if (!combined.some(function (x) { return (x.location_id && x.location_id === am.location_id) || (x.label.toLowerCase() === am.label.toLowerCase()); })) {
                combined.push(am);
              }
            });
            renderItems(combined, false);
          });
        }
      });
    }, 200);

    input.addEventListener('focus', function () {
      if (!input.value.trim()) {
        showCurated();
      } else {
        doSearch();
      }
    });

    input.addEventListener('input', function () {
      input._place = null;
      doSearch();
    });

    input.addEventListener('keydown', function (e) {
      if (!dropdown || dropdown.hidden) {
        if (e.key === 'ArrowDown') { e.preventDefault(); showCurated(); }
        return;
      }
      var items = dropdown.querySelectorAll('.qb-item');
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        selectedIndex = Math.min(items.length - 1, selectedIndex + 1);
        highlightItem(items);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        selectedIndex = Math.max(0, selectedIndex - 1);
        highlightItem(items);
      } else if (e.key === 'Enter') {
        if (selectedIndex >= 0 && items[selectedIndex]) {
          e.preventDefault();
          var idx = Number(items[selectedIndex].dataset.index);
          selectPlace(currentList[idx]);
        }
      } else if (e.key === 'Escape') {
        dropdown.hidden = true;
      }
    });

    function highlightItem(items) {
      items.forEach(function (el, i) {
        if (i === selectedIndex) {
          el.classList.add('is-selected');
          el.scrollIntoView({ block: 'nearest' });
        } else {
          el.classList.remove('is-selected');
        }
      });
    }

    document.addEventListener('click', function (e) {
      if (combo && !combo.contains(e.target)) {
        if (dropdown) dropdown.hidden = true;
      }
    });

    return function resolve() {
      if (input._place) return Promise.resolve(input._place);
      var val = (input.value || '').trim();
      if (!val) return Promise.resolve(null);
      return searchPlaces(val).then(function (list) {
        input._place = list[0] || null;
        if (input._place) input.value = input._place.label;
        return input._place;
      });
    };
  }
  function seedKnownPlaces(datalist) {
    loadCatalogue().then(function (c) {
      (c.locations || []).forEach(function (l) {
        placeCache[l.name.toLowerCase()] = [{ label: l.name, location_id: l.id, latitude: l.latitude, longitude: l.longitude, type: l.type }];
      });
    }).catch(function () {});
  }

  // ---------------------------------------------------------------- quick booking panel (home and landing pages)
  $$('form[data-quick-book]').forEach(function (form) {
    var state = { mode: form.dataset.mode || 'transfer', pax: 1, bags: 1 };
    var from = form.elements.from, to = form.elements.to, when = form.elements.when;
    var dl = $('datalist', form), est = $('[data-estimate]', form), err = $('[data-error]', form);
    when.value = tomorrowAt(10);
    seedKnownPlaces(dl);
    var resolveFrom = bindPlace(from, dl, function () { estimate(); });
    var resolveTo = bindPlace(to, dl, function () { estimate(); });

    if (form.dataset.location) {
      loadCatalogue().then(function (c) {
        var l = (c.locations || []).filter(function (x) { return String(x.id) === form.dataset.location; })[0];
        if (l) { from.value = l.name; from._place = { label: l.name, location_id: l.id }; estimate(); }
      });
    }

    function setMode(mode) {
      state.mode = mode;
      $$('[role=tab]', form).forEach(function (b) { b.setAttribute('aria-selected', b.dataset.mode === mode ? 'true' : 'false'); });
      var hourly = mode === 'hourly' || mode === 'tour';
      $('[data-to-field]', form).hidden = hourly;
      $('[data-hours-field]', form).hidden = !hourly;
      $('[data-flight-field]', form).hidden = mode !== 'transfer';
      if (mode === 'tour') form.elements.hours.value = '8';
      estimate();
    }
    $$('[role=tab]', form).forEach(function (b) { b.addEventListener('click', function () { setMode(b.dataset.mode); }); });
    $$('[data-step]', form).forEach(function (b) {
      b.addEventListener('click', function () {
        var k = b.dataset.step; state[k] = Math.max(k === 'pax' ? 1 : 0, Math.min(16, state[k] + Number(b.dataset.d)));
        $('[data-out="' + k + '"]', form).textContent = state[k]; estimate();
      });
    });
    when.addEventListener('change', estimate);
    form.elements.hours.addEventListener('change', estimate);

    function body() {
      var hourly = state.mode === 'hourly' || state.mode === 'tour';
      var b = { service: hourly ? 'hourly' : 'transfer', pickup: placePayload(from._place), pickup_at: toIso(when.value), passengers: state.pax, luggage: state.bags };
      if (hourly) b.hours = Number(form.elements.hours.value); else b.dropoff = placePayload(to._place);
      if (form.dataset.partner) b.partner = form.dataset.partner;
      return b;
    }
    var estWrap = est ? est.closest('.estimate') : null;
    var estimate = debounce(function () {
      var b = body();
      if (!b.pickup || !b.pickup_at || (b.service === 'transfer' && !b.dropoff)) { est.textContent = ''; if (estWrap) estWrap.hidden = true; return; }
      api('POST', '/quotes', b).then(function (d) {
        if (d.quotes.length) { est.textContent = d.quotes[0].total.formatted; if (estWrap) estWrap.hidden = false; }
        else { est.textContent = ''; if (estWrap) estWrap.hidden = true; }
        show(err, '');
      }).catch(function (e) { est.textContent = ''; if (estWrap) estWrap.hidden = true; if (e.status === 422 && e.data && e.data.quotes) show(err, e.message); });
    }, 400);

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var hourly = state.mode === 'hourly' || state.mode === 'tour';
      Promise.all([resolveFrom(), hourly ? Promise.resolve(null) : resolveTo()]).then(function (r) {
        if (!r[0]) { show(err, 'Choose where we pick you up.'); from.focus(); return; }
        if (!hourly && !r[1]) { show(err, 'Choose your destination.'); to.focus(); return; }
        if (!when.value) { show(err, 'Choose a pick-up date and time.'); when.focus(); return; }
        var draft = { mode: state.mode === 'tour' ? 'hourly' : (state.mode === 'p2p' ? 'transfer' : state.mode), pickup: r[0], dropoff: r[1], when: when.value,
          flight: form.elements.flight.value, hours: form.elements.hours.value, pax: state.pax, bags: state.bags, ret: form.elements['return'].checked, partner: form.dataset.partner || null };
        store.set('st:draft', draft);
        location.href = form.action + (form.dataset.partner ? '?partner=' + encodeURIComponent(form.dataset.partner) : '');
      });
    });
    setMode(state.mode);
  });

  // ---------------------------------------------------------------- booking flow (/book)
  var flow = $('#flow');
  if (flow) (function () {
    var prefill = JSON.parse(flow.dataset.prefill || '{}');
    var known = JSON.parse(flow.dataset.customer || 'null');
    var hasExplicitPrefill = !!(prefill.to || prefill.mode || (prefill.from && !flow.dataset.partner));
    var draft = hasExplicitPrefill ? {} : (store.get('st:draft') || {});
    var rawMode = draft.mode || prefill.mode || 'transfer';
    var normalizedMode = rawMode === 'tour' ? 'hourly' : (rawMode === 'p2p' ? 'transfer' : rawMode);
    var S = { step: 0, mode: normalizedMode, pax: Number(draft.pax || prefill.pax || 1), bags: Number(draft.bags != null ? draft.bags : (prefill.bags != null ? prefill.bags : 1)),
      quotes: [], vehicle: null, quote: null, extras: {}, promo: '', partner: flow.dataset.partner || draft.partner || null, booking: null, token: null };
    var maxPax = Number(flow.dataset.maxPax || 16);
    var el = { from: $('#b-from'), to: $('#b-to'), when: $('#b-when'), flight: $('#b-flight'), hours: $('#b-hours'), ret: $('#b-ret'), retWhen: $('#b-retWhen'), retFlight: $('#b-retFlight'),
      pax: $('#b-pax'), bags: $('#b-bags'), cars: $('#cars'), extras: $('#extras'), pay: $('#pay'), promo: $('#p-promo'), promoMsg: $('#p-msg'), terms: $('#p-terms'), payBtn: $('#payBtn') };
    var dl = $('#b-places');
    seedKnownPlaces(dl);
    var resolveFrom = bindPlace(el.from, dl, summary), resolveTo = bindPlace(el.to, dl, summary);

    // Fill from the quick panel, a "book this route" link, or a partner link.
    el.when.value = draft.when || prefill.when || tomorrowAt(10);
    if (draft.pickup) { el.from.value = draft.pickup.label; el.from._place = draft.pickup; }
    else if (prefill.from) {
      el.from.value = prefill.from;
      if (prefill.from_location_id) el.from._place = { label: prefill.from, location_id: prefill.from_location_id };
      else if (prefill.from_lat != null && prefill.from_lng != null) el.from._place = { label: prefill.from, address: prefill.from, latitude: prefill.from_lat, longitude: prefill.from_lng };
    }
    if (draft.dropoff) { el.to.value = draft.dropoff.label; el.to._place = draft.dropoff; }
    else if (prefill.to) {
      el.to.value = prefill.to;
      if (prefill.to_location_id) el.to._place = { label: prefill.to, location_id: prefill.to_location_id };
      else if (prefill.to_lat != null && prefill.to_lng != null) el.to._place = { label: prefill.to, address: prefill.to, latitude: prefill.to_lat, longitude: prefill.to_lng };
    }
    el.flight.value = draft.flight || prefill.flight || '';
    if (draft.hours || prefill.hours) el.hours.value = String(draft.hours || prefill.hours);
    el.ret.checked = !!(draft.ret || prefill['return']);
    el.pax.textContent = S.pax; el.bags.textContent = S.bags;
    if (known) { $('#d-name').value = known.name || ''; $('#d-email').value = known.email || ''; $('#d-phone').value = known.phone || ''; }

    function setMode(m) {
      S.mode = m;
      $$('.chip[data-mode]', flow).forEach(function (c) { c.setAttribute('aria-pressed', c.dataset.mode === m ? 'true' : 'false'); });
      $('#b-toF').hidden = m === 'hourly'; $('#b-hoursF').hidden = m !== 'hourly'; $('#b-flightF').hidden = m === 'hourly'; $('#b-retL').hidden = m === 'hourly';
      $('#b-retF').hidden = m === 'hourly' || !el.ret.checked;
      summary();
    }
    $$('.chip[data-mode]', flow).forEach(function (c) { c.addEventListener('click', function () { setMode(c.dataset.mode); }); });
    el.ret.addEventListener('change', function () { $('#b-retF').hidden = !el.ret.checked; if (el.ret.checked && !el.retWhen.value) { var d = new Date(el.when.value); d.setDate(d.getDate() + 3); el.retWhen.value = localInput(d); } summary(); });
    $$('[data-n]', flow).forEach(function (b) {
      b.addEventListener('click', function () {
        var k = b.dataset.n; S[k] = Math.max(k === 'pax' ? 1 : 0, Math.min(k === 'pax' ? maxPax : 16, S[k] + Number(b.dataset.d)));
        el[k].textContent = S[k]; summary();
      });
    });

    function journey(withVehicle) {
      var b = { service: S.mode, pickup: placePayload(el.from._place), pickup_at: toIso(el.when.value), passengers: S.pax, luggage: S.bags, extras: S.extras };
      if (S.mode === 'hourly') b.hours = Number(el.hours.value);
      else { b.dropoff = placePayload(el.to._place); b.flight_number = el.flight.value || null; if (el.ret.checked) { b.return_journey = true; b.return_at = toIso(el.retWhen.value); b.return_flight_number = el.retFlight.value || null; } }
      if (S.promo) b.promo_code = S.promo;
      if (S.partner) b.partner = S.partner;
      if (withVehicle && S.vehicle) b.vehicle_type_id = S.vehicle;
      return b;
    }

    function go(step, noScroll) {
      if (step < 4 && S.booking && elements) { resetPaymentIntent(); }
      S.step = step;
      $$('fieldset[data-step]', flow).forEach(function (f) { f.hidden = Number(f.dataset.step) !== step; });
      $$('#steps li').forEach(function (li) { var s = Number(li.dataset.s); li.classList.toggle('on', s === step); li.classList.toggle('done', s < step); });
      if (step === 1 && window.Scenes) window.Scenes.all();
      if (!noScroll) window.scrollTo({ top: flow.getBoundingClientRect().top + window.scrollY - 120, behavior: 'smooth' });
    }
    $$('#steps li button').forEach(function (b) { b.addEventListener('click', function () { var s = Number(b.parentNode.dataset.s); if (s < S.step) go(s); }); });
    $$('[data-back]', flow).forEach(function (b) { b.addEventListener('click', function () { go(Math.max(0, S.step - 1)); }); });
    $$('[data-next]', flow).forEach(function (b) { b.addEventListener('click', function () { next(b); }); });

    function next(btn) {
      var msg = $('[data-msg="' + S.step + '"]', flow); show(msg, '');
      if (S.step === 0) {
        busy(btn, true, 'Finding cars…');
        Promise.all([resolveFrom(), S.mode === 'hourly' ? Promise.resolve(null) : resolveTo()]).then(function (r) {
          if (!r[0]) throw new Error('We could not find that pick-up place. Try a postcode or the name of the hotel or airport.');
          if (S.mode !== 'hourly' && !r[1]) throw new Error('We could not find that drop-off place. Try a postcode or a full address.');
          if (!el.when.value) throw new Error('Choose a pick-up date and time.');
          return api('POST', '/quotes', journey(false));
        }).then(function (d) {
          S.quotes = d.quotes || [];
          if (S.vehicle) {
            var match = S.quotes.filter(function (q) { return q.vehicle_type.id === S.vehicle; })[0] || null;
            if (match) S.quote = match;
            else { S.vehicle = null; S.quote = null; }
          }
          renderCars(); summary(); go(1);
        })
          .catch(function (e) { show(msg, e.message); }).then(function () { busy(btn, false); });
      } else if (S.step === 1) {
        if (!S.vehicle) { show(msg, 'Choose a car to continue.'); return; }
        renderExtras(); go(2);
      } else if (S.step === 2) {
        go(3);
      } else if (S.step === 3) {
        var n = $('#d-name').value.trim(), e = $('#d-email').value.trim(), p = $('#d-phone').value.trim();
        if (!n || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(e) || p.replace(/\D/g, '').length < 7) { show(msg, 'Please give your name, a valid email and a mobile number.'); return; }
        renderPayment(); go(4);
      }
    }

    function sceneFor(v) {
      var n = ((v.code || '') + ' ' + (v.name || '')).toLowerCase();
      if (n.indexOf('minibus') > -1 || n.indexOf('coach') > -1) return 'minibus';
      if (n.indexOf('mpv') > -1 || n.indexOf('van') > -1 || n.indexOf('people') > -1) return 'car2';
      if (n.indexOf('exec') > -1 || n.indexOf('luxury') > -1 || n.indexOf('first') > -1) return 'car1';
      return 'saloon';
    }
    function renderCars() {
      el.cars.innerHTML = S.quotes.map(function (q) {
        var v = q.vehicle_type, sel = S.vehicle === v.id;
        var thumb = v.image_url
          ? '<span class="thumb"><img src="' + esc(v.image_url) + '" alt="' + esc(v.name) + '" loading="lazy"></span>'
          : '<span class="thumb"><canvas data-scene="' + sceneFor(v) + '" aria-hidden="true"></canvas></span>';
        return '<label class="choice"><input type="radio" name="car" value="' + v.id + '"' + (sel ? ' checked' : '') + '>' +
          thumb +
          '<span><h3>' + esc(v.name) + '</h3>' + (v.example_models ? '<span class="sub">' + esc(v.example_models) + '</span>' : '') +
          '<span class="cap"><span><svg aria-hidden="true"><use href="#i-people"/></svg>' + v.passengers + ' passengers</span>' +
          '<span><svg aria-hidden="true"><use href="#i-bag"/></svg>' + v.luggage + ' large cases</span></span></span>' +
          '<span class="amt"><b>' + esc(q.total.formatted) + '</b><small>' + (q.tax.included ? 'incl. VAT' : '+ VAT') + '</small></span>' +
          '<span class="tick" aria-hidden="true"><svg><use href="#i-check"/></svg></span></label>';
      }).join('') || '<p class="notice warn">No car fits this group. <a href="/enquiry">Ask us for a quote</a>.</p>';
      if (window.Scenes && window.Scenes.all) window.Scenes.all();
      $$('input[name=car]', el.cars).forEach(function (r) {
        r.addEventListener('change', function () {
          S.vehicle = Number(r.value);
          S.quote = S.quotes.filter(function (q) { return q.vehicle_type.id === S.vehicle; })[0];
          show($('[data-msg="1"]', flow), '');
          summary();
        });
      });
    }

    function renderExtras() {
      loadCatalogue().then(function (c) {
        var airport = el.from._place && el.from._place.type === 'airport';
        el.extras.innerHTML = (c.extras || []).filter(function (x) { return !x.airport_pickup_only || airport; }).map(function (x) {
          var q = S.extras[x.code] || 0, free = x.free_on_airport_pickup && airport;
          return '<div class="extra"><span class="xt"><span class="nm">' + esc(x.name) + '</span>' + (x.description ? '<span class="small muted">' + esc(x.description) + '</span>' : '') + '</span>' +
            '<span class="xr"><span class="pr">' + (free || x.price.pence === 0 ? 'Free' : esc(x.price.formatted) + (x.per_leg ? ' each way' : '')) + '</span>' +
            '<span class="step"><span class="ctl"><button type="button" data-x="' + esc(x.code) + '" data-d="-1" aria-label="Fewer ' + esc(x.name) + '">−</button><output>' + q + '</output><button type="button" data-x="' + esc(x.code) + '" data-d="1" data-max="' + x.max_quantity + '" aria-label="More ' + esc(x.name) + '">+</button></span></span></span></div>';
        }).join('') || '<p class="muted">No extras for this journey.</p>';
        $$('[data-x]', el.extras).forEach(function (b) {
          b.addEventListener('click', function () {
            var k = b.dataset.x, max = Number(b.dataset.max || 3);
            S.extras[k] = Math.max(0, Math.min(max, (S.extras[k] || 0) + Number(b.dataset.d)));
            if (!S.extras[k]) delete S.extras[k];
            b.parentNode.querySelector('output').textContent = S.extras[k] || 0;
            requote();
          });
        });
      });
    }

    var requote = debounce(function () {
      if (!S.vehicle) return;
      api('POST', '/quotes', journey(true)).then(function (d) {
        S.quote = d.quotes[0] || S.quote;
        if (S.promo) {
          var p = S.quote.promo || {};
          el.promoMsg.textContent = p.applied ? 'Code applied.' : (p.message || 'That code cannot be used for this journey.');
          el.promoMsg.className = 'msg ' + (p.applied ? 'ok' : 'err');
        }
        resetPaymentIntent();
        summary();
      }).catch(function () {});
    }, 300);

    el.promo && $('#p-apply').addEventListener('click', function () { S.promo = el.promo.value.trim().toUpperCase(); requote(); });

    function renderPayment() {
      loadCatalogue().then(function (c) {
        var methods = c.payment_methods || ['card'];
        var options = [];
        if (methods.indexOf('card') > -1 || methods.indexOf('apple_pay') > -1 || methods.indexOf('google_pay') > -1) options.push(['card', 'Pay now by card', 'Card, Apple Pay or Google Pay. Secured by Stripe; we never see your card number.']);
        if (methods.indexOf('pay_driver') > -1) options.push(['pay_driver', 'Pay the driver', 'Card or cash to your driver on the day.']);
        el.pay.innerHTML = options.map(function (o, i) {
          return '<label class="choice pm"><input type="radio" name="pm" value="' + o[0] + '"' + (i === 0 ? ' checked' : '') + '><span><b>' + o[1] + '</b><span class="sub">' + o[2] + '</span></span><span class="tick" aria-hidden="true"><svg><use href="#i-check"/></svg></span></label>';
        }).join('');
        updatePayLabel();
        $$('input[name=pm]', el.pay).forEach(function (r) { r.addEventListener('change', function () { resetPaymentIntent(); updatePayLabel(); }); });
      });
    }
    function method() { var r = $('input[name=pm]:checked', el.pay); return r ? r.value : 'card'; }
    function updatePayLabel() {
      var l = el.payBtn.querySelector('.label');
      l.textContent = method() === 'card' && S.quote ? 'Pay ' + S.quote.total.formatted : 'Confirm booking';
    }

    var stripe = null, elements = null;
    function resetPaymentIntent() {
      if (!S.booking && !elements) return;
      S.booking = null;
      elements = null;
      stripe = null;
      var box = $('#stripe-element');
      if (box) { box.innerHTML = ''; box.hidden = true; }
      updatePayLabel();
    }
    el.payBtn.addEventListener('click', function () {
      var msg = $('[data-msg="4"]', flow); show(msg, '');
      if (!el.terms.checked) { show(msg, 'Please agree to the booking terms.'); return; }
      if (S.booking && elements) { return confirmCard(msg); }
      var b = journey(true);
      b.customer = { name: $('#d-name').value.trim(), email: $('#d-email').value.trim(), phone: $('#d-phone').value.trim() };
      b.lead_passenger_name = $('#d-lead').value.trim() || null;
      b.notes = $('#d-notes').value.trim() || null;
      b.payment_method = method();
      b.accept_terms = true;
      b.tracking = tracking();
      busy(el.payBtn, true, 'Booking…');
      api('POST', '/bookings', b).then(function (d) {
        S.booking = d.booking; S.token = d.manage_token;
        store.set('st:manage:' + d.booking.reference, d.manage_token);
        store.set('st:draft', null);
        if (d.payment && d.payment.client_secret && CFG.stripeKey && window.Stripe) {
          stripe = window.Stripe(CFG.stripeKey);
          elements = stripe.elements({ clientSecret: d.payment.client_secret, appearance: { theme: 'stripe', variables: { colorPrimary: '#1E4A3B', fontFamily: 'Hanken Grotesk, system-ui, sans-serif', borderRadius: '4px' } } });
          var box = $('#stripe-element'); box.hidden = false;
          elements.create('payment').mount(box);
          el.payBtn.querySelector('.label').textContent = 'Pay ' + d.booking.total.formatted;
          el.payBtn.dataset.label = el.payBtn.querySelector('.label').textContent;
          busy(el.payBtn, false);
          return;
        }
        done(d.booking, d.payment ? 'test' : null);
      }).catch(function (e) { show(msg, e.message); busy(el.payBtn, false); });
    });

    function confirmCard(msg) {
      busy(el.payBtn, true, 'Paying…');
      stripe.confirmPayment({ elements: elements, confirmParams: { return_url: location.origin + '/booking-confirmed?ref=' + encodeURIComponent(S.booking.reference) } })
        .then(function (r) { if (r.error) { show(msg, r.error.message); busy(el.payBtn, false); } });
    }

    function done(booking, note) {
      flow.hidden = true; $('#summary').hidden = true;
      var box = $('#done'); box.hidden = false;
      box.innerHTML = '<div class="stack"><p class="notice"><svg aria-hidden="true"><use href="#i-check"/></svg><span>' +
        (booking.status.value === 'confirmed' ? 'Your booking is confirmed.' : 'We have your booking.') + ' A confirmation is on its way to your email.</span></p>' +
        '<h2 class="h3">Booking reference <b>' + esc(booking.reference) + '</b></h2>' +
        '<p>' + esc(fmtDate(booking.pickup_at)) + '<br>' + esc(booking.pickup.address) + (booking.dropoff ? ' to ' + esc(booking.dropoff.address) : '') + '</p>' +
        '<p>Total <b>' + esc(booking.total.formatted) + '</b></p>' +
        (note === 'test' ? '<p class="notice warn">Test mode: no payment was taken.</p>' : '') +
        '<div class="btnrow"><a class="btn" href="/manage?ref=' + encodeURIComponent(booking.reference) + '"><span class="label">Manage this booking</span></a>' +
        (CFG.user ? '' : '<a class="btn ghost" href="/account/register"><span class="label">Create an account</span></a>') + '</div></div>';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function summary() {
      var dlEl = $('#sumDl'), rows = [];
      if (el.from.value) rows.push(['From', el.from.value]);
      if (S.mode !== 'hourly' && el.to.value) rows.push(['To', el.to.value]);
      if (S.mode === 'hourly') rows.push(['Hours', el.hours.value]);
      if (el.when.value) rows.push(['Pick-up', fmtDate(el.when.value)]);
      if (S.mode !== 'hourly' && el.ret.checked && el.retWhen.value) rows.push(['Return', fmtDate(el.retWhen.value)]);
      rows.push(['Passengers', S.pax + (S.bags ? ', ' + S.bags + ' cases' : '')]);
      if (S.quote) rows.push(['Car', S.quote.vehicle_type.name]);
      dlEl.innerHTML = rows.map(function (r) { return '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>'; }).join('');
      $('#sumLines').innerHTML = S.quote ? S.quote.lines.filter(function (l) { return l.type !== 'tax'; }).map(function (l) { return '<li><span>' + esc(l.label) + '</span><span>' + esc(l.formatted) + '</span></li>'; }).join('') : '';
      $('#sumTotal').textContent = S.quote ? S.quote.total.formatted : '–';
      $('#sumVat').textContent = S.quote ? (S.quote.tax.included ? 'Includes VAT' : 'VAT added at checkout') : '';
      if (S.step === 4) updatePayLabel();
    }

    setMode(S.mode);
    go(0, true);
    summary();
  })();

  // ---------------------------------------------------------------- Stripe return page
  var poll = $('[data-confirm-poll]');
  if (poll) (function () {
    var ref = poll.dataset.reference, token = store.get('st:manage:' + ref), tries = 0, state = $('[data-state]', poll);
    if (!ref) { state.textContent = 'Thank you. Your confirmation is on its way to your email.'; return; }
    (function check() {
      api('GET', '/bookings/' + encodeURIComponent(ref), undefined, { 'X-Manage-Token': token }).then(function (d) {
        if (d.booking.status.value === 'confirmed' || d.booking.payment_status.value === 'paid') {
          state.innerHTML = '<b>Payment received. Booking ' + esc(ref) + ' is confirmed.</b> A confirmation is on its way to your email.';
        } else if (++tries < 15) { setTimeout(check, 2000); }
        else { state.textContent = 'Your payment is being processed. You will get an email as soon as it is confirmed.'; }
      }).catch(function () { state.textContent = 'Thank you. Your confirmation is on its way to your email.'; });
    })();
  })();

  // ---------------------------------------------------------------- manage my booking
  var manage = $('[data-manage]');
  if (manage) (function () {
    var form = $('[data-lookup]', manage), out = $('[data-booking]', manage), err = $('[data-error]', form);
    var current = null, token = null;

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = $('button[type=submit]', form); busy(btn, true, 'Looking…'); show(err, '');
      api('POST', '/bookings/lookup', { reference: form.elements.reference.value.trim(), email: form.elements.email.value.trim() })
        .then(function (d) { token = d.manage_token; store.set('st:manage:' + d.booking.reference, token); render(d.booking); })
        .catch(function (e) { show(err, e.message); }).then(function () { busy(btn, false); });
    });

    var ref = manage.dataset.reference;
    if (ref) {
      token = store.get('st:manage:' + ref);
      api('GET', '/bookings/' + encodeURIComponent(ref), undefined, { 'X-Manage-Token': token }).then(function (d) { render(d.booking); }).catch(function () {});
    }

    function hdr() { return { 'X-Manage-Token': token }; }

    function render(b) {
      current = b; form.hidden = true; out.hidden = false;
      var rows = [['Status', b.status.label], ['Pick-up', fmtDate(b.pickup_at)], ['From', b.pickup.address]];
      if (b.dropoff) rows.push(['To', b.dropoff.address]);
      if (b.hours) rows.push(['Hours', b.hours]);
      rows.push(['Car', b.vehicle_type ? b.vehicle_type.name : '']); rows.push(['Passengers', b.passengers + ', ' + b.luggage + ' cases']);
      if (b.flight_number) rows.push(['Flight', b.flight_number]);
      rows.push(['Total', b.total.formatted + ' (' + b.payment_status.label.toLowerCase() + ')']);
      out.innerHTML = '<div class="split"><div class="stack-lg">' +
        '<div class="card card-pad stack"><h2 class="h3">Booking ' + esc(b.reference) + '</h2><dl class="kv">' +
        rows.map(function (r) { return '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>'; }).join('') + '</dl>' +
        (b.driver ? '<p class="notice"><svg aria-hidden="true"><use href="#i-car"/></svg><span>Your driver is <b>' + esc(b.driver.first_name) + '</b>' + (b.vehicle ? ', ' + esc(b.vehicle.description) + ' (' + esc(b.vehicle.registration) + ')' : '') + '. Phone ' + esc(b.driver.phone) + '.</span></p>' : '') +
        (b.return_booking ? '<p class="small muted">Return: ' + esc(fmtDate(b.return_booking.pickup_at)) + ' (' + esc(b.return_booking.reference) + ')</p>' : '') +
        '</div>' +
        (b.can_change ? changeForm(b) : '') +
        '</div><aside class="card card-pad stack">' +
        (b.can_cancel ? '<h2 class="h3">Cancel</h2><p class="small muted" data-cancel-info>Checking your refund…</p><button class="btn ghost" type="button" data-cancel><span class="label">Cancel this booking</span></button><p class="notice err" data-cancel-err hidden></p>' : '<p class="muted">This booking can no longer be changed online. Please call us.</p>') +
        '</aside></div>';
      if (b.can_cancel) cancelPreview();
      var cf = $('[data-change]', out); if (cf) {
        cf.addEventListener('submit', submitChange);
        var vsel = cf.elements.vehicle_type_id;
        if (vsel) {
          loadCatalogue().then(function (cat) {
            if (!cat || !cat.vehicle_types) return;
            var curId = b.vehicle_type ? b.vehicle_type.id : null;
            vsel.innerHTML = cat.vehicle_types.map(function (v) {
              return '<option value="' + v.id + '"' + (v.id === curId ? ' selected' : '') + '>' +
                esc(v.name) + ' (up to ' + v.passengers + ' pax, ' + v.luggage + ' cases)</option>';
            }).join('');
          }).catch(function () {});
        }
      }
      var cb = $('[data-cancel]', out); if (cb) cb.addEventListener('click', doCancel);
    }

    function changeForm(b) {
      var curVeh = b.vehicle_type ? '<option value="' + b.vehicle_type.id + '" selected>' + esc(b.vehicle_type.name) + '</option>' : '';
      return '<form class="card card-pad stack" data-change novalidate><h2 class="h3">Change something</h2>' +
        '<p class="small muted">We will confirm by email. Fares are fixed per vehicle; upgrading your car or changing into a surcharge window updates the price for approval.</p><div class="grid2">' +
        '<div class="field"><label>New pick-up time</label><input type="datetime-local" name="pickup_at" value="' + ukLocal(b.pickup_at) + '"></div>' +
        '<div class="field"><label>Vehicle class</label><select name="vehicle_type_id">' + curVeh + '</select></div>' +
        '<div class="field"><label>Passengers</label><input type="number" name="passengers" min="1" max="16" value="' + b.passengers + '"></div>' +
        '<div class="field"><label>Large cases</label><input type="number" name="luggage" min="0" max="16" value="' + b.luggage + '"></div>' +
        '<div class="field"><label>Flight number</label><input name="flight_number" value="' + esc(b.flight_number || '') + '"></div></div>' +
        '<div class="field"><label>Notes for your driver</label><textarea name="customer_notes">' + esc(b.notes || '') + '</textarea></div>' +
        '<p class="notice err" data-change-err hidden></p><p class="notice" data-change-ok hidden></p>' +
        '<div class="btnrow"><button class="btn" type="submit"><span class="label">Send change request</span></button></div></form>';
    }

    function submitChange(ev) {
      ev.preventDefault();
      var f = ev.target, body = {}, b = current;
      var at = toIso(f.elements.pickup_at.value); if (at && at !== ukLocal(b.pickup_at)) body.pickup_at = at;
      if (f.elements.vehicle_type_id) {
        var vt = Number(f.elements.vehicle_type_id.value);
        if (vt && (!b.vehicle_type || vt !== b.vehicle_type.id)) body.vehicle_type_id = vt;
      }
      if (Number(f.elements.passengers.value) !== b.passengers) body.passengers = Number(f.elements.passengers.value);
      if (Number(f.elements.luggage.value) !== b.luggage) body.luggage = Number(f.elements.luggage.value);
      if ((f.elements.flight_number.value || '') !== (b.flight_number || '')) body.flight_number = f.elements.flight_number.value || null;
      if ((f.elements.customer_notes.value || '') !== (b.notes || '')) body.customer_notes = f.elements.customer_notes.value || null;
      var e1 = $('[data-change-err]', f), ok = $('[data-change-ok]', f); show(e1, ''); show(ok, '');
      if (!Object.keys(body).length) { show(e1, 'Nothing has changed yet.'); return; }
      var btn = $('button[type=submit]', f); busy(btn, true, 'Sending…');
      api('POST', '/bookings/' + encodeURIComponent(b.reference) + '/change-requests', body, hdr())
        .then(function (d) {
          var note = d.message;
          if (d.new_total) {
            var diff = d.new_total.pence - (b.total ? b.total.pence : 0);
            if (diff > 0) note += ' New price: ' + d.new_total.formatted + ' (+£' + (diff / 100).toFixed(2) + ' once approved).';
            else if (diff < 0) note += ' New price: ' + d.new_total.formatted + ' (-£' + (Math.abs(diff) / 100).toFixed(2) + ' refund once approved).';
            else note += ' Price remains ' + d.new_total.formatted + '.';
          }
          show(ok, note);
        })
        .catch(function (e) { show(e1, e.message); }).then(function () { busy(btn, false); });
    }

    function cancelPreview() {
      api('GET', '/bookings/' + encodeURIComponent(current.reference) + '/cancellation', undefined, hdr())
        .then(function (d) { $('[data-cancel-info]', out).textContent = d.summary; }).catch(function () { $('[data-cancel-info]', out).textContent = ''; });
    }

    function doCancel(ev) {
      var btn = ev.currentTarget, e1 = $('[data-cancel-err]', out);
      if (btn.dataset.sure !== '1') { btn.dataset.sure = '1'; btn.querySelector('.label').textContent = 'Yes, cancel it'; return; }
      busy(btn, true, 'Cancelling…');
      api('POST', '/bookings/' + encodeURIComponent(current.reference) + '/cancel', { reason: 'Cancelled online by the customer' }, hdr())
        .then(function (d) { render(d.booking); out.insertAdjacentHTML('afterbegin', '<p class="notice">' + esc(d.summary) + '</p>'); })
        .catch(function (e) { show(e1, e.message); busy(btn, false); });
    }
  })();

  // ---------------------------------------------------------------- enquiry forms
  $$('form[data-enquiry]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var err = $('[data-error]', f), btn = $('button[type=submit]', f); show(err, '');
      var b = { name: f.elements.name.value.trim(), email: f.elements.email.value.trim() || null, phone: f.elements.phone.value.trim() || null,
        service: f.elements.service.value || null, travel_date: f.elements.travel_date.value || null,
        passengers: f.elements.passengers.value ? Number(f.elements.passengers.value) : null, message: f.elements.message.value.trim(),
        campaign: tracking().utm_campaign || null, source: tracking().gclid ? 'google_ads' : (tracking().fbclid ? 'meta_ads' : 'website'), tracking: tracking() };
      if (f.elements.website.value) b.website = f.elements.website.value;
      busy(btn, true, 'Sending…');
      api('POST', '/leads', b).then(function () { $$('.grid2,.field,.btnrow,.enquiry-privacy-notice', f).forEach(function (x) { x.hidden = true; }); $('[data-done]', f).hidden = false; })
        .catch(function (e) { show(err, e.message); }).then(function () { busy(btn, false); });
    });
  });

  // ---------------------------------------------------------------- cookie consent and tracking
  (function () {
    var t = CFG.tracking || {}, bar = $('#cookieBar');
    if (!t.ga && !t.ads && !t.pixel) { $$('[data-cookie-settings]').forEach(function (b) { b.parentNode.hidden = true; }); return; }
    var choice = null; try { choice = localStorage.getItem('st:consent'); } catch (e) { /* ignore */ }
    function load() {
      if (t.ga || t.ads) {
        var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(t.ga || t.ads); document.head.appendChild(s);
        window.dataLayer = window.dataLayer || []; window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date()); if (t.ga) window.gtag('config', t.ga); if (t.ads) window.gtag('config', t.ads);
      }
      if (t.pixel) {
        /* Meta pixel base code */
        !function (f, b, e, v, n, t2, s2) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t2 = b.createElement(e); t2.async = !0; t2.src = v; s2 = b.getElementsByTagName(e)[0]; s2.parentNode.insertBefore(t2, s2); }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
        window.fbq('init', t.pixel); window.fbq('track', 'PageView');
      }
    }
    function set(v) { try { localStorage.setItem('st:consent', v); } catch (e) { /* ignore */ } bar.hidden = true; if (v === 'yes') load(); }
    if (t.consent === false || choice === 'yes') load(); else if (!choice) bar.hidden = false;
    $$('[data-consent]', bar).forEach(function (b) { b.addEventListener('click', function () { set(b.dataset.consent); }); });
    $$('[data-cookie-settings]').forEach(function (b) { b.addEventListener('click', function () { bar.hidden = false; }); });
  })();

  // ---------------------------------------------------------------- mobile drawer
  (function () {
    var btn = $('#mobileMenuBtn'), drawer = $('#mobileDrawer'), close = $('#mobileDrawerClose'), backdrop = $('#mobileDrawerBackdrop');
    if (!btn || !drawer) return;
    function openDrawer() {
      drawer.hidden = false;
      drawer.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
    }
    function closeDrawer() {
      drawer.hidden = true;
      drawer.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }
    btn.addEventListener('click', openDrawer);
    if (close) close.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
  })();
})();

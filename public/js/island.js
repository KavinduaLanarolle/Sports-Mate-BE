/* Sports Mate home: an animated map of Sri Lanka.
 * Island → tap a district → it zooms in and shows areas (towns like Nugegoda) with court counts
 * → tap an area → it zooms again and lists the courts. The URL hash keeps the place (#colombo/nugegoda),
 * so the phone's back button zooms out. */
(function () {
  'use strict';
  var root = document.querySelector('[data-isle]');
  if (!root) return;

  var NS = 'http://www.w3.org/2000/svg';
  var $ = function (s) { return root.querySelector(s); };
  var svg = $('[data-map]'), gD = $('[data-districts]'), gDots = $('[data-dots]'), gL = $('[data-labels]');
  var list = $('[data-list]'), crumbs = $('[data-crumbs]'), title = $('[data-title]'), sub = $('[data-sub]');
  var back = $('[data-back]'), tip = $('[data-tip]'), card = $('[data-card]');
  var streets = $('[data-streets]'), locBtn = $('[data-locate]'), week = root.querySelector('[data-week]');
  var lmap = null, lPins = null, lMe = null, me = null, askedLocation = false;
  var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var SPORTS = JSON.parse(document.getElementById('isle-sports').textContent);
  var ALL = JSON.parse(document.getElementById('isle-pins').textContent).filter(function (p) { return p.lat && p.lng; });

  var geo, towns, proj, full = [0, 0, 450, 793], vb = full.slice();
  var districts = {}; // id -> {id, name, el, bbox, pins}
  var sport = '', place = { d: null, a: null };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function el(tag, attrs, parent) { var e = document.createElementNS(NS, tag); for (var k in attrs) e.setAttribute(k, attrs[k]); if (parent) parent.appendChild(e); return e; }
  function slug(s) { return String(s).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); }
  function xy(lat, lng) { return [proj.ax * lng + proj.bx, proj.ay * Math.log(Math.tan(Math.PI / 4 + lat * Math.PI / 360)) + proj.by]; }
  function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
  function inFill(path, x, y) { var pt = svg.createSVGPoint(); pt.x = x; pt.y = y; return path.isPointInFill(pt); }

  Promise.all([
    fetch('/data/lk-districts.json').then(function (r) { return r.json(); }),
    fetch('/data/lk-towns.json').then(function (r) { return r.json(); }),
  ]).then(function (res) { geo = res[0]; towns = res[1]; proj = geo.projection; build(); });

  function build() {
    geo.districts.forEach(function (d, i) {
      var p = el('path', { d: d.path, class: 'dist', tabindex: 0, role: 'button', 'data-id': d.id }, gD);
      p.style.setProperty('--i', i);
      districts[d.id] = { id: d.id, name: d.name, el: p, bbox: d.bbox, pins: [], towns: [] };
      p.addEventListener('click', function () { go(d.id, null); });
      p.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(d.id, null); } });
      p.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse' && !place.d) showTip(d.id); });
      p.addEventListener('pointerleave', function () { tip.hidden = true; });
    });

    // Which district each town and court sits in, tested against the drawn shapes.
    var ds = Object.keys(districts).map(function (k) { return districts[k]; });
    function locate(x, y) {
      var hit = null, best = 1e9;
      ds.forEach(function (d) {
        var b = d.bbox;
        if (hit || x < b[0] - 1 || x > b[0] + b[2] + 1 || y < b[1] - 1 || y > b[1] + b[3] + 1) return;
        if (inFill(d.el, x, y)) hit = d;
      });
      if (hit) return hit;
      ds.forEach(function (d) { // on the coast, just outside a shape: nearest district centre
        var cx = d.bbox[0] + d.bbox[2] / 2, cy = d.bbox[1] + d.bbox[3] / 2, dd = (cx - x) * (cx - x) + (cy - y) * (cy - y);
        if (dd < best) { best = dd; hit = d; }
      });
      return hit;
    }
    // Postal "towns" include a few offices that aren't places people name (Parliament, hospitals, streets).
    towns = towns.filter(function (t) { return !/street|parliament|hospital|labour|secretariat|university|office|camp|\bsec\b|national/i.test(t[0]); });
    towns = towns.map(function (t) { var q = xy(t[1], t[2]); var d = locate(q[0], q[1]); var o = { name: t[0], lat: t[1], lng: t[2], x: q[0], y: q[1], d: d.id }; d.towns.push(o); return o; });
    ALL.forEach(function (p) {
      var q = xy(p.lat, p.lng); p.x = q[0]; p.y = q[1];
      var d = locate(p.x, p.y); p.d = d.id;
      // Area = nearest main town in the same district (postal towns, so names people use, like Nugegoda).
      var best = 1e9, k = Math.cos(p.lat * Math.PI / 180), pool = d.towns.length ? d.towns : towns;
      pool.forEach(function (t) { var dd = (t.lat - p.lat) * (t.lat - p.lat) + (t.lng - p.lng) * (t.lng - p.lng) * k * k; if (dd < best) { best = dd; p.a = t.name; } });
    });

    root.querySelectorAll('[data-sport]').forEach(function (b) {
      b.addEventListener('click', function () {
        sport = b.dataset.sport;
        root.querySelectorAll('[data-sport]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        card.hidden = true; render(false);
      });
    });
    back.addEventListener('click', up);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { if (!card.hidden) card.hidden = true; else up(); } });
    window.addEventListener('hashchange', fromHash);
    svg.addEventListener('click', function (e) { if (e.target === svg || e.target.classList.contains('isle-halo')) card.hidden = true; });

    root.classList.add('is-ready');
    fromHash(true);
  }

  function pins() { return ALL.filter(function (p) { return !sport || (p.sports || []).indexOf(sport) !== -1; }); }

  function go(d, a) {
    var h = d ? '#' + d + (a ? '/' + slug(a) : '') : '#';
    if (location.hash === h || (!d && !location.hash)) { fromHash(); return; }
    if (d) location.hash = h; else history.pushState('', document.title, location.pathname + location.search), fromHash();
  }
  function up() { if (place.a) go(place.d, null); else if (place.d) go(null, null); }

  function fromHash(first) {
    var parts = location.hash.replace(/^#/, '').split('/');
    var d = districts[parts[0]] ? parts[0] : null, a = null;
    if (d && parts[1]) {
      areas(districts[d], pins().filter(function (p) { return p.d === d; }));
      pins().some(function (p) { if (p.d === d && slug(p.A) === parts[1]) { a = p.A; return true; } return false; });
      if (!a) towns.some(function (t) { if (t.d === d && slug(t.name) === parts[1]) { a = t.name; return true; } return false; });
    }
    place = { d: d, a: a };
    card.hidden = true; tip.hidden = true;
    render(first !== true);
  }

  function render(animate) {
    var P = pins(), d = place.d && districts[place.d];
    root.dataset.level = place.a ? 'area' : (d ? 'district' : 'island');
    back.hidden = !d;

    // District shading by how many courts are in each.
    var counts = {}, partners = {}, max = 1;
    P.forEach(function (p) { counts[p.d] = (counts[p.d] || 0) + 1; if (p.kind === 'partner') partners[p.d] = 1; });
    Object.keys(counts).forEach(function (k) { if (counts[k] > max) max = counts[k]; });
    Object.keys(districts).forEach(function (k) {
      var D = districts[k], c = counts[k] || 0;
      D.el.style.setProperty('--heat', c ? (0.08 + 0.92 * Math.pow(c / max, 0.6)).toFixed(3) : 0);
      D.el.classList.toggle('is-on', k === place.d);
      D.el.classList.toggle('is-off', !!d && k !== place.d);
      D.el.classList.toggle('has-partner', !!partners[k]);
      D.el.setAttribute('aria-label', D.name + ', ' + plural(c, 'court', 'courts'));
    });

    // Where to look.
    var target = full;
    var inD = d ? P.filter(function (p) { return p.d === d.id; }) : [];
    var groups = d ? areas(d, inD) : [];
    var inA = place.a ? inD.filter(function (p) { return p.A === place.a; }) : [];
    if (place.a && inA.length) target = fit(inA.map(function (p) { return [p.x, p.y]; }), 10);
    else if (place.a) { var t = towns.filter(function (t) { return t.name === place.a; })[0]; if (t) target = fit([[t.x, t.y]], 10); }
    else if (d) target = fit([[d.bbox[0], d.bbox[1]], [d.bbox[0] + d.bbox[2], d.bbox[1] + d.bbox[3]]], 0);
    zoom(target, animate);

    if (place.a) showStreets(inA); else hideStreets();

    // Dots and area labels.
    gDots.textContent = ''; gL.textContent = '';
    var shown = place.a ? inA : (d ? inD : P);
    var scale = target[2] / Math.max(svg.getBoundingClientRect().width, 1); // SVG units per screen pixel, so dots and labels keep their size
    shown.forEach(function (p, i) {
      var c = el('circle', { cx: p.x.toFixed(2), cy: p.y.toFixed(2), r: (p.kind === 'partner' ? 5.5 : 3.6) * scale * (d ? 1 : 0.7), class: 'pin ' + (p.kind === 'partner' ? 'p' : 'l'), tabindex: d ? 0 : -1 }, gDots);
      c.style.setProperty('--i', Math.min(i, 60));
      if (d) {
        c.setAttribute('role', 'button'); c.setAttribute('aria-label', p.name);
        c.addEventListener('click', function (e) { e.stopPropagation(); openCard(p); });
        c.addEventListener('keydown', function (e) { if (e.key === 'Enter') openCard(p); });
      }
    });

    if (d && !place.a) {
      groups.forEach(function (g) {
        var gx = g.x, gy = g.y, fs = 13 * scale, w = (g.name.length * 0.58 + 2.4 + String(g.n).length * 0.62) * fs;
        var lab = el('g', { class: 'area-lab', tabindex: 0, role: 'button', 'aria-label': g.name + ', ' + plural(g.n, 'court', 'courts'), transform: 'translate(' + gx.toFixed(2) + ' ' + (gy - 9 * scale).toFixed(2) + ')' }, gL);
        el('rect', { x: (-w / 2).toFixed(2), y: (-fs * 1.05).toFixed(2), width: w.toFixed(2), height: (fs * 1.75).toFixed(2), rx: (fs * 0.87).toFixed(2) }, lab);
        var tx = el('text', { x: 0, y: (fs * 0.3).toFixed(2), 'font-size': fs.toFixed(2), 'text-anchor': 'middle' }, lab);
        tx.textContent = g.name + '  ';
        var ts = el('tspan', { class: 'n' }, tx); ts.textContent = g.n;
        lab.addEventListener('click', function (e) { e.stopPropagation(); go(d.id, g.name); });
        lab.addEventListener('keydown', function (e) { if (e.key === 'Enter') go(d.id, g.name); });
      });
    }

    // Side panel.
    crumbs.innerHTML = '<a href="#" data-go="">Sri Lanka</a>' + (d ? '<span>›</span><a href="#' + d.id + '">' + esc(d.name) + '</a>' : '') + (place.a ? '<span>›</span><b>' + esc(place.a) + '</b>' : '');
    var sName = sport ? SPORTS[sport].toLowerCase() : 'sports';
    if (place.a) {
      title.textContent = place.a + '.';
      sub.textContent = inA.length ? plural(inA.length, 'court', 'courts') + ' in ' + place.a + '. Red ones take bookings online.' : 'No ' + sName + ' courts listed here yet.';
      if (me) inA.sort(function (x, y) { return km(x) - km(y); });
      list.innerHTML = inA.map(courtItem).join('') || empty(place.a);
    } else if (d) {
      title.textContent = d.name + '.';
      sub.textContent = inD.length ? plural(inD.length, 'court', 'courts') + ' in ' + groups.length + ' ' + (groups.length === 1 ? 'area' : 'areas') + '. Tap an area to zoom in.' : 'No ' + sName + ' courts listed in ' + d.name + ' yet.';
      list.innerHTML = groups.map(function (g) {
        return '<li><button type="button" class="row" data-area="' + esc(g.name) + '"><span><b>' + esc(g.name) + '</b><small>' + (g.p ? plural(g.p, 'takes bookings', 'take bookings') : 'On the map') + '</small></span><em>' + g.n + '</em></button></li>';
      }).join('') || empty(d.name);
    } else {
      title.textContent = 'Every court in Sri Lanka.';
      sub.textContent = P.length ? plural(P.length, sport ? SPORTS[sport].toLowerCase() + ' court' : 'court', sport ? SPORTS[sport].toLowerCase() + ' courts' : 'courts') + ' across ' + Object.keys(counts).length + ' districts. Tap a district to zoom in.' : 'Tap a district to zoom in.';
      list.innerHTML = Object.keys(districts).map(function (k) { return districts[k]; })
        .sort(function (a, b) { return (counts[b.id] || 0) - (counts[a.id] || 0) || a.name.localeCompare(b.name); })
        .map(function (D) { return '<li><button type="button" class="row" data-district="' + D.id + '"><span><b>' + esc(D.name) + '</b><small>' + (partners[D.id] ? 'Book online here' : 'District') + '</small></span><em>' + (counts[D.id] || 0) + '</em></button></li>'; }).join('');
    }
    list.scrollTop = 0;
    list.querySelectorAll('[data-district]').forEach(function (b) { b.addEventListener('click', function () { go(b.dataset.district, null); }); b.addEventListener('pointerenter', function () { districts[b.dataset.district].el.classList.add('is-hint'); }); b.addEventListener('pointerleave', function () { districts[b.dataset.district].el.classList.remove('is-hint'); }); });
    list.querySelectorAll('[data-area]').forEach(function (b) { b.addEventListener('click', function () { go(place.d, b.dataset.area); }); });
    list.querySelectorAll('[data-pin]').forEach(function (b) { b.addEventListener('click', function () { openCard(ALL.filter(function (p) { return p.id === b.dataset.pin; })[0]); }); });
    crumbs.querySelector('[data-go]').addEventListener('click', function (e) { e.preventDefault(); go(null, null); });
  }

  // Areas for a district: courts go to their nearest town; towns too close to a busier one on screen
  // are folded into it, so labels never pile up (the list and zoom use the same areas).
  function areas(d, ps) {
    var box = fit([[d.bbox[0], d.bbox[1]], [d.bbox[0] + d.bbox[2], d.bbox[1] + d.bbox[3]]], 0);
    var px = Math.max(svg.getBoundingClientRect().width, 1) / box[2]; // screen pixels per SVG unit at district zoom
    var raw = group(ps, 'a'), kept = [];
    raw.forEach(function (g) {
      var w = (g.name.length * 7.6 + 34) / px, h = 30 / px;
      var hit = null;
      kept.forEach(function (k) { if (!hit && Math.abs(k.x - g.x) < (k.w + w) / 2 && Math.abs(k.y - g.y) < (k.h + h) / 2) hit = k; });
      if (hit) hit.members.push(g.name); else { g.w = w; g.h = h; g.members = [g.name]; kept.push(g); }
    });
    var to = {};
    kept.forEach(function (k) { k.members.forEach(function (m) { to[m] = k.name; }); });
    ps.forEach(function (p) { p.A = to[p.a] || p.a; });
    // keep label positions at the kept town's own courts so they stay on top of them
    return group(ps, 'A').map(function (g) { var k = kept.filter(function (x) { return x.name === g.name; })[0]; if (k) { g.x = k.x; g.y = k.y; } return g; });
  }

  function group(ps, key) {
    key = key || 'A';
    var m = {};
    ps.forEach(function (p) { var g = m[p[key]] || (m[p[key]] = { name: p[key], n: 0, p: 0, sx: 0, sy: 0 }); g.n++; g.sx += p.x; g.sy += p.y; if (p.kind === 'partner') g.p++; });
    return Object.keys(m).map(function (k) { var g = m[k]; g.x = g.sx / g.n; g.y = g.sy / g.n; return g; })
      .sort(function (a, b) { return b.n - a.n || a.name.localeCompare(b.name); });
  }

  function courtItem(p) {
    var sp = (p.sports || []).map(function (s) { return SPORTS[s]; }).filter(Boolean).slice(0, 3).join(', ');
    var dist = me ? ' · ' + fmtKm(km(p)) : '';
    return '<li><button type="button" class="row" data-pin="' + esc(p.id) + '"><span><b>' + esc(p.name) + '</b><small>' + esc((sp || 'Sports venue') + dist) + '</small></span>' +
      (p.kind === 'partner' ? '<em class="book">' + (p.price_from ? 'From LKR ' + Number(p.price_from).toLocaleString('en-US') : 'Book') + '</em>' : '<em class="muted">Listed</em>') + '</button></li>';
  }
  function empty(where) { return '<li class="empty">Nothing in ' + esc(where) + ' yet. <a href="/owners">Own a court here? List it free.</a></li>'; }

  function openCard(p) {
    if (!p) return;
    if (p.kind === 'partner' && p.slug) { openWeek(p); return; }
    var sp = (p.sports || []).map(function (s) { return SPORTS[s]; }).filter(Boolean).join(' · ');
    var dir = 'https://www.google.com/maps/dir/?api=1&destination=' + p.lat + ',' + p.lng;
    card.innerHTML = '<button type="button" class="x" aria-label="Close">×</button>' +
      '<p class="k">' + (p.kind === 'partner' ? '<i class="dot p"></i>Books online' : '<i class="dot l"></i>On the map') + '</p>' +
      '<h2>' + esc(p.name) + '</h2><p class="m">' + esc([p.a, sp, me ? fmtKm(km(p)) + ' away' : ''].filter(Boolean).join(' · ')) + '</p>' +
      (p.kind === 'partner' && p.price_from ? '<p class="price">From LKR ' + Number(p.price_from).toLocaleString('en-US') + ' an hour</p>' : '') +
      '<div class="acts">' +
      (p.url ? '<a class="sm-btn sm-btn-primary" href="' + esc(p.url) + '">Book a time</a>' : '') +
      (p.phone ? '<a class="sm-btn" href="tel:' + esc(String(p.phone).replace(/\s+/g, '')) + '">Call</a>' : '') +
      (p.website ? '<a class="sm-btn" href="' + esc(p.website) + '" target="_blank" rel="noopener nofollow">Website</a>' : '') +
      '<a class="sm-btn" href="' + dir + '" target="_blank" rel="noopener">Directions</a></div>' +
      (p.claim_url ? '<a class="claim" href="' + esc(p.claim_url) + '">Own this court? Claim it free</a>' : '');
    card.hidden = false;
    card.querySelector('.x').addEventListener('click', function () { card.hidden = true; });
    gDots.querySelectorAll('.pin').forEach(function (c) { c.classList.remove('is-picked'); });
  }

  function showTip(id) {
    var D = districts[id], n = pins().filter(function (p) { return p.d === id; }).length;
    tip.innerHTML = '<b>' + esc(D.name) + '</b> ' + plural(n, 'court', 'courts');
    var r = D.el.getBoundingClientRect(), s = root.querySelector('.isle-stage').getBoundingClientRect();
    tip.style.left = (r.left - s.left + r.width / 2) + 'px'; tip.style.top = (r.top - s.top) + 'px';
    tip.hidden = false;
  }

  // A view box around some points, padded, never tighter than min, shaped like the stage.
  function fit(pts, min) {
    var x0 = 1e9, y0 = 1e9, x1 = -1e9, y1 = -1e9;
    pts.forEach(function (q) { x0 = Math.min(x0, q[0]); y0 = Math.min(y0, q[1]); x1 = Math.max(x1, q[0]); y1 = Math.max(y1, q[1]); });
    var w = Math.max(x1 - x0, min || 0), h = Math.max(y1 - y0, min || 0), cx = (x0 + x1) / 2, cy = (y0 + y1) / 2;
    w *= 1.25; h *= 1.18;
    var box = svg.getBoundingClientRect(), ar = box.width / Math.max(box.height, 1) || 0.57;
    if (w / h > ar) h = w / ar; else w = h * ar;
    return [cx - w / 2, cy - h / 2, w, h];
  }

  var raf = 0;
  function zoom(to, animate) {
    cancelAnimationFrame(raf);
    var from = vb.slice(), t0 = performance.now(), dur = still || !animate ? 0 : 850;
    function step(now) {
      var k = dur ? Math.min(1, (now - t0) / dur) : 1, e = k < .5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2;
      vb = from.map(function (v, i) { return v + (to[i] - v) * e; });
      svg.setAttribute('viewBox', vb.map(function (v) { return v.toFixed(2); }).join(' '));
      if (k < 1) raf = requestAnimationFrame(step);
    }
    raf = requestAnimationFrame(step);
  }

  // ---- Area level: real streets, the courts, and where you are ----
  function showStreets(ps) {
    root.classList.add('is-streets');
    locBtn.hidden = false;
    if (!window.L) return;
    if (!lmap) {
      lmap = L.map(streets, { zoomControl: false, attributionControl: true, zoomSnap: 0.25 });
      L.control.zoom({ position: 'bottomright' }).addTo(lmap);
      L.tileLayer(root.dataset.tiles || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(lmap);
      lPins = L.layerGroup().addTo(lmap);
      lmap.on('zoomend', names);
    }
    setTimeout(function () {
      lmap.invalidateSize();
      lPins.clearLayers();
      var pts = [];
      ps.forEach(function (p) {
        var m = L.marker([p.lat, p.lng], { icon: L.divIcon({ className: 'lpin ' + (p.kind === 'partner' ? 'p' : 'l'), html: '<span></span><b>' + esc(p.name) + '</b>', iconSize: [18, 18], iconAnchor: [9, 9] }), title: p.name, keyboard: true });
        m.on('click', function () { openCard(p); });
        m.addTo(lPins); pts.push([p.lat, p.lng]);
      });
      if (me && (!pts.length || pts.some(function (q) { return dist(me, { lat: q[0], lng: q[1] }) < 20; }))) pts.push([me.lat, me.lng]);
      if (!pts.length) { var t = towns.filter(function (t) { return t.name === place.a; })[0]; if (t) pts.push([t.lat, t.lng]); }
      if (pts.length === 1) lmap.setView(pts[0], 15, { animate: false });
      else if (pts.length) lmap.fitBounds(pts, { padding: [56, 56], maxZoom: 16, animate: false });
      drawMe(); names();
    }, still ? 0 : 520);
    if (!askedLocation) { askedLocation = true; locate(false); }
  }
  // Court names next to pins only when there's room: close in, or few courts.
  function names() { if (lmap) streets.classList.toggle('show-names', lmap.getZoom() >= 16 || lPins.getLayers().length <= 8); }
  function hideStreets() { root.classList.remove('is-streets'); locBtn.hidden = true; }

  function locate(recentre) {
    if (!navigator.geolocation) return;
    locBtn.classList.add('is-busy');
    navigator.geolocation.getCurrentPosition(function (pos) {
      me = { lat: pos.coords.latitude, lng: pos.coords.longitude };
      locBtn.classList.remove('is-busy');
      drawMe();
      if (recentre && lmap) lmap.flyTo([me.lat, me.lng], Math.max(lmap.getZoom(), 14), { duration: still ? 0 : 0.8 });
      if (place.a) render(false);
    }, function () { locBtn.classList.remove('is-busy'); if (recentre) { locBtn.querySelector('span').textContent = 'Location is off'; } }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
  }
  function drawMe() {
    if (!lmap || !me) return;
    if (lMe) lMe.remove();
    lMe = L.marker([me.lat, me.lng], { icon: L.divIcon({ className: 'lme', html: '<span></span>', iconSize: [20, 20], iconAnchor: [10, 10] }), interactive: false, zIndexOffset: 1000 }).addTo(lmap);
  }
  locBtn.addEventListener('click', function () { locate(true); });
  function dist(a, b) { var R = 6371, dLa = (b.lat - a.lat) * Math.PI / 180, dLo = (b.lng - a.lng) * Math.PI / 180, x = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(a.lat * Math.PI / 180) * Math.cos(b.lat * Math.PI / 180) * Math.sin(dLo / 2) * Math.sin(dLo / 2); return 2 * R * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x)); }
  function km(p) { return me ? dist(me, p) : 0; }
  function fmtKm(d) { return d < 1 ? Math.round(d * 1000 / 50) * 50 + ' m' : (d < 10 ? d.toFixed(1) : Math.round(d)) + ' km'; }

  // ---- Week view: every open time for the next seven days, with filters ----
  var wk = null; // {pin, data, court, tod, len, pick}
  var TOD = { any: [0, 24, 'Any time'], morning: [0, 12, 'Morning'], afternoon: [12, 17, 'Afternoon'], evening: [17, 24, 'Evening'] };
  function openWeek(p, sportSlug) {
    wk = wk && wk.pin === p ? wk : { pin: p, court: '', tod: 'any', len: 1, pick: null };
    week.hidden = false; document.body.classList.add('wk-open');
    week.innerHTML = '<div class="wk-in"><header class="wk-head"><button type="button" class="x" data-wk-close aria-label="Close">×</button><div><p class="k"><i class="dot p"></i>Books online</p><h2>' + esc(p.name) + '</h2><p class="m">' + esc(p.a || p.area || '') + '</p></div></header><div class="wk-load">Loading open times…</div></div>';
    week.querySelector('[data-wk-close]').addEventListener('click', closeWeek);
    var q = '/api/v1/venues/' + encodeURIComponent(p.slug) + '/week' + (sportSlug ? '?sport=' + encodeURIComponent(sportSlug) : '');
    fetch(q, { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (d) { wk.data = d; if (!d.courts.some(function (c) { return String(c.id) === wk.court; })) wk.court = ''; wk.pick = null; drawWeek(); })
      .catch(function () { week.querySelector('.wk-load').innerHTML = 'Could not load times. <a href="' + esc(p.url) + '">Open the venue page</a>'; });
  }
  function closeWeek() { week.hidden = true; document.body.classList.remove('wk-open'); }

  function cellFor(day, h) {
    var d = wk.data, len = wk.len, common = null, price = 0;
    for (var k = 0; k < len; k++) {
      var s = day.slots.filter(function (x) { return x.hour === h + k; })[0];
      if (!s || s.state === 'past' || !s.free.length) return null;
      var f = wk.court ? s.free.filter(function (id) { return String(id) === wk.court; }) : s.free;
      common = common ? common.filter(function (id) { return f.indexOf(id) !== -1; }) : f.slice();
      if (!common.length) return null;
      price += s.price || 0;
    }
    return { courts: common, price: price, last: common.length === 1 && d.courts.length > 1 && !wk.court };
  }
  function short(n) { return n >= 1000 ? (n / 1000).toFixed(n % 1000 ? 1 : 0).replace('.0', '') + 'k' : String(n); }
  function dayName(iso, i) { var dt = new Date(iso + 'T00:00:00'); return { top: i === 0 ? 'Today' : dt.toLocaleDateString('en-GB', { weekday: 'short' }), num: dt.getDate(), long: dt.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) }; }
  function hour(h) { var hh = h % 24, s = hh < 12 ? 'AM' : 'PM', t = hh % 12 === 0 ? 12 : hh % 12; return t + ' ' + s; }

  function drawWeek() {
    var d = wk.data, p = wk.pin, t = TOD[wk.tod];
    var hours = []; d.days[0] && d.days[0].slots.forEach(function (s) { if (s.hour >= t[0] && s.hour < t[1] && s.hour + wk.len <= d.days[0].slots[d.days[0].slots.length - 1].hour + 1) hours.push(s.hour); });
    var any = false;
    var grid = '<div class="wk-grid" role="grid" style="--days:' + d.days.length + '"><div class="wk-corner"></div>' +
      d.days.map(function (day, i) { var n = dayName(day.date, i); return '<div class="wk-day" role="columnheader"><small>' + n.top + '</small><b>' + n.num + '</b></div>'; }).join('') +
      hours.map(function (h) {
        return '<div class="wk-hour" role="rowheader">' + hour(h) + '</div>' + d.days.map(function (day, i) {
          var c = cellFor(day, h), on = wk.pick && wk.pick.date === day.date && wk.pick.h === h;
          if (c) any = true;
          return c ? '<button type="button" class="wk-cell' + (c.last ? ' last' : '') + (on ? ' on' : '') + '" data-d="' + i + '" data-h="' + h + '" aria-pressed="' + on + '" aria-label="' + esc(dayName(day.date, i).long + ', ' + hour(h) + ', LKR ' + c.price) + '">' + short(c.price) + '</button>'
            : '<span class="wk-cell off" aria-hidden="true"></span>';
        }).join('');
      }).join('') + '</div>';
    var seg = function (name, opts, cur) { return '<div class="seg" role="group" aria-label="' + name + '">' + opts.map(function (o) { return '<button type="button" data-' + name + '="' + o[0] + '" aria-pressed="' + (String(cur) === String(o[0])) + '">' + o[1] + '</button>'; }).join('') + '</div>'; };
    var pk = wk.pick, sum = '';
    if (pk) {
      var day = d.days[pk.i], n = dayName(day.date, pk.i);
      var qs = 'venue=' + encodeURIComponent(d.venue.slug) + '&sport=' + encodeURIComponent(d.sport) + '&date=' + day.date + '&start=' + pk.h + '&end=' + (pk.h + wk.len) + (wk.court ? '&court=' + wk.court : '');
      sum = '<div class="wk-bar"><div><b>LKR ' + pk.price.toLocaleString('en-US') + '</b><span>' + n.long + ' · ' + hour(pk.h) + ' – ' + hour(pk.h + wk.len) + '</span></div><a class="sm-btn sm-btn-primary" href="/checkout?' + qs + '">Continue</a></div>';
    }
    week.querySelector('.wk-in').innerHTML =
      '<header class="wk-head"><button type="button" class="x" data-wk-close aria-label="Close">×</button><div><p class="k"><i class="dot p"></i>Books online · free cancel until ' + d.venue.free_cancel_hours + ' hrs before</p><h2>' + esc(d.venue.name) + '</h2><p class="m">' + esc([p.a || d.venue.area, me ? fmtKm(km(p)) + ' away' : ''].filter(Boolean).join(' · ')) + '</p></div></header>' +
      '<div class="wk-filters">' +
      (d.sports.length > 1 ? '<div class="chips">' + d.sports.map(function (s) { return '<button type="button" class="chip" data-wsport="' + esc(s.slug) + '" aria-pressed="' + (s.slug === d.sport) + '">' + esc(s.name) + '</button>'; }).join('') + '</div>' : '') +
      '<div class="wk-row">' + seg('tod', Object.keys(TOD).map(function (k) { return [k, TOD[k][2]]; }), wk.tod) +
      seg('len', [[1, '1 hr'], [2, '2 hrs'], [3, '3 hrs']], wk.len) +
      (d.courts.length > 1 ? '<select class="sm-input wk-court" data-wcourt aria-label="Court"><option value="">Any court</option>' + d.courts.map(function (c) { return '<option value="' + c.id + '"' + (String(c.id) === wk.court ? ' selected' : '') + '>' + esc(c.name) + '</option>'; }).join('') + '</select>' : '') +
      '</div></div>' +
      '<div class="wk-scroll">' + (any ? grid : '<p class="wk-none">No open ' + (wk.len > 1 ? wk.len + '-hour ' : '') + 'times ' + (wk.tod === 'any' ? 'this week' : 'in the ' + TOD[wk.tod][2].toLowerCase()) + '. Try another filter.</p>') +
      '<p class="wk-help">Prices are per booking in LKR. Orange means the last free court. <a href="' + esc(p.url) + '">Venue details</a></p></div>' + sum;

    week.querySelector('[data-wk-close]').addEventListener('click', closeWeek);
    week.querySelectorAll('[data-wsport]').forEach(function (b) { b.addEventListener('click', function () { openWeek(p, b.dataset.wsport); }); });
    week.querySelectorAll('[data-tod]').forEach(function (b) { b.addEventListener('click', function () { wk.tod = b.dataset.tod; wk.pick = null; drawWeek(); }); });
    week.querySelectorAll('[data-len]').forEach(function (b) { b.addEventListener('click', function () { wk.len = +b.dataset.len; wk.pick = null; drawWeek(); }); });
    var cs = week.querySelector('[data-wcourt]'); if (cs) cs.addEventListener('change', function () { wk.court = cs.value; wk.pick = null; drawWeek(); });
    week.querySelectorAll('.wk-cell[data-d]').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = +b.dataset.d, h = +b.dataset.h, c = cellFor(d.days[i], h);
        wk.pick = wk.pick && wk.pick.i === i && wk.pick.h === h ? null : { i: i, h: h, date: d.days[i].date, price: c.price };
        var y = week.querySelector('.wk-scroll').scrollTop; drawWeek(); week.querySelector('.wk-scroll').scrollTop = y;
      });
    });
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !week.hidden) { e.stopImmediatePropagation(); closeWeek(); } }, true);

  var resizeT;
  window.addEventListener('resize', function () { clearTimeout(resizeT); resizeT = setTimeout(function () { if (geo) render(false); }, 150); });
})();

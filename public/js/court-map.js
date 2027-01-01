/* Sports Mate court map: Leaflet + OpenStreetMap tiles, clustered pins.
   Partner venues (bookable) are red; other courts are white with a grey ring. */
window.SportsMateMap = function (el, opts) {
  const pins = opts.pins || [];
  const map = L.map(el, { zoomControl: !opts.preview, scrollWheelZoom: !opts.preview, dragging: !opts.preview || !L.Browser.mobile, attributionControl: true })
    .setView([7.85, 80.7], 7);
  L.tileLayer(opts.tiles, { maxZoom: 19, attribution: opts.attribution }).addTo(map);

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const label = k => (opts.sports || {})[k] || k;
  const lkr = n => 'LKR ' + Number(n).toLocaleString('en-LK');

  const popup = p => {
    const sports = (p.sports || []).map(label).join(' · ');
    if (p.kind === 'partner') {
      return `<span class="tag red">Book on Sports Mate</span><h3>${esc(p.name)}</h3>
        <span class="sm-meta">${esc(p.area || '')}${sports ? ' · ' + esc(sports) : ''}</span>
        ${p.price_from ? `<span class="sm-meta">From <b>${lkr(p.price_from)}</b> per hour</span>` : ''}
        <a class="sm-btn sm-btn-primary" href="${esc(p.url)}">Book a time</a>`;
    }
    return `<span class="tag">Not on Sports Mate yet</span><h3>${esc(p.name)}</h3>
      <span class="sm-meta">${esc(p.area || '')}${sports ? (p.area ? ' · ' : '') + esc(sports) : ''}</span>
      ${p.phone ? `<a href="tel:${esc(p.phone)}">${esc(p.phone)}</a>` : ''}
      ${p.website ? `<a href="${esc(p.website)}" target="_blank" rel="noopener nofollow">Website</a>` : ''}
      <a class="sm-btn sm-btn-soft" href="${esc(p.claim_url)}">Own this court? Claim it</a>`;
  };

  const icon = kind => L.divIcon({ className: kind === 'partner' ? 'pin-p' : 'pin-l', iconSize: kind === 'partner' ? [20, 20] : [14, 14] });
  const group = L.markerClusterGroup ? L.markerClusterGroup({
    showCoverageOnHover: false, maxClusterRadius: 44,
    iconCreateFunction: c => {
      const hasP = c.getAllChildMarkers().some(m => m.options.kind === 'partner');
      return L.divIcon({ html: `<div>${c.getChildCount()}</div>`, className: 'marker-cluster' + (hasP ? ' has-p' : ''), iconSize: [40, 40] });
    },
  }) : L.layerGroup();

  const byId = {};
  // Partners last so they sit on top.
  [...pins].sort((a, b) => (a.kind === 'partner') - (b.kind === 'partner')).forEach(p => {
    const m = L.marker([p.lat, p.lng], { icon: icon(p.kind), kind: p.kind, zIndexOffset: p.kind === 'partner' ? 1000 : 0, title: p.name });
    if (!opts.preview) m.bindPopup(popup(p));
    group.addLayer(m);
    byId[p.id] = m;
  });
  map.addLayer(group);
  if (pins.length && opts.fit) map.fitBounds(L.latLngBounds(pins.map(p => [p.lat, p.lng])).pad(0.1), { maxZoom: 14 });

  return {
    map,
    open(id) {
      const m = byId[id];
      if (!m) return;
      if (group.zoomToShowLayer) group.zoomToShowLayer(m, () => m.openPopup());
      else { map.setView(m.getLatLng(), 15); m.openPopup(); }
    },
    locate() { map.locate({ setView: true, maxZoom: 13 }); },
  };
};

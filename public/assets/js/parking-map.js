/* Find Parking map (Leaflet + MapTiler). Markers come from the JSON inside [data-parking-map]. */
(() => {
  'use strict';
  const panel = document.querySelector('[data-parking-map]');
  if (!panel) return;
  const config = JSON.parse(panel.querySelector('script[type="application/json"]').textContent);
  const fail = (message) => {
    panel.querySelector('.map-canvas').hidden = true;
    panel.classList.add('is-fallback');
    const box = panel.querySelector('.map-fallback');
    box.textContent = message;
    box.hidden = false;
    document.querySelectorAll('[data-show-on-map]').forEach((b) => { b.hidden = true; });
  };
  const el = (tag, props = {}, ...children) => {
    const n = Object.assign(document.createElement(tag), props);
    n.append(...children);
    return n;
  };
  // Distances still work without the map, so location is requested either way.
  const askLocation = () => document.querySelector('[data-locate]')?.click();

  if (!config.key) { fail('The map is not configured yet. Use the list on this page.'); askLocation(); return; }
  const plugin = window.L && (L.maptiler || window.leafletmaptilersdk);
  if (!plugin || !window.maptilersdk) { fail('The map could not be loaded. Check the internet connection and reload.'); askLocation(); return; }

  const map = L.map(panel.querySelector('.map-canvas'), { center: [config.center.lat, config.center.lng], zoom: 13 });
  let ready = false;
  try {
    const layer = plugin.maptilerLayer({ apiKey: config.key, style: plugin.MapStyle.STREETS, language: plugin.Language.ENGLISH });
    layer.on('ready', () => { ready = true; });
    // Single tile errors after loading are harmless; a failed start means a bad key or no WebGL.
    layer.on('error', () => { if (!ready) fail('The map could not be loaded. Use the list on this page.'); });
    layer.addTo(map);
    setTimeout(() => { if (!ready) fail('The map is taking too long to load. Use the list on this page.'); }, 20000);
  } catch {
    fail('The map could not be loaded. Use the list on this page.');
  }

  const pinIcon = (lot) => L.divIcon({ className: '', html: el('div', { className: `map-pin tone-${lot.tone}`, textContent: lot.available }).outerHTML, iconSize: [40, 28] });
  const popup = (lot) => el('div', { className: 'map-info' },
    el('b', { textContent: lot.name }), el('p', { textContent: lot.address }), el('p', { textContent: `${lot.state} · ${lot.vacancy}` }),
    el('p', { textContent: `${lot.available} available · ${lot.occupied} occupied · ${lot.total} total` }), el('p', { textContent: lot.rate }),
    el('p', {}, el('a', { href: lot.url, textContent: 'View details' }), ' · ',
      el('a', { href: `https://www.google.com/maps/dir/?api=1&destination=${lot.lat},${lot.lng}`, target: '_blank', rel: 'noopener', textContent: 'Directions' })));

  const markers = new Map();
  config.lots.filter((l) => l.lat !== null).forEach((lot) => {
    const marker = L.marker([lot.lat, lot.lng], { icon: pinIcon(lot), title: lot.name, alt: lot.name }).addTo(map).bindPopup(() => popup(lot));
    marker.on('popupopen', () => document.querySelectorAll('[data-lot-card]').forEach((c) => {
      const on = c.dataset.lotCard === String(lot.id);
      c.classList.toggle('is-selected', on);
    }));
    marker.on('click', () => document.querySelector(`[data-lot-card="${lot.id}"]`)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
    marker.on('popupclose', () => document.querySelector(`[data-lot-card="${lot.id}"]`)?.classList.remove('is-selected'));
    markers.set(lot.id, { marker, lot });
  });
  const points = () => [...markers.values()].map((m) => m.marker.getLatLng());
  if (markers.size > 1) map.fitBounds(L.latLngBounds(points()), { padding: [48, 48], maxZoom: 16 });
  else if (markers.size === 1) map.setView(points()[0], 16);

  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-show-on-map]');
    const hit = button && markers.get(Number(button.dataset.showOnMap));
    if (!hit) return;
    // On small screens the map has just been shown, so let it measure itself first.
    setTimeout(() => {
      map.invalidateSize();
      map.setView(hit.marker.getLatLng(), 16);
      hit.marker.openPopup();
      panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }, 60);
  });

  // Pointing at a result highlights its pin
  const highlight = (card, on) => {
    const hit = markers.get(Number(card.dataset.lotCard));
    const el = hit?.marker.getElement();
    if (!el) return;
    el.classList.toggle('pin-active', on);
    hit.marker.setZIndexOffset(on ? 1000 : 0);
  };
  document.querySelectorAll('[data-lot-card]').forEach((card) => {
    card.addEventListener('mouseenter', () => highlight(card, true));
    card.addEventListener('mouseleave', () => highlight(card, false));
    card.addEventListener('focusin', () => highlight(card, true));
    card.addEventListener('focusout', () => highlight(card, false));
  });

  document.addEventListener('parkwise:occupancy', ({ detail }) => markers.forEach(({ marker, lot }) => {
    const live = detail[lot.id];
    if (!live) return;
    Object.assign(lot, live, { tone: live.state === 'Open' ? live.vacancyTone : live.stateTone });
    marker.setIcon(pinIcon(lot));
    if (marker.isPopupOpen()) marker.getPopup().update();
  }));

  // Customer position: one marker that moves, and a circle for its accuracy
  let me = null;
  let circle = null;
  document.addEventListener('parkwise:location', ({ detail }) => {
    const point = L.latLng(detail.lat, detail.lng);
    if (!me) {
      circle = L.circle(point, { radius: detail.accuracy, color: '#1d5fd1', weight: 1, fillOpacity: 0.12, interactive: false }).addTo(map);
      me = L.marker(point, { icon: L.divIcon({ className: 'map-me', iconSize: [18, 18] }), title: 'Your location', zIndexOffset: 1000 }).addTo(map).bindPopup('You are here');
    }
    me.setLatLng(point);
    circle.setLatLng(point).setRadius(detail.accuracy);
    // Show the customer together with the three nearest businesses.
    const nearest = points().sort((a, b) => point.distanceTo(a) - point.distanceTo(b)).slice(0, 3);
    map.fitBounds(L.latLngBounds([point, ...nearest]), { padding: [48, 48], maxZoom: 16 });
  });
  new ResizeObserver(() => map.invalidateSize()).observe(panel);
  askLocation();
})();

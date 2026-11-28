/* Google Maps integration. Each [data-map] element holds its settings and business locations as JSON. */
(() => {
  'use strict';
  const panels = [...document.querySelectorAll('[data-map]')];
  if (!panels.length) return;
  const el = (tag, props = {}, ...children) => {
    const n = Object.assign(document.createElement(tag), props);
    n.append(...children);
    return n;
  };
  const directions = (lot) => `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(lot.lat !== null ? `${lot.lat},${lot.lng}` : `${lot.name}, ${lot.address}`)}`;

  /** Replaces the map with a plain list, so every location stays reachable without the API. */
  function showFallback(panel, config, message) {
    const box = panel.querySelector('.map-fallback');
    panel.querySelector('.map-canvas').hidden = true;
    panel.classList.add('is-fallback');
    box.replaceChildren(el('p', { className: 'muted', textContent: message }));
    if (config.lots.length && config.list && !config.picker) {
      const list = el('ul');
      config.lots.forEach((lot) => list.append(el('li', {},
        el('div', {}, el('a', { href: lot.url, textContent: lot.name }), el('small', { textContent: `${lot.address} · ${lot.available} of ${lot.total} available` })),
        el('a', { href: directions(lot), target: '_blank', rel: 'noopener', textContent: 'Directions' }))));
      box.append(list);
    }
    box.hidden = false;
  }

  let loading = null;
  function loadGoogle(key) {
    loading ??= new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(new Error('timeout')), 15000);
      window.parkwiseMapsReady = () => { clearTimeout(timer); resolve(); };
      const s = el('script', { async: true, src: `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&v=weekly&loading=async&libraries=marker&callback=parkwiseMapsReady` });
      s.onerror = () => { clearTimeout(timer); reject(new Error('network')); };
      document.head.append(s);
    });
    return loading;
  }

  async function start(panel, config) {
    await loadGoogle(config.key);
    const { Map: GMap, InfoWindow } = await google.maps.importLibrary('maps');
    const { AdvancedMarkerElement } = await google.maps.importLibrary('marker');
    const map = new GMap(panel.querySelector('.map-canvas'), {
      center: config.center, zoom: 13, mapId: config.mapId || 'DEMO_MAP_ID', streetViewControl: false, mapTypeControl: false, gestureHandling: 'cooperative',
    });
    if (config.picker) { startPicker(map, config, AdvancedMarkerElement); return; }

    const info = new InfoWindow();
    const bounds = new google.maps.LatLngBounds();
    const markers = new Map();
    const select = (lot) => {
      document.querySelectorAll('[data-lot-card]').forEach((c) => c.classList.toggle('is-selected', c.dataset.lotCard === String(lot.id)));
      const body = el('div', { className: 'map-info' }, el('b', { textContent: lot.name }), el('p', { textContent: lot.address }),
        el('p', { textContent: `${lot.state} · ${lot.vacancy}` }),
        el('p', { textContent: `${lot.available} available · ${lot.occupied} occupied · ${lot.total} total` }), el('p', { textContent: lot.rate }),
        el('p', {}, el('a', { href: lot.url, textContent: 'View details' }), ' · ', el('a', { href: directions(lot), target: '_blank', rel: 'noopener', textContent: 'Directions' })));
      info.setContent(body);
      info.open({ map, anchor: markers.get(lot.id).marker });
    };
    config.lots.filter((l) => l.lat !== null).forEach((lot) => {
      const pin = el('div', { className: `map-pin tone-${lot.tone}`, textContent: lot.available });
      const marker = new AdvancedMarkerElement({ map, position: { lat: lot.lat, lng: lot.lng }, content: pin, title: lot.name, gmpClickable: true });
      marker.addListener('click', () => select(lot));
      markers.set(lot.id, { marker, pin, lot });
      bounds.extend({ lat: lot.lat, lng: lot.lng });
    });
    if (markers.size > 1) map.fitBounds(bounds, 48);
    else if (markers.size === 1) { map.setCenter(bounds.getCenter()); map.setZoom(16); }

    // Selecting a card's "Show on map" button focuses its marker.
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-show-on-map]');
      const hit = b && markers.get(Number(b.dataset.showOnMap));
      if (!hit) return;
      map.panTo(hit.marker.position);
      map.setZoom(16);
      select(hit.lot);
      panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    });
    // Super Admin and owner status filters
    document.addEventListener('parkwise:map-filter', (e) => markers.forEach((m) => { m.marker.map = e.detail(m.lot) ? map : null; }));
    document.addEventListener('parkwise:occupancy', (e) => markers.forEach((m) => {
      const live = e.detail[m.lot.id];
      if (!live) return;
      Object.assign(m.lot, live, { tone: live.state === 'Open' ? live.vacancyTone : live.stateTone });
      m.pin.textContent = m.lot.available;
      m.pin.className = `map-pin tone-${m.lot.tone}`;
    }));
    document.addEventListener('parkwise:location', ({ detail: me }) => {
      new AdvancedMarkerElement({ map, position: me, content: el('div', { className: 'map-me' }), title: 'Your location' });
      bounds.extend(me);
      map.fitBounds(bounds, 48);
    });
  }

  /** Click or drag to set the coordinates of a business form. */
  function startPicker(map, config, AdvancedMarkerElement) {
    const lat = document.querySelector('[name="latitude"]'), lng = document.querySelector('[name="longitude"]');
    const marker = new AdvancedMarkerElement({ map: null, gmpDraggable: true, title: 'Business location' });
    const write = (p) => { lat.value = p.lat.toFixed(7); lng.value = p.lng.toFixed(7); };
    const place = (p, center) => { marker.position = p; marker.map = map; if (center) { map.setCenter(p); map.setZoom(17); } };
    const fromFields = () => {
      const p = { lat: parseFloat(lat.value), lng: parseFloat(lng.value) };
      if (Math.abs(p.lat) <= 90 && Math.abs(p.lng) <= 180) place(p, true);
    };
    map.addListener('click', (e) => { const p = e.latLng.toJSON(); place(p); write(p); });
    marker.addListener('dragend', () => {
      const p = marker.position;
      write(typeof p.lat === 'function' ? p.toJSON() : { lat: p.lat, lng: p.lng });
    });
    lat.addEventListener('change', fromFields);
    lng.addEventListener('change', fromFields);
    document.addEventListener('parkwise:location', ({ detail }) => { place(detail, true); write(detail); });
    fromFields();
  }

  const configs = panels.map((p) => JSON.parse(p.querySelector('script[type="application/json"]').textContent));
  // Google calls this when the key is invalid, restricted, or billing is off.
  window.gm_authFailure = () => panels.forEach((p, i) => showFallback(p, configs[i], 'Google Maps rejected this site\'s API key. Use the location list instead.'));

  // Location picking also works without the map.
  document.addEventListener('parkwise:location', ({ detail }) => {
    const i = configs.findIndex((c) => c.picker);
    if (i < 0) return;
    document.querySelector('[name="latitude"]').value = detail.lat.toFixed(7);
    document.querySelector('[name="longitude"]').value = detail.lng.toFixed(7);
  });

  // Checkbox/select filters on the platform map also filter the list beside it.
  const filter = document.querySelector('[data-map-filter]');
  if (filter) {
    const apply = () => {
      const f = Object.fromEntries(new FormData(filter));
      const q = (f.q || '').toLowerCase();
      const test = (l) => (!f.approval || l.approval === f.approval) && (!f.state || l.state === f.state) && (!f.vacancy || l.vacancy === f.vacancy)
        && (!q || `${l.name} ${l.address}`.toLowerCase().includes(q));
      const visible = new Set(configs[0].lots.filter(test).map((l) => String(l.id)));
      document.querySelectorAll('[data-map-row]').forEach((r) => { r.hidden = !visible.has(r.dataset.mapRow); });
      document.dispatchEvent(new CustomEvent('parkwise:map-filter', { detail: test }));
    };
    filter.addEventListener('input', apply);
    filter.addEventListener('submit', (e) => e.preventDefault());
  }

  panels.forEach((panel, i) => {
    const config = configs[i];
    if (!config.key) {
      showFallback(panel, config, panel.dataset.setup && !config.picker ? 'The map is not configured yet. Add a Google Maps API key (docs/GOOGLE_MAPS.md).'
        : config.picker ? 'The map is not configured yet. Type the coordinates, or use your current location.' : config.list ? 'The map is not available right now. Locations are listed below.' : 'The map is not available right now. Use the list on this page.');
      return;
    }
    start(panel, config).catch(() => showFallback(panel, config, 'Google Maps could not be loaded. Check the internet connection and reload.'));
  });
})();

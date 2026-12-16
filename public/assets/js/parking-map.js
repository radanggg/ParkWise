/*
 * ParkWise map (Leaflet + MapTiler), used on every page with a map.
 * The JSON inside [data-parking-map] holds the markers. With "picker", the map instead sets the
 * business form's latitude and longitude fields: click the map, drag the pin, or use the current location.
 * A page can hold several maps, e.g. the owner dashboard's map and the location picker of the Add Parking Business form.
 */
(() => {
  'use strict';
  const initMap = (panel) => {
    const config = JSON.parse(panel.querySelector('script[type="application/json"]').textContent);
    const picker = Boolean(config.picker);
    const instead = picker ? 'Reload the page to set the pin.' : 'Use the list on this page.';
    const fail = (message) => {
      panel.querySelector('.map-canvas').hidden = true;
      panel.classList.add('is-fallback');
      const box = panel.querySelector('.map-fallback');
      box.textContent = message;
      box.hidden = false;
      document.querySelectorAll('[data-show-on-map]').forEach((b) => { b.hidden = true; });
      if (picker) document.dispatchEvent(new CustomEvent('parkwise:mapfail'));
    };
    const el = (tag, props = {}, ...children) => {
      const n = Object.assign(document.createElement(tag), props);
      n.append(...children);
      return n;
    };
    // Distances still work without the map, so location is requested either way (not on the business form, nor where
    // the page says not to, such as the owner dashboard).
    const askLocation = () => { if (!picker && config.ask !== false) document.querySelector('[data-locate]:not([data-locate-picker])')?.click(); };

    if (!config.key) { fail(`The map is not configured yet. ${instead}`); askLocation(); return; }
    const plugin = window.L && (L.maptiler || window.leafletmaptilersdk);
    if (!plugin || !window.maptilersdk) { fail(`The map could not be loaded. Check the internet connection and reload, or ${instead.toLowerCase()}`); askLocation(); return; }

    // With a panel floating over the left of the map (signed-in Find Parking), zoom buttons go right and pins are fitted beside it.
    const map = L.map(panel.querySelector('.map-canvas'), { center: [config.center.lat, config.center.lng], zoom: 13, zoomControl: !config.overlay });
    if (config.overlay) L.control.zoom({ position: 'bottomright' }).addTo(map);
    const fitOptions = () => {
      const cover = (config.overlay || config.select) && window.innerWidth > 900 ? document.querySelector('.explorer-panel') : null;
      const left = cover ? Math.max(0, cover.getBoundingClientRect().right - panel.getBoundingClientRect().left) : 0;
      return { paddingTopLeft: [48 + left, 48], paddingBottomRight: [48, 48], maxZoom: 16 };
    };
    // A map created while hidden (a closed panel, the mobile map toggle) measures 0 px and stays grey and zoomed out.
    // Whenever its box changes size, it measures again and repeats the last fit, until the person moves the map.
    let lastFit = null;
    let touched = false;
    const fit = (points, zoom = 16) => {
      lastFit = [points, zoom];
      if (points.length > 1) map.fitBounds(L.latLngBounds(points), fitOptions()); else if (points.length) map.setView(points[0], zoom);
    };
    map.getContainer().addEventListener('pointerdown', () => { touched = true; });
    map.getContainer().addEventListener('wheel', () => { touched = true; }, { passive: true });
    if (window.ResizeObserver) {
      new ResizeObserver(() => {
        if (!map.getContainer().offsetWidth) return;
        map.invalidateSize({ pan: false });
        if (lastFit && !touched) fit(...lastFit);
      }).observe(map.getContainer());
    }

    // Base map: satellite imagery with street labels (hybrid) or plain streets. The choice is remembered on this device.
    // MapTiler answers 403 when the key does not allow this address (for example 127.0.0.1 or a LAN IP while the key
    // allows only localhost). The SDK then leaves a blank grey map without raising an error, so ask once and say so.
    if ((() => { try { return sessionStorage.getItem('pw_map_key'); } catch { return null; } })() !== location.host) {
      fetch(`https://api.maptiler.com/maps/streets-v2/style.json?key=${encodeURIComponent(config.key)}`)
        .then((r) => {
          if (r.ok) { try { sessionStorage.setItem('pw_map_key', location.host); } catch { /* storage blocked: check again next page */ } return; }
          if (r.status === 401 || r.status === 403) {
            console.warn(`MapTiler refused the map key for ${location.origin} (HTTP ${r.status}). Add this address to the key's allowed origins, or open the site at an address it allows.`);
            fail(`The map is not available at this address. ${instead}`);
          }
        })
        .catch(() => { /* offline: the SDK reports its own failure */ });
    }
    const STYLES = { satellite: ['Satellite', plugin.MapStyle.HYBRID], streets: ['Streets', plugin.MapStyle.STREETS] };
    const saved = (() => { try { return localStorage.getItem('pw_map_style'); } catch { return null; } })();
    let styleName = STYLES[saved] ? saved : 'satellite';
    let layer = null;
    let ready = false;
    let toggle = null;
    const setBase = (name) => {
      styleName = name;
      try { localStorage.setItem('pw_map_style', name); } catch { /* storage blocked: keep the choice for this page only */ }
      try {
        const next = plugin.maptilerLayer({ apiKey: config.key, style: STYLES[name][1], language: plugin.Language.ENGLISH });
        next.on('ready', () => { ready = true; });
        // Single tile errors after loading are harmless; a failed start means a bad key or no WebGL.
        next.on('error', () => { if (!ready) fail(`The map could not be loaded. ${instead}`); });
        if (layer) map.removeLayer(layer);
        next.addTo(map);
        layer = next;
      } catch {
        fail(`The map could not be loaded. ${instead}`);
      }
      toggle?.update();
    };
    const StyleToggle = L.Control.extend({
      options: { position: 'topright' },
      onAdd() {
        const box = L.DomUtil.create('div', 'map-style-toggle');
        box.setAttribute('role', 'group');
        box.setAttribute('aria-label', 'Map style');
        this.buttons = Object.entries(STYLES).map(([name, [label]]) => {
          const b = L.DomUtil.create('button', '', box);
          b.type = 'button';
          b.textContent = label;
          b.dataset.style = name;
          L.DomEvent.on(b, 'click', (e) => { L.DomEvent.stop(e); if (name !== styleName) setBase(name); });
          return b;
        });
        // Clicks on the toggle must not reach the map (the location picker places its pin on map clicks).
        L.DomEvent.disableClickPropagation(box);
        L.DomEvent.disableScrollPropagation(box);
        this.update();
        return box;
      },
      update() {
        this.buttons?.forEach((b) => { const on = b.dataset.style === styleName; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', String(on)); });
      },
    });
    setBase(styleName);
    toggle = new StyleToggle().addTo(map);
    setTimeout(() => { if (!ready) fail(`The map is taking too long to load. ${instead}`); }, 20000);
    new ResizeObserver(() => map.invalidateSize()).observe(panel);

    // Business form, like choosing a drop-off point in a ride app: the pin stays in the middle and the map moves under
    // it. Every stop reports the centre ("parkwise:pin", user: true when the owner moved the map); the location form
    // moves the map with "parkwise:goto".
    if (picker) {
      const a = Number.parseFloat(document.querySelector('[name=latitude]')?.value);
      const b = Number.parseFloat(document.querySelector('[name=longitude]')?.value);
      if (Number.isFinite(a) && Number.isFinite(b)) map.setView([a, b], 17);
      let byUser = false;
      map.on('dragstart', () => { byUser = true; });
      map.on('movestart', () => panel.classList.add('is-moving'));
      map.on('moveend', () => {
        panel.classList.remove('is-moving');
        const c = map.getCenter();
        document.dispatchEvent(new CustomEvent('parkwise:pin', { detail: { lat: c.lat, lng: c.lng, user: byUser } }));
        byUser = false;
      });
      document.addEventListener('parkwise:goto', ({ detail }) => { byUser = Boolean(detail.user); map.setView([detail.lat, detail.lng], detail.zoom || 17); });
      document.addEventListener('parkwise:location', ({ detail }) => { byUser = true; map.setView([detail.lat, detail.lng], 18); });
      return;
    }

    // Red location pins (Find Parking): pointing shows a summary, a click selects the business ("parkwise:select").
    const red = Boolean(config.select || config.red);
    const redPin = '<svg viewBox="0 0 32 42" width="32" height="42" aria-hidden="true"><path d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 41 16 41s15-14 15-25.2C31 7.6 24.3 1 16 1Z" fill="#e5383b" stroke="#fff" stroke-width="2"/><circle cx="16" cy="15.5" r="5.5" fill="#fff"/></svg>';
    const pinIcon = (lot) => (red
      ? L.divIcon({ className: 'map-pin-red', html: redPin, iconSize: [32, 42], iconAnchor: [16, 41], tooltipAnchor: [0, -38] })
      : L.divIcon({ className: '', html: el('div', { className: `map-pin tone-${lot.tone}`, textContent: lot.available }).outerHTML, iconSize: [40, 28] }));
    const summary = (lot) => el('div', { className: 'map-tip' }, el('b', { textContent: lot.name }),
      el('span', { textContent: lot.rate }),
      el('span', { textContent: lot.rating !== null && lot.rating !== undefined ? `★ ${Number(lot.rating).toFixed(1)} · ${lot.reviews} review${lot.reviews === 1 ? '' : 's'}` : 'No reviews yet' }),
      el('span', { className: `map-tip-free tone-${lot.tone}`, textContent: `${lot.available} free now` }));
    const select = (lot) => {
      markers.forEach(({ marker, lot: l }) => marker.getElement()?.classList.toggle('is-selected', l.id === lot.id));
      document.dispatchEvent(new CustomEvent('parkwise:select', { detail: lot.id }));
    };
    const popup = (lot) => el('div', { className: 'map-info' },
      el('b', { textContent: lot.name }), el('p', { textContent: lot.address }), el('p', { textContent: `${lot.state} · ${lot.vacancy}` }),
      el('p', { textContent: lot.vehicle ? `${lot.available} of ${lot.total} ${lot.vehicle.toLowerCase()} spaces free`
        : `${lot.available} available · ${lot.occupied} occupied · ${lot.total} total` }), el('p', { textContent: lot.rate }),
      el('p', {}, el('a', { href: lot.url, textContent: 'View details' }), ' · ',
        el('a', { href: `https://www.google.com/maps/dir/?api=1&destination=${lot.lat},${lot.lng}`, target: '_blank', rel: 'noopener', textContent: 'Directions' })));

    const markers = new Map();
    config.lots.filter((l) => l.lat !== null).forEach((lot) => {
      const marker = L.marker([lot.lat, lot.lng], { icon: pinIcon(lot), title: red ? '' : lot.name, alt: lot.name }).addTo(map);
      if (red) marker.bindTooltip(() => summary(lot), { direction: 'top', className: 'map-tip-box', opacity: 1 });
      if (config.select) marker.on('click', () => select(lot)); else if (!config.plain) marker.bindPopup(() => popup(lot));
      marker.on('popupopen', () => document.querySelectorAll('[data-lot-card]').forEach((c) => {
        const on = c.dataset.lotCard === String(lot.id);
        c.classList.toggle('is-selected', on);
      }));
      if (!config.select) marker.on('click', () => document.querySelector(`[data-lot-card="${lot.id}"]`)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
      marker.on('popupclose', () => document.querySelector(`[data-lot-card="${lot.id}"]`)?.classList.remove('is-selected'));
      markers.set(lot.id, { marker, lot });
    });
    const points = () => [...markers.values()].map((m) => m.marker.getLatLng());
    fit(points());

    document.addEventListener('click', (e) => {
      const button = e.target.closest('[data-show-on-map]');
      // A card's own buttons and links (Details, Reserve, the heart) do their own thing, not "show on map".
      const control = e.target.closest('a, button, input, label, select');
      if (control && control !== button && button?.contains(control)) return;
      const hit = button && markers.get(Number(button.dataset.showOnMap));
      // A map from a closed business profile is no longer on the page.
      if (!hit || !panel.isConnected) return;
      // On small screens the map has just been shown, so let it measure itself first.
      setTimeout(() => {
        map.invalidateSize();
        map.setView(hit.marker.getLatLng(), 16, { animate: false });
        // Centre the pin in the part of the map that the floating panel does not cover.
        const left = fitOptions().paddingTopLeft[0] - 48;
        if (left) map.panBy([-left / 2, 0], { animate: false });
        if (config.select) select(hit.lot); else hit.marker.openPopup();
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
      // With a vehicle filter, pins show that type's spaces
      const src = lot.vehicle ? { ...live, ...(live.types?.[lot.vehicle] || {}) } : live;
      Object.assign(lot, src, { tone: live.state === 'Open' ? src.vacancyTone : live.stateTone });
      if (!red) marker.setIcon(pinIcon(lot));
      if (marker.isPopupOpen()) marker.getPopup().update();
    }));

    // Driver position: one marker that moves, and a circle for its accuracy
    let me = null;
    let circle = null;
    document.addEventListener('parkwise:location', ({ detail }) => {
      if (!panel.isConnected) return;
      const point = L.latLng(detail.lat, detail.lng);
      if (!me) {
        circle = L.circle(point, { radius: detail.accuracy, color: '#1d5fd1', weight: 1, fillOpacity: 0.12, interactive: false }).addTo(map);
        me = L.marker(point, { icon: L.divIcon({ className: 'map-me', iconSize: [18, 18] }), title: 'Your location', zIndexOffset: 1000 }).addTo(map).bindPopup('You are here');
      }
      me.setLatLng(point);
      circle.setLatLng(point).setRadius(detail.accuracy);
      // Show the driver together with the three nearest businesses, so the results are never off-screen.
      const nearest = points().sort((a, b) => point.distanceTo(a) - point.distanceTo(b)).slice(0, 3);
      touched = false;
      fit([point, ...nearest]);
    });
    askLocation();
  };

  // ---- Business location form: barangay, then street, then the pin ----
  // The street comes from a list (MapTiler search near the chosen barangay) or from the address at the pin; it is
  // never typed freely. The full address shows above the map. Coordinates go to hidden fields only.
  const initLocation = (box) => {
    const form = box.closest('form');
    const area = box.querySelector('[data-loc-area]');
    const street = box.querySelector('[data-loc-street]');
    const list = box.querySelector('[data-loc-list]');
    const hint = box.querySelector('[data-loc-hint]');
    const full = box.querySelector('[data-loc-full]');
    const address = form.querySelector('[data-loc-address]');
    const lat = form.querySelector('[name=latitude]');
    const lng = form.querySelector('[name=longitude]');
    const cfg = JSON.parse(box.querySelector('[data-parking-map] script[type="application/json"]').textContent);
    const CITY = 'Zamboanga City';
    const BBOX = '121.70,6.80,122.40,7.60';
    const api = (path, params) => `https://api.maptiler.com/geocoding/${path}.json?${new URLSearchParams({ key: cfg.key, language: 'en', ...params })}`;
    const defaultHint = hint.textContent;
    let mapOk = Boolean(cfg.key);
    let armed = lat.value !== '' && lng.value !== '';
    let looking = false;
    let items = [];
    let active = -1;

    const isStreet = (f) => (f.place_type || []).some((t) => ['road', 'street', 'address'].includes(t));
    const streetOf = (f) => ((f.place_type || []).includes('address') ? (f.place_name || f.text) : f.text || '').split(',')[0].trim();
    const areaName = () => (area.value ? area.options[area.selectedIndex].text : '');
    const render = () => {
      if (!area.value) full.textContent = 'Choose the barangay to start.';
      else if (looking) full.textContent = 'Finding the address at the pin…';
      else full.textContent = [address.value || 'Choose the street', areaName(), CITY].join(', ');
      box.classList.toggle('is-set', Boolean(area.value && address.value && lat.value));
      let problem = '';
      if (!mapOk) problem = 'The map could not load. Reload the page to set the pin.';
      else if (!address.value) problem = 'Choose the street from the list, or move the pin onto the street.';
      else if (lat.value === '' || lng.value === '') problem = 'Move the map so the pin sits on the entrance.';
      street.setCustomValidity(problem);
    };
    const setStreet = (name) => { address.value = name; street.value = name; };
    const goto = (la, ln, zoom, user = false) => document.dispatchEvent(new CustomEvent('parkwise:goto', { detail: { lat: la, lng: ln, zoom, user } }));

    // The address at the pin, a moment after the map stops.
    let revTimer = 0;
    let revSeq = 0;
    const reverse = (la, ln) => {
      clearTimeout(revTimer);
      looking = true;
      render();
      revTimer = setTimeout(async () => {
        const seq = ++revSeq;
        try {
          const res = await fetch(api(`${ln},${la}`, {}));
          const data = await res.json();
          if (seq !== revSeq) return;
          const hit = (data.features || []).find(isStreet);
          if (hit) { setStreet(streetOf(hit)); hint.textContent = defaultHint; }
          else hint.textContent = 'No street name was found at the pin. Pick the street from the list.';
        } catch {
          if (seq === revSeq) hint.textContent = 'The address could not be looked up. Pick the street from the list.';
        }
        if (seq === revSeq) { looking = false; render(); }
      }, 450);
    };
    document.addEventListener('parkwise:pin', ({ detail }) => {
      if (detail.user) armed = true;
      if (!armed) return;
      lat.value = detail.lat.toFixed(7);
      lng.value = detail.lng.toFixed(7);
      if (detail.user) reverse(detail.lat, detail.lng); else render();
    });
    document.addEventListener('parkwise:mapfail', () => { mapOk = false; render(); });

    // 1. Barangay: the map flies there; a street from another barangay no longer fits.
    const flyToArea = () => {
      const o = area.selectedOptions[0];
      if (o?.dataset.lat) goto(Number(o.dataset.lat), Number(o.dataset.lng), 16);
    };
    area.addEventListener('change', () => {
      armed = Boolean(area.value);
      setStreet('');
      lat.value = '';
      lng.value = '';
      flyToArea();
      render();
    });

    // 2. Street: suggestions near the barangay.
    const close = () => { list.hidden = true; list.replaceChildren(); street.setAttribute('aria-expanded', 'false'); active = -1; };
    const highlight = (i) => {
      active = i;
      [...list.children].forEach((li, n) => li.setAttribute('aria-selected', String(n === i)));
      list.children[i]?.scrollIntoView({ block: 'nearest' });
    };
    const pick = (f) => {
      close();
      armed = true;
      if (isStreet(f)) { setStreet(streetOf(f)); goto(f.center[1], f.center[0], 18); }
      else goto(f.center[1], f.center[0], 18, true); // a landmark: the street comes from the pin
      render();
    };
    const show = (message = '') => {
      list.replaceChildren();
      if (message || !items.length) {
        list.append(Object.assign(document.createElement('li'), { className: 'loc-empty', textContent: message || 'No street found. Move the pin onto the street instead.' }));
      }
      items.forEach((f, i) => {
        const li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.id = `street-opt-${i}`;
        li.append(Object.assign(document.createElement('b'), { textContent: isStreet(f) ? streetOf(f) : f.text }),
          Object.assign(document.createElement('small'), { textContent: (f.place_name || '').split(',').slice(1).join(',').trim() }));
        li.addEventListener('mousedown', (e) => { e.preventDefault(); pick(f); });
        list.append(li);
      });
      list.hidden = false;
      street.setAttribute('aria-expanded', 'true');
    };
    let searchTimer = 0;
    let searchSeq = 0;
    street.addEventListener('input', () => {
      address.value = '';
      render();
      clearTimeout(searchTimer);
      const q = street.value.trim();
      if (q.length < 2 || !mapOk) { close(); return; }
      searchTimer = setTimeout(async () => {
        const seq = ++searchSeq;
        const o = area.selectedOptions[0];
        const near = o?.dataset.lat ? `${o.dataset.lng},${o.dataset.lat}` : `${cfg.center.lng},${cfg.center.lat}`;
        try {
          const res = await fetch(api(encodeURIComponent(q), { limit: 6, bbox: BBOX, proximity: near, country: 'ph' }));
          const data = await res.json();
          if (seq !== searchSeq) return;
          items = (data.features || []).filter((f) => Array.isArray(f.center));
          show();
        } catch {
          if (seq === searchSeq) { items = []; show('Streets could not be searched. Move the pin onto the street instead.'); }
        }
      }, 300);
    });
    street.addEventListener('keydown', (e) => {
      if (list.hidden || !items.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); highlight(Math.min(items.length - 1, active + 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(Math.max(0, active - 1)); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(items[active]); }
      else if (e.key === 'Escape') close();
    });
    street.addEventListener('blur', () => setTimeout(close, 150));

    // Editing a business without a pin yet: show its barangay, and wait for the owner to place the pin.
    if (!armed && area.value) setTimeout(flyToArea, 0);
    render();
  };
  document.querySelectorAll('[data-loc]').forEach(initLocation);

  document.querySelectorAll('[data-parking-map]').forEach(initMap);
  // Content added later (e.g. a business profile in a pop-up) starts its own maps.
  document.addEventListener('parkwise:content', ({ detail: root }) => root.querySelectorAll('[data-parking-map]').forEach(initMap));
})();

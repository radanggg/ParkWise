/* ParkWise interface behaviour. Every feature is attached through data attributes. */
(() => {
  'use strict';
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];

  // Sidebar: on wide screens an icon rail that expands while pointed at; the top bar button keeps it open (pinned).
  // On small screens the same button opens it as a drawer.
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-toggle-nav]')) {
      const drawer = window.matchMedia('(max-width: 900px)').matches;
      const body = document.body;
      if (drawer || e.target.closest('.scrim')) body.classList.toggle('nav-open');
      else {
        body.classList.toggle('nav-pinned');
        document.cookie = `pw_sidebar=${body.classList.contains('nav-pinned') ? 'pinned' : 'rail'}; path=/; max-age=31536000; SameSite=Lax`;
        // The map and charts measure their width again after the content area resizes.
        setTimeout(() => window.dispatchEvent(new Event('resize')), 320);
      }
      $$('.nav-toggle').forEach((b) => b.setAttribute('aria-pressed', String(drawer ? body.classList.contains('nav-open') : body.classList.contains('nav-pinned'))));
    }
    e.target.closest('.alert-close')?.closest('.alert').remove();
    const opener = e.target.closest('[data-open]');
    if (opener) {
      const dialog = document.getElementById(opener.dataset.open);
      // Copies data-set-* values of the opener into the dialog's fields, e.g. data-set-session_id.
      for (const a of opener.attributes) {
        if (a.name.startsWith('data-set-')) {
          const name = a.name.slice(9);
          const input = $(`[name="${name}"]`, dialog);
          if (input) input.value = a.value;
          $$(`[data-text="${name}"]`, dialog).forEach((n) => { n.textContent = a.value; });
        }
      }
      dialog?.showModal();
    }
    if (e.target.closest('[data-close]')) e.target.closest('dialog')?.close();
    if (e.target.closest('[data-print]')) window.print();
    $$('details.menu[open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.body.classList.remove('nav-open');
      $$('details.menu[open]').forEach((d) => { d.open = false; });
    }
  });
  $$('dialog[data-autoopen]').forEach((d) => d.showModal());

  // Pop-up notices after every action: from the server (flash messages) and from actions done in place.
  const toastBox = $('[data-toasts]') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'toasts' }));
  const hideToast = (t) => { t.classList.add('is-leaving'); setTimeout(() => t.remove(), 300); };
  const armToast = (t) => {
    requestAnimationFrame(() => t.classList.add('is-in'));
    const ms = Number(t.dataset.toast ?? 5000);
    if (ms > 0) setTimeout(() => hideToast(t), ms);
  };
  const toast = (message, tone = 'green') => {
    const t = document.createElement('div');
    t.className = `toast toast-${tone}`;
    t.setAttribute('role', tone === 'red' ? 'alert' : 'status');
    t.dataset.toast = tone === 'red' ? 9000 : 4000;
    t.innerHTML = '<span class="toast-text"></span><button type="button" class="toast-close" aria-label="Dismiss">×</button>';
    t.firstChild.textContent = message;
    toastBox.append(t);
    armToast(t);
  };
  $$('.toast', toastBox).forEach(armToast);
  // Notices stay above pop-up forms: the stack lives in the top layer and is raised again whenever a dialog opens.
  const raiseToasts = () => {
    if (!toastBox.showPopover) return;
    if (toastBox.matches(':popover-open')) toastBox.hidePopover();
    toastBox.showPopover();
  };
  if (toastBox.showPopover) {
    toastBox.setAttribute('popover', 'manual');
    raiseToasts();
    const showModal = HTMLDialogElement.prototype.showModal;
    HTMLDialogElement.prototype.showModal = function () { showModal.call(this); raiseToasts(); };
  }
  document.addEventListener('click', (e) => { const t = e.target.closest('.toast-close'); if (t) hideToast(t.closest('.toast')); });

  // Password fields: an eye button shows the typed characters while needed.
  $$('input[type=password]').forEach((input) => {
    const wrap = document.createElement('span');
    wrap.className = 'pw-field';
    input.parentNode.insertBefore(wrap, input);
    wrap.append(input);
    const eye = document.createElement('button');
    eye.type = 'button';
    eye.className = 'pw-eye';
    eye.setAttribute('aria-label', 'Show password');
    eye.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="pw-slash" d="M3 3l18 18"/></svg>';
    eye.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      eye.classList.toggle('is-shown', show);
      eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      input.focus();
    });
    wrap.append(eye);
  });

  // Forms: ask in the confirmation modal first (data-confirm, see confirm_attrs() in components.php), never submit twice
  const confirmDialog = $('#confirmDialog');
  const fieldText = (form, names) => names.split(' ').map((name) => {
    const el = form.elements[name];
    if (!el) return '';
    if (el instanceof RadioNodeList) return el.value;
    if (el.tagName === 'SELECT') return el.value === '' ? '' : el.options[el.selectedIndex].text;
    if (el.type === 'datetime-local' && el.value) {
      return new Date(el.value).toLocaleString('en-PH', { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }
    return el.value.trim();
  }).filter(Boolean).join(' ');
  const askFirst = (form, submitter) => {
    const d = form.dataset;
    const tone = d.confirmTone === 'primary' ? 'primary' : 'danger';
    const iconName = d.confirmIcon || (tone === 'primary' ? 'check' : 'alert');
    confirmDialog.className = `modal modal-sm confirm-modal tone-${tone}`;
    $('#confirmTitle').textContent = d.confirmTitle || 'Are you sure?';
    $('#confirmText').textContent = d.confirm;
    $('#confirmText').hidden = !d.confirm;
    $$('[data-confirm-icon]', confirmDialog).forEach((i) => { i.hidden = i.dataset.confirmIcon !== iconName; });
    // A summary of what will be sent: label => "=literal" or field names
    const list = $('[data-confirm-list]', confirmDialog);
    list.replaceChildren();
    Object.entries(d.confirmSummary ? JSON.parse(d.confirmSummary) : {}).forEach(([label, spec]) => {
      let value = spec.startsWith('=') ? spec.slice(1) : fieldText(form, spec);
      if (!value) return;
      if (value.length > 160) value = `${value.slice(0, 157)}…`;
      const row = document.createElement('div');
      row.append(Object.assign(document.createElement('dt'), { textContent: label }), Object.assign(document.createElement('dd'), { textContent: value }));
      list.append(row);
    });
    list.hidden = !list.children.length;
    const ok = $('[data-ok]', confirmDialog);
    ok.className = `btn ${tone === 'primary' ? 'btn-primary' : 'btn-danger'}`;
    ok.textContent = d.confirmOk || 'Confirm';
    ok.onclick = () => {
      confirmDialog.close();
      form.dataset.confirmed = '1';
      form.requestSubmit(submitter);
    };
    confirmDialog.showModal();
    ok.focus();
  };
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.method !== 'post') return;
    if ('confirm' in form.dataset && !form.dataset.confirmed) {
      e.preventDefault();
      askFirst(form, e.submitter);
      return;
    }
    if (form.dataset.sent) { e.preventDefault(); return; }
    form.dataset.sent = '1';
    setTimeout(() => $$('button', form).forEach((b) => { b.disabled = true; }), 0);
  });
  // Pop-up forms in steps (Add Parking Business): one section at a time, each checked before the next. The form is
  // novalidate so the browser never tries to point at a field in a hidden step; these checks do it step by step.
  $$('form[data-wizard]').forEach((form) => {
    const sections = $$('[data-step]', form);
    const count = Math.max(...sections.map((s) => Number(s.dataset.step)));
    let now = 1;
    const fieldsOf = (n) => sections.filter((s) => Number(s.dataset.step) === n).flatMap((s) => $$('input, select, textarea', s));
    const show = (n) => {
      now = Math.min(Math.max(n, 1), count);
      sections.forEach((s) => { s.hidden = Number(s.dataset.step) !== now; });
      $$('[data-step-tab]', form).forEach((t) => {
        const k = Number(t.dataset.stepTab);
        t.classList.toggle('is-on', k === now);
        t.classList.toggle('is-done', k < now);
        if (k === now) t.setAttribute('aria-current', 'step'); else t.removeAttribute('aria-current');
      });
      $('[data-wizard-now]', form).textContent = now;
      $('[data-wizard-back]', form).disabled = now === 1;
      $('[data-wizard-next]', form).hidden = now === count;
      $('[data-wizard-submit]', form).hidden = now !== count;
      const body = $('.wizard-body', form);
      if (body) body.scrollTop = 0;
    };
    const valid = (n) => {
      const bad = fieldsOf(n).find((el) => !el.disabled && !el.closest('fieldset[disabled]') && !el.checkValidity());
      if (!bad) return true;
      show(n);
      bad.reportValidity();
      return false;
    };
    $('[data-wizard-next]', form).addEventListener('click', () => { if (valid(now)) show(now + 1); });
    $('[data-wizard-back]', form).addEventListener('click', () => show(now - 1));
    form.addEventListener('submit', (e) => {
      for (let i = 1; i <= count; i++) {
        if (!valid(i)) { e.preventDefault(); e.stopImmediatePropagation(); return; }
      }
    });
    // After a failed submit the form opens again on the first step with a problem.
    const firstError = sections.find((s) => $('.has-error, .field-error, .alert-red', s));
    show(firstError ? Number(firstError.dataset.step) : 1);
  });

  // Returning with the browser's Back button restores the page as it was left.
  window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    $$('form[data-sent]').forEach((f) => { delete f.dataset.sent; $$('button', f).forEach((b) => { b.disabled = false; }); });
  });

  // Saved parking. Guests keep it in this browser; a customer account keeps it on the server, and the page
  // lists the saved ids in <body data-saved-account>. Hearts carry data-save="<business id>".
  const SAVED_KEY = 'pw_saved';
  const account = document.body.dataset.savedAccount;
  const readLocal = () => {
    try { return JSON.parse(localStorage.getItem(SAVED_KEY) || '[]').map(String); } catch { return []; /* storage blocked or corrupt */ }
  };
  let saved = new Set(account ? JSON.parse(account).map(String) : readLocal());
  const postJson = async (route, fields) => {
    const body = new URLSearchParams({ csrf_token: $('meta[name="csrf-token"]')?.content || '', ...fields });
    const res = await fetch(`index.php?r=${route}`, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    // A signed-out session is redirected to the sign-in page, which is not JSON.
    const data = (res.headers.get('Content-Type') || '').includes('application/json') ? await res.json() : null;
    if (!res.ok || !data || data.error) throw new Error(data?.error || 'Could not update saved parking. Reload the page and try again.');
    return data;
  };
  const showError = (message) => toast(message, 'red');
  const paintSaved = () => {
    $$('[data-save]').forEach((b) => {
      const on = saved.has(b.dataset.save);
      b.classList.toggle('is-saved', on);
      b.setAttribute('aria-pressed', String(on));
      b.title = on ? 'Remove from saved' : 'Save';
      const label = $('[data-save-label]', b);
      if (label) label.textContent = on ? 'Saved' : 'Save';
    });
    // Find Parking's "Saved" filter sends the saved ids along with the search
    $$('[data-saved-ids]').forEach((i) => { i.value = [...saved].join(','); });
    $$('[data-saved-count]').forEach((n) => { n.textContent = saved.size ? ` (${saved.size})` : ''; });
    $$('[data-saved-count-badge]').forEach((n) => { n.textContent = saved.size || ''; });
    // The saved list in the Find Parking card drops a business as soon as its heart is turned off.
    $$('[data-saved-list] [data-lot-card]').forEach((c) => { c.hidden = !saved.has(c.dataset.lotCard); });
  };
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-save]');
    if (!b) return;
    e.preventDefault();
    const id = b.dataset.save;
    const on = !saved.has(id);
    if (on) saved.add(id); else saved.delete(id);
    paintSaved();
    if (!account) {
      try { localStorage.setItem(SAVED_KEY, JSON.stringify([...saved])); } catch { /* keep for this page only */ }
      toast(on ? 'Saved to your parking list on this device.' : 'Removed from saved parking.');
      return;
    }
    try {
      saved = new Set((await postJson('api/saved', { lot_id: id, saved: on ? '1' : '0' })).ids.map(String));
      toast(on ? 'Saved to your parking list.' : 'Removed from saved parking.');
    } catch (err) {
      if (on) saved.delete(id); else saved.add(id);
      showError(err.message);
    }
    paintSaved();
  });
  paintSaved();
  // Parking saved in this browser before signing in joins the account once, then leaves the browser.
  if (account && readLocal().length) {
    postJson('api/saved/import', { ids: readLocal().join(',') }).then((data) => {
      try { localStorage.removeItem(SAVED_KEY); } catch { /* nothing to clear */ }
      saved = new Set(data.ids.map(String));
      paintSaved();
    }).catch(() => { /* try again on the next page */ });
  }

  // Notifications (bell menu): mark read in place, show all or only unread. Without JavaScript the forms still work.
  const notifMenu = $('[data-notif-menu]');
  if (notifMenu) {
    const paintCount = (unread) => {
      const dot = $('[data-notif-dot]', notifMenu);
      dot.textContent = unread > 99 ? '99+' : unread;
      dot.hidden = unread === 0;
      const count = $('[data-notif-count]', notifMenu);
      count.textContent = `${unread} unread`;
      count.classList.toggle('is-zero', unread === 0);
      $('summary', notifMenu).setAttribute('aria-label', `Notifications${unread ? `, ${unread} unread` : ''}`);
      const all = $('[data-notif-read-all] button', notifMenu);
      if (all) all.disabled = unread === 0;
    };
    const markRead = (li) => {
      li.classList.replace('is-unread', 'is-read');
      const state = $('[data-notif-state]', li);
      if (state) state.textContent = 'Read';
      $('[data-notif-mark]', li)?.remove();
    };
    const filter = () => {
      const unreadOnly = $('[data-notif-filter="unread"]', notifMenu)?.classList.contains('is-on');
      const items = $$('[data-notif]', notifMenu);
      items.forEach((li) => { li.hidden = unreadOnly && li.classList.contains('is-read'); });
      const none = $('[data-notif-none]', notifMenu);
      if (none) none.hidden = !unreadOnly || items.some((li) => !li.hidden);
    };
    notifMenu.addEventListener('click', (e) => {
      const tab = e.target.closest('[data-notif-filter]');
      if (!tab) return;
      $$('[data-notif-filter]', notifMenu).forEach((b) => { const on = b === tab; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', String(on)); });
      filter();
    });
    notifMenu.addEventListener('submit', async (e) => {
      const form = e.target;
      const one = form.matches('[data-notif-mark]');
      if (!one && !form.matches('[data-notif-read-all]')) return; // opening a notification is a normal form post
      e.preventDefault();
      e.stopPropagation();
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const data = (res.headers.get('Content-Type') || '').includes('application/json') ? await res.json() : null;
        if (!res.ok || !data) throw new Error();
        (one ? [form.closest('[data-notif]')] : $$('[data-notif].is-unread', notifMenu)).forEach(markRead);
        paintCount(data.unread);
        toast(one ? 'Notification marked as read.' : 'All notifications marked as read.');
        filter();
      } catch {
        form.submit(); // fall back to the plain form post
      }
    }, true);
  }

  // Landing page: the header turns solid after scrolling, sections rise into view, and the hero figures count up
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const landingHeader = $('[data-landing-header]');
  if (landingHeader) {
    const onScroll = () => landingHeader.classList.toggle('is-scrolled', window.scrollY > 40);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }
  const reveals = $$('[data-reveal]');
  if (reveals.length && 'IntersectionObserver' in window && !reduceMotion) {
    document.documentElement.classList.add('reveal-ready');
    const seen = new IntersectionObserver((entries) => entries.forEach((en) => {
      if (en.isIntersecting) { en.target.classList.add('is-visible'); seen.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    reveals.forEach((el) => seen.observe(el));
  }
  if (!reduceMotion) {
    $$('[data-count]').forEach((el) => {
      const end = Number(el.dataset.count);
      if (!end) return;
      el.textContent = '0';
      setTimeout(() => {
        const start = performance.now();
        const step = (now) => {
          const p = Math.min(1, (now - start) / 1400);
          el.textContent = Math.round(end * (1 - (1 - p) ** 3)).toLocaleString();
          if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      }, 700);
    });
  }

  // Landing page coverage: filter the barangay list; pointing at a barangay (in the list or on the map) highlights both
  const brgyList = $('[data-brgy-list]');
  if (brgyList) {
    const svg = $('[data-coverage-map] svg');
    const label = svg && $('[data-map-label]', svg);
    const filterInput = $('[data-brgy-filter]', brgyList);
    const items = $$('li[data-name]', brgyList);
    let show = 'all';
    const apply = () => {
      const q = filterInput.value.trim().toLowerCase();
      let shown = 0;
      items.forEach((li) => {
        li.hidden = (q !== '' && !li.dataset.name.includes(q)) || (show === 'parking' && li.dataset.lots === '0');
        if (!li.hidden) shown++;
      });
      $('[data-brgy-none]', brgyList).hidden = shown > 0;
    };
    filterInput.addEventListener('input', apply);
    brgyList.addEventListener('click', (e) => {
      const tab = e.target.closest('[data-brgy-show]');
      if (!tab) return;
      show = tab.dataset.brgyShow;
      $$('[data-brgy-show]', brgyList).forEach((b) => { b.classList.toggle('is-on', b === tab); b.setAttribute('aria-pressed', String(b === tab)); });
      apply();
    });
    const highlight = (id, on) => {
      const dot = svg?.querySelector(`[data-brgy="${id}"]`);
      const link = $(`[data-brgy-link="${id}"]`, brgyList);
      link?.classList.toggle('is-hot', on);
      if (!dot || !label) return;
      dot.classList.toggle('is-hot', on);
      if (!on) { label.setAttribute('hidden', ''); return; }
      dot.parentNode.append(dot); // draw it above its neighbours
      const text = $('text', label);
      text.textContent = $('.lp-brgy-name', link)?.textContent || '';
      label.removeAttribute('hidden');
      const width = text.getComputedTextLength() + 18;
      const rect = $('rect', label);
      rect.setAttribute('width', width);
      rect.setAttribute('x', -width / 2);
      label.setAttribute('transform', `translate(${dot.getAttribute('cx')} ${Number(dot.getAttribute('cy')) - 28})`);
    };
    $$('[data-brgy-link]', brgyList).forEach((a) => {
      const id = a.dataset.brgyLink;
      ['mouseenter', 'focus'].forEach((ev) => a.addEventListener(ev, () => highlight(id, true)));
      ['mouseleave', 'blur'].forEach((ev) => a.addEventListener(ev, () => highlight(id, false)));
    });
    svg?.addEventListener('mouseover', (e) => { const d = e.target.closest('[data-brgy]'); if (d) highlight(d.dataset.brgy, true); });
    svg?.addEventListener('mouseout', (e) => { const d = e.target.closest('[data-brgy]'); if (d) highlight(d.dataset.brgy, false); });
    svg?.addEventListener('click', (e) => {
      const d = e.target.closest('[data-brgy]');
      const link = d && $(`[data-brgy-link="${d.dataset.brgy}"]`, brgyList);
      if (link) window.location.href = link.href;
    });
  }

  // Sign-up: the Terms and Conditions dialog can jump to the privacy notice, and "I Agree" ticks the agreement box
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open="termsDialog"]');
    if (opener) {
      const body = $('[data-terms-body]');
      const target = opener.dataset.termsJump && document.getElementById(opener.dataset.termsJump);
      setTimeout(() => { if (target) target.scrollIntoView({ block: 'start' }); else if (body) body.scrollTop = 0; }, 30);
    }
    if (e.target.closest('[data-terms-agree]')) {
      const box = $('[data-terms-box]');
      if (box) box.checked = true;
      e.target.closest('dialog')?.close();
      box?.focus();
    }
  });

  // Find Parking card: the heart button switches to the saved parking list, Back returns to the search
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-explorer-show]');
    const box = b && b.closest('[data-explorer]');
    if (!box) return;
    box.dataset.view = b.dataset.explorerShow;
    const url = new URL(window.location.href);
    if (box.dataset.view === 'saved') url.searchParams.set('view', 'saved'); else url.searchParams.delete('view');
    history.replaceState(null, '', url);
  });

  // Find Parking: the business picked on the map is highlighted in the list
  document.addEventListener('parkwise:select', ({ detail }) => {
    $$('[data-lot-card]').forEach((c) => c.classList.toggle('is-selected', c.dataset.lotCard === String(detail)));
    // Find Parking: the picked business opens in its details pop-up
    const pop = document.getElementById(`lotInfo-${detail}`);
    if (pop && !pop.open) pop.showModal();
  });

  // Reserve a Space pop-up (Find Parking and the business page): one form, filled in for the business whose
  // [data-reserve] button was pressed, with only the vehicle types that business takes reservations for.
  const reserveDialog = $('#reserveDialog');
  if (reserveDialog) {
    const lots = JSON.parse(reserveDialog.dataset.reserveLots || '{}');
    const form = $('form', reserveDialog);
    const fill = (id, keepChoice = false) => {
      const lot = lots[id];
      if (!lot) return false;
      $$('[data-reserve-name]', reserveDialog).forEach((n) => { n.textContent = lot.name; });
      $$('[data-reserve-grace]', reserveDialog).forEach((n) => { n.textContent = lot.grace; });
      form.elements.lot_id.value = id;
      form.elements.lot_name.value = lot.name;
      if ('confirm' in form.dataset) {
        form.dataset.confirm = `Your space is held from ${reserveDialog.dataset.reserveLead} minutes before you arrive until ${lot.grace} minutes after. If you do not arrive, it counts as a no-show.`;
      }
      const radios = $$('input[name=vehicle_type]', form);
      radios.forEach((r) => {
        const n = lot.types[r.value];
        const label = r.closest('[data-reserve-type]');
        label.hidden = n === undefined;
        r.disabled = n === undefined;
        const free = $('[data-reserve-free]', label);
        if (free && n !== undefined) free.textContent = n;
      });
      const open = radios.filter((r) => !r.disabled);
      // One type only: no choice to make, so the picker hides.
      const pick = $('[data-reserve-pick]', form);
      if (pick) pick.hidden = open.length < 2;
      const choice = open.find((r) => r.value === reserveDialog.dataset.reservePref) || open[0];
      if (choice && !(keepChoice && open.some((r) => r.checked))) choice.checked = true;
      return true;
    };
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-reserve]');
      if (!b || !fill(b.dataset.reserve)) return;
      e.preventDefault();
      $$('dialog[open]').forEach((d) => { if (d !== reserveDialog) d.close(); });
      if (!reserveDialog.open) reserveDialog.showModal();
    });
    // Back from a failed booking (or ?reserve=1): it is already open; keep the answers sent back.
    if (reserveDialog.dataset.reserveOpen) fill(reserveDialog.dataset.reserveOpen, true);
  }

  // Find Parking: chips and dropdowns apply at once; typing still needs Enter or Search. Choices inside the
  // Filters pop-up wait for its Show Results button.
  $$('form[data-auto-filter]').forEach((form) => form.addEventListener('change', (e) => {
    if (e.target.closest('dialog')) return;
    if (e.target.matches('input[type=checkbox], input[type=radio], select')) form.requestSubmit();
  }));

  // Business page: highlight the section in view
  const sectionNav = $('[data-section-nav]');
  if (sectionNav && 'IntersectionObserver' in window) {
    const links = new Map($$('a', sectionNav).map((a) => [a.hash.slice(1), a]));
    const seen = new Set();
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => (en.isIntersecting ? seen.add(en.target.id) : seen.delete(en.target.id)));
      const first = [...links.keys()].find((id) => seen.has(id));
      links.forEach((a, id) => a.classList.toggle('active', id === first));
    }, { rootMargin: '-150px 0px -45% 0px' });
    links.forEach((_, id) => { const s = document.getElementById(id); if (s) io.observe(s); });
  }

  // Business form: a vehicle type's capacity and rates apply only when the type is accepted
  $$('[data-rate-toggle]').forEach((box) => {
    const card = box.closest('[data-rate-card]');
    const fields = $('[data-rate-fields]', card);
    const sync = () => { fields.disabled = !box.checked; card.classList.toggle('is-off', !box.checked); };
    box.addEventListener('change', () => { sync(); if (box.checked) $('input', fields)?.focus(); });
    sync();
  });

  // Auto-submitting selects (guard business switch)
  $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

  // Show or hide the opening hours
  $$('[data-toggle-target]').forEach((box) => {
    const target = document.getElementById(box.dataset.toggleTarget);
    const apply = () => { target.hidden = box.checked; };
    box.addEventListener('change', apply);
    apply();
  });

  // Instant filter for the parked vehicle list
  $$('[data-filter]').forEach((input) => {
    const items = $$(`#${input.dataset.filter} li[data-key]`);
    const none = $(`#${input.dataset.filter} [data-none]`);
    const run = () => {
      const q = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
      let shown = 0;
      items.forEach((li) => { li.hidden = !li.dataset.key.includes(q); if (!li.hidden) shown++; });
      if (none) none.hidden = shown > 0;
      return shown;
    };
    input.addEventListener('input', run);
    // Enter opens the exact match, or the only match
    input.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      const q = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
      if (!q) return;
      const visible = items.filter((li) => !li.hidden);
      const hit = visible.find((li) => li.dataset.key === q) || (visible.length === 1 ? visible[0] : null);
      hit?.querySelector('a')?.click();
    });
  });

  // Running durations
  const tick = () => $$('[data-since]').forEach((el) => {
    const s = Math.max(0, Math.floor(Date.now() / 1000 - Number(el.dataset.since)));
    const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
    el.textContent = `${d ? `${d}d ` : ''}${d || h ? `${h}h ` : ''}${m}m`;
  });
  if ($('[data-since]')) setInterval(tick, 30000);
  // Countdowns to a reservation's arrival or the end of its grace period (data-until = Unix time)
  const countdown = () => $$('[data-until]').forEach((el) => {
    const s = Math.max(0, Math.floor(Number(el.dataset.until) - Date.now() / 1000));
    el.textContent = s >= 3600 ? `${Math.floor(s / 3600)}h ${Math.floor(s % 3600 / 60)}m` : `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
    el.closest('.countdown')?.classList.toggle('is-over', s === 0);
  });
  if ($('[data-until]')) { countdown(); setInterval(countdown, 1000); }

  // Live occupancy: refresh every 20 seconds while the page is visible
  const liveNodes = $$('[data-live]');
  if (liveNodes.length) {
    const ids = [...new Set(liveNodes.map((n) => n.dataset.live.split(':')[0]))];
    const refresh = async () => {
      if (document.hidden) return;
      try {
        const res = await fetch(`index.php?r=api/occupancy&ids=${ids.join(',')}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const { lots } = await res.json();
        liveNodes.forEach((n) => {
          // "5:available" is the whole business, "5:available@Motorcycle" one vehicle type
          const [id, spec] = n.dataset.live.split(':');
          const [field, type] = spec.split('@');
          const lot = type ? lots[id]?.types?.[type] : lots[id];
          if (!lot) return;
          if (field === 'bar') { n.style.width = `${lot.pct}%`; n.className = `tone-${lot.vacancyTone}`; }
          else if (field === 'pct') n.textContent = `${lot.pct}%`;
          else if (field === 'state' || field === 'vacancy') { n.textContent = lot[field]; n.className = `badge badge-${lot[`${field}Tone`]}`; }
          else n.textContent = lot[field];
        });
        document.dispatchEvent(new CustomEvent('parkwise:occupancy', { detail: lots }));
      } catch { /* offline: keep the last known figures */ }
    };
    setInterval(refresh, 20000);
  }

  // Distance from the driver: label each card and optionally sort by it
  const toRad = (d) => d * Math.PI / 180;
  const km = (a, b) => {
    const h = Math.sin(toRad(b.lat - a.lat) / 2) ** 2 + Math.cos(toRad(a.lat)) * Math.cos(toRad(b.lat)) * Math.sin(toRad(b.lng - a.lng) / 2) ** 2;
    return 12742 * Math.asin(Math.sqrt(h));
  };
  document.addEventListener('parkwise:location', ({ detail: me }) => {
    $$('[data-distance-list]').forEach((list) => {
      const cards = $$('[data-lat]', list);
      cards.forEach((c) => {
        const has = c.dataset.lat !== '';
        const d = has ? km(me, { lat: Number(c.dataset.lat), lng: Number(c.dataset.lng) }) : Infinity;
        c.dataset.km = d;
        const label = $('[data-distance]', c);
        if (label && has) { label.textContent = d < 1 ? `${Math.round(d * 1000)} m away` : `${d.toFixed(1)} km away`; label.parentElement.hidden = false; }
      });
      if (list.dataset.distanceList === 'sort') cards.sort((a, b) => a.dataset.km - b.dataset.km).forEach((c) => list.append(c));
    });
  });
  const locate = (button) => {
    const note = $('[data-locate-note]');
    const say = (t) => { if (note) { note.textContent = t; note.hidden = !t; } };
    if (!window.isSecureContext) { say('Location needs a secure address (https:// or localhost).'); return; }
    if (!navigator.geolocation) { say('This browser does not support location.'); return; }
    say('Finding your location…');
    if (button) button.disabled = true;
    const found = (p) => {
      if (button) button.disabled = false;
      const m = Math.round(p.coords.accuracy);
      say(`Location found, accurate to about ${m < 1000 ? `${m} m` : `${(m / 1000).toFixed(1)} km`}.`);
      document.dispatchEvent(new CustomEvent('parkwise:location', { detail: { lat: p.coords.latitude, lng: p.coords.longitude, accuracy: m } }));
    };
    const failed = (err) => {
      if (button) button.disabled = false;
      say(err.code === 1 ? 'Location permission was denied. You can still search by name or area.' : 'Your location could not be determined. You can still search by name or area.');
    };
    // Precise first; when GPS is too slow, accept a quicker, less precise position.
    navigator.geolocation.getCurrentPosition(found, (err) => {
      if (err.code === 3) navigator.geolocation.getCurrentPosition(found, failed, { timeout: 10000, maximumAge: 60000 });
      else failed(err);
    }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
  };
  $$('[data-locate]').forEach((b) => b.addEventListener('click', () => locate(b)));
})();

/* Settings: expandable sections, Expand All, the settings search, password eyes and strength, and the email-change badge. */
(() => {
  const cards = [...document.querySelectorAll('[data-acc]')];
  if (!cards.length) return;
  const allBtn = document.querySelector('[data-acc-all]');
  const shown = () => cards.filter((c) => !c.hidden);
  const setOpen = (card, open) => {
    card.classList.toggle('is-open', open);
    card.querySelector('[data-acc-toggle]').setAttribute('aria-expanded', open ? 'true' : 'false');
  };
  const syncAll = () => { if (allBtn) allBtn.textContent = shown().length && shown().every((c) => c.classList.contains('is-open')) ? 'Collapse All' : 'Expand All'; };
  cards.forEach((card) => {
    card.querySelector('[data-acc-toggle]').addEventListener('click', () => { setOpen(card, !card.classList.contains('is-open')); syncAll(); });
    card.querySelectorAll('[data-acc-cancel]').forEach((b) => b.addEventListener('click', () => {
      setTimeout(() => { card.querySelectorAll('[data-email-badge]').forEach((x) => { x.hidden = true; }); card.querySelectorAll('[data-pass-strength-text]').forEach((x) => { x.textContent = ''; }); card.querySelectorAll('[data-pass-eye].is-on').forEach((x) => x.click()); }, 0);
      setOpen(card, false); syncAll();
    }));
  });
  allBtn?.addEventListener('click', () => { const open = shown().some((c) => !c.classList.contains('is-open')); shown().forEach((c) => setOpen(c, open)); syncAll(); });
  const open = cards.find((c) => c.classList.contains('is-open'));
  if (open && open !== cards[0]) open.scrollIntoView({ block: 'start' });
  syncAll();

  const search = document.querySelector('[data-settings-search]');
  const none = document.querySelector('[data-settings-nomatch]');
  const filter = () => {
    const q = search.value.trim().toLowerCase();
    let n = 0;
    cards.forEach((c) => {
      const hit = !q || (c.dataset.keywords + ' ' + c.querySelector('.acc-head').textContent).toLowerCase().includes(q);
      c.hidden = !hit;
      if (hit) { n++; if (q.length >= 2) setOpen(c, true); }
    });
    none.hidden = n > 0;
    syncAll();
  };
  search?.addEventListener('input', filter);
  document.querySelector('[data-settings-clear]')?.addEventListener('click', () => { search.value = ''; filter(); search.focus(); });

  const eye = '<svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
  document.querySelectorAll('[data-pass-eye]').forEach((b) => b.addEventListener('click', () => {
    const input = b.closest('.pass-wrap').querySelector('input[type=password], input[data-revealed]');
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    input.toggleAttribute('data-revealed', reveal);
    b.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
    b.classList.toggle('is-on', reveal);
    b.innerHTML = eye + (reveal ? '<path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.3M6.3 6.3A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.8 9.8 0 0 0 4.1-.9"/>' : '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>') + '</svg>';
  }));
  document.querySelectorAll('[data-pass-strength]').forEach((input) => input.addEventListener('input', () => {
    const out = input.closest('form').querySelector('[data-pass-strength-text]');
    const v = input.value;
    const ok = v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v);
    out.textContent = !v ? '' : !ok ? 'Needs 8+ characters, a letter and a number' : v.length >= 12 ? 'Strong password' : 'Good password';
    out.className = !v ? '' : !ok ? 'is-weak' : v.length >= 12 ? 'is-strong' : 'is-good';
  }));
  document.querySelectorAll('[data-email-was]').forEach((input) => {
    const badge = input.closest('form').querySelector('[data-email-badge]');
    const sync = () => { badge.hidden = input.value.trim().toLowerCase() === input.dataset.emailWas.toLowerCase(); };
    input.addEventListener('input', sync); sync();
  });
})();

/* Owner sidebar: each business opens into its pages. The small page menu on a business page jumps between them. */
(() => {
  document.querySelectorAll('[data-nav-tree-toggle]').forEach((b) => b.addEventListener('click', () => {
    const tree = b.closest('[data-nav-tree]');
    const open = !tree.classList.contains('is-open');
    tree.classList.toggle('is-open', open);
    b.setAttribute('aria-expanded', String(open));
  }));
  document.querySelectorAll('[data-nav-jump]').forEach((s) => s.addEventListener('change', () => { window.location.href = s.value; }));
})();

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
    $$('details.menu[open], details.date-pop[open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.body.classList.remove('nav-open');
      $$('details.menu[open], details.date-pop[open]').forEach((d) => { d.open = false; });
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
  // Hearts in content added later (a business profile pop-up) show their state too.
  document.addEventListener('parkwise:content', paintSaved);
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

    // Live notifications (the guard terminal has data-notif-live): new ones pop up at the top right for a minute, then
    // stay in the bell menu. Polling does not count as activity, so an idle terminal still signs out on time.
    const live = document.body.dataset.notifLive;
    if (live) {
      const readUrl = $('[data-notif-read-all]', notifMenu)?.action;
      const token = () => $('input[name="csrf_token"]')?.value || '';
      const stack = document.createElement('div');
      stack.className = 'notif-pops';
      stack.setAttribute('aria-live', 'polite');
      document.body.append(stack);
      const KEY = 'pw-notif-shown';
      let shown = [];
      try { shown = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch { shown = []; }
      const remember = (id) => { shown = [...shown.filter((x) => x !== id), id].slice(-60); try { localStorage.setItem(KEY, JSON.stringify(shown)); } catch { /* private mode */ } };
      const readOne = async (id) => {
        const body = new FormData();
        body.append('csrf_token', token());
        body.append('id', id);
        const res = await fetch(readUrl, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const data = res.ok ? await res.json() : null;
        if (data) {
          paintCount(data.unread);
          const li = $(`[data-notif="${id}"]`, notifMenu);
          if (li) markRead(li);
          filter();
        }
        return data;
      };
      const close = (card) => { clearTimeout(card.timer); card.classList.add('is-leaving'); setTimeout(() => card.remove(), 220); };
      const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; };
      const pop = (n) => {
        const card = el('article', 'notif-pop');
        card.setAttribute('role', 'status');
        const head = el('div', 'notif-pop-head');
        head.append(el('span', 'notif-pop-ico'), el('b', '', n.title));
        head.firstChild.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>';
        const x = el('button', 'notif-pop-x', '×');
        x.type = 'button';
        x.setAttribute('aria-label', 'Hide');
        head.append(x);
        const actions = el('div', 'notif-pop-actions');
        const read = el('button', 'btn btn-sm', 'Mark as read');
        read.type = 'button';
        actions.append(read);
        if (n.link) {
          const view = el('a', 'btn btn-primary btn-sm', 'View');
          view.href = n.link;
          view.addEventListener('click', async (e) => { e.preventDefault(); try { await readOne(n.id); } catch { /* still go */ } location.href = n.link; });
          actions.append(view);
        }
        card.append(head, el('p', '', n.body), el('small', 'notif-pop-time', n.time), actions, el('i', 'notif-pop-timer'));
        x.addEventListener('click', () => close(card));
        read.addEventListener('click', async () => { read.disabled = true; try { await readOne(n.id); } catch { /* the bell still has it */ } close(card); });
        card.timer = setTimeout(() => close(card), 60000);
        stack.prepend(card);
      };
      const poll = async () => {
        if (document.hidden) return;
        try {
          const res = await fetch(live, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
          if (!res.ok || !(res.headers.get('Content-Type') || '').includes('application/json')) return;
          const data = await res.json();
          if (!notifMenu.open) {
            const tpl = document.createElement('template');
            tpl.innerHTML = data.menu.trim();
            const fresh = tpl.content.querySelector('[data-notif-menu]');
            if (fresh) {
              notifMenu.innerHTML = fresh.innerHTML;
              $$('input[name="back"]', notifMenu).forEach((i) => { i.value = 'index.php' + location.search; });
            }
          } else {
            paintCount(data.unread);
          }
          data.items.slice().reverse().forEach((n) => { if (!shown.includes(n.id)) { remember(n.id); pop(n); } });
        } catch { /* offline for a moment: try again on the next tick */ }
      };
      poll();
      setInterval(poll, 15000);
      document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    }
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
      $$('[data-reserve-name]', form).forEach((n) => { n.textContent = lot.name; });
      $$('[data-reserve-grace]', form).forEach((n) => { n.textContent = lot.grace; });
      $$('[data-reserve-fee]', form).forEach((n) => { n.textContent = lot.fee; });
      form.elements.lot_id.value = id;
      form.elements.lot_name.value = lot.name;
      if ('confirm' in form.dataset) {
        form.dataset.confirm = `Your space is held from ${reserveDialog.dataset.reserveLead} minutes before you arrive until ${lot.grace} minutes after. When you leave, ${lot.fee}. If you do not arrive, it counts as a no-show.`;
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
      // The type was already chosen on Find Parking (Car / Motorcycle): show it instead of asking again.
      const fixed = reserveDialog.dataset.reserveFixed;
      const summary = $('[data-reserve-summary]', form);
      const locked = fixed && open.some((r) => r.value === fixed);
      if (locked) open.forEach((r) => { r.checked = r.value === fixed; });
      if (pick && locked) pick.hidden = true;
      if (summary) {
        const shown = pick && pick.hidden ? open.find((r) => r.checked) : null;
        summary.hidden = !shown;
        if (shown) summary.innerHTML = shown.closest('label').querySelector('span').innerHTML;
      }
      return true;
    };
    // Inside a pop-up that has room for it (a business's details or its profile), the form shows right there instead of
    // in a second pop-up, and goes back to its own pop-up when that one closes.
    const home = () => { if (form.parentElement !== reserveDialog) reserveDialog.append(form); };
    document.addEventListener('parkwise:reserve-home', home);
    document.addEventListener('click', (e) => {
      const back = e.target.closest('[data-reserve-back]');
      if (back) {
        back.closest('dialog').classList.remove('is-reserving');
        back.closest('[data-reserve-slot]').hidden = true;
        home();
        return;
      }
      const b = e.target.closest('[data-reserve]');
      if (!b || !fill(b.dataset.reserve)) return;
      e.preventDefault();
      const host = b.closest('dialog');
      const slot = host && host !== reserveDialog ? $('[data-reserve-slot]', host) : null;
      if (slot) {
        slot.append(form);
        slot.hidden = false;
        host.classList.add('is-reserving');
        host.dispatchEvent(new CustomEvent('parkwise:tab', { detail: 'reserve' }));
        slot.scrollIntoView({ block: 'start' });
        return;
      }
      home();
      $$('dialog[open]').forEach((d) => { if (d !== reserveDialog) d.close(); });
      if (!reserveDialog.open) reserveDialog.showModal();
    });
    // 'close' does not bubble, so it is caught on the way down.
    document.addEventListener('close', (e) => {
      const host = e.target;
      if (host === reserveDialog || !(host instanceof HTMLDialogElement) || !host.contains(form)) return;
      host.classList.remove('is-reserving');
      $$('[data-reserve-slot]', host).forEach((s) => { if (!s.closest('[data-tab-panel]')) s.hidden = true; });
      home();
    }, true);
    // Back from a failed booking (or ?reserve=1): it is already open; keep the answers sent back.
    if (reserveDialog.dataset.reserveOpen) fill(reserveDialog.dataset.reserveOpen, true);
  }

  // History: a business name opens the business profile in a pop-up, fetched without leaving the page: photos, actions, and tabs for the overview, rates, reviews, photos and the reservation form.
  const profile = $('#lotProfile');
  if (profile) {
    const closeBtn = '<button type="button" class="prof-close" data-close aria-label="Close">&times;</button>';
    const showTab = (name) => {
      $$('[data-tab]', profile).forEach((t) => t.setAttribute('aria-selected', String(t.dataset.tab === name)));
      $$('[data-tab-panel]', profile).forEach((p) => { p.hidden = p.dataset.tabPanel !== name; });
      if (name !== 'reserve') profile.classList.remove('is-reserving');
    };
    profile.addEventListener('parkwise:tab', ({ detail }) => showTab(detail));
    profile.addEventListener('click', (e) => {
      const tab = e.target.closest('[data-tab]');
      if (tab && !tab.hasAttribute('data-reserve')) showTab(tab.dataset.tab);
    });
    const open = async (id) => {
      document.dispatchEvent(new Event('parkwise:reserve-home'));
      $$('dialog[open]').forEach((d) => { if (d !== profile) d.close(); });
      profile.innerHTML = `<div class="prof-loading" role="status"><span class="prof-spin" aria-hidden="true"></span>Loading the business…${closeBtn}</div>`;
      if (!profile.open) profile.showModal();
      try {
        const res = await fetch(`index.php?r=lot/profile&id=${encodeURIComponent(id)}`, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(String(res.status));
        profile.innerHTML = await res.text();
        profile.setAttribute('aria-labelledby', `profName-${id}`);
        document.dispatchEvent(new CustomEvent('parkwise:content', { detail: profile }));
      } catch {
        profile.innerHTML = `<div class="prof-loading" role="alert">This business could not be loaded. Check the connection and try again.${closeBtn}</div>`;
      }
    };
    document.addEventListener('click', (e) => {
      const opener = e.target.closest('[data-profile]');
      // Ctrl or Cmd + click on a name still opens the full page in a new tab.
      if (!opener || e.ctrlKey || e.metaKey || e.shiftKey) return;
      e.preventDefault();
      open(opener.dataset.profile);
    });
  }

  // Photo slideshow of a business pop-up: arrows move one photo; swiping works too, and the counter follows.
  const slideState = (box) => {
    const track = $('[data-slides-track]', box);
    const i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
    const n = track.children.length;
    $('[data-slide-index]', box).textContent = String(Math.min(n, i + 1));
    $('[data-slide="-1"]', box).disabled = i <= 0;
    $('[data-slide="1"]', box).disabled = i >= n - 1;
  };
  $$('[data-slides]').forEach((box) => {
    $('[data-slides-track]', box).addEventListener('scroll', () => slideState(box), { passive: true });
    slideState(box);
  });
  document.addEventListener('click', (e) => {
    const arrow = e.target.closest('[data-slide]');
    if (!arrow) return;
    const track = $('[data-slides-track]', arrow.closest('[data-slides]'));
    track.scrollBy({ left: Number(arrow.dataset.slide) * track.clientWidth });
  });

  // Statistics: line chart of the chosen figure per day, this period against the one before (dashed), like a
  // creator-earnings dashboard. A crosshair follows the pointer (or the arrow keys) and the tooltip lists both periods.
  $$('[data-trend]').forEach((box, boxIndex) => {
    const data = JSON.parse($('[data-trend-data]', box).textContent);
    const host = $('[data-trend-chart]', box);
    const tip = $('[data-trend-tip]', box);
    const NS = 'http://www.w3.org/2000/svg';
    const fillId = `trendFill${boxIndex}`;
    let metric = data.metrics[0];
    let focus = -1;
    let geo = null;
    const el = (name, attrs, parent) => {
      const n = document.createElementNS(NS, name);
      Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, v));
      parent.appendChild(n);
      return n;
    };
    const money = new Intl.NumberFormat('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const full = (v, kind) => (kind === 'money' ? `₱${money.format(v)}` : v.toLocaleString('en-PH'));
    const short = (v, kind) => {
      const s = v >= 1000 ? `${(v / 1000).toFixed(v >= 10000 ? 0 : 1).replace(/\.0$/, '')}k` : String(Math.round(v * 10) / 10);
      return kind === 'money' ? `₱${s}` : s;
    };
    // A round top for the y axis, so the four grid steps land on readable values.
    const niceMax = (m) => {
      if (m <= 0) return 4;
      const p = 10 ** Math.floor(Math.log10(m));
      return [1, 2, 2.5, 5, 10].find((s) => s * p >= m) * p;
    };
    const show = (i) => {
      const { x, y } = geo;
      focus = i;
      const nowV = metric.now[i] ?? 0;
      const beforeV = metric.before[i];
      geo.cross.setAttribute('x1', x(i));
      geo.cross.setAttribute('x2', x(i));
      geo.cross.setAttribute('visibility', 'visible');
      geo.dotNow.setAttribute('cx', x(i));
      geo.dotNow.setAttribute('cy', y(nowV));
      geo.dotNow.setAttribute('visibility', 'visible');
      geo.dotBefore.setAttribute('cx', x(i));
      geo.dotBefore.setAttribute('cy', y(beforeV ?? 0));
      geo.dotBefore.setAttribute('visibility', beforeV === undefined ? 'hidden' : 'visible');
      tip.textContent = '';
      const head = document.createElement('small');
      head.textContent = metric.label;
      tip.append(head);
      const row = (cls, value, label) => {
        const p = document.createElement('p');
        p.className = cls;
        const b = document.createElement('b');
        b.textContent = value;
        const s = document.createElement('span');
        s.textContent = label;
        p.append(document.createElement('i'), b, s);
        tip.append(p);
      };
      row('is-now', full(nowV, metric.kind), data.labels[i]);
      if (beforeV !== undefined) row('is-before', full(beforeV, metric.kind), data.prevLabels[i]);
      tip.hidden = false;
      const right = x(i) + 14;
      tip.style.left = `${right + tip.offsetWidth > geo.W ? Math.max(0, x(i) - tip.offsetWidth - 14) : right}px`;
      tip.style.top = `${Math.max(0, y(nowV) - tip.offsetHeight / 2)}px`;
    };
    const hide = () => {
      focus = -1;
      tip.hidden = true;
      ['cross', 'dotNow', 'dotBefore'].forEach((k) => geo[k].setAttribute('visibility', k !== 'cross' && geo.n === 1 ? 'visible' : 'hidden'));
    };
    const draw = () => {
      const W = Math.max(280, host.clientWidth);
      const H = 260;
      const L = 56;
      const R = 14;
      const T = 14;
      const B = 30;
      const n = metric.now.length;
      const max = niceMax(Math.max(0, ...metric.now, ...metric.before));
      const x = (i) => L + (n === 1 ? (W - L - R) / 2 : (i * (W - L - R)) / (n - 1));
      const y = (v) => T + (H - T - B) * (1 - v / max);
      host.textContent = '';
      const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, width: W, height: H, 'aria-hidden': 'true' }, host);
      const grad = el('linearGradient', { id: fillId, x1: 0, x2: 0, y1: 0, y2: 1 }, el('defs', {}, svg));
      el('stop', { offset: '0%', 'stop-color': '#1263a8', 'stop-opacity': '.22' }, grad);
      el('stop', { offset: '100%', 'stop-color': '#1263a8', 'stop-opacity': '0' }, grad);
      for (let s = 0; s <= 4; s++) {
        const v = (max * s) / 4;
        el('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), class: s ? 'tr-grid' : 'tr-base' }, svg);
        el('text', { x: L - 8, y: y(v) + 4, class: 'tr-ylab', 'text-anchor': 'end' }, svg).textContent = short(v, metric.kind);
      }
      // Date labels about every 80px, always the first and the last.
      const step = Math.max(1, Math.ceil(n / Math.max(2, Math.floor((W - L - R) / 80))));
      data.labels.forEach((label, i) => {
        const last = i === n - 1;
        if (!last && (i % step || n - 1 - i < step * 0.6)) return;
        const anchor = n === 1 ? 'middle' : i === 0 ? 'start' : last ? 'end' : 'middle';
        el('text', { x: x(i), y: H - 8, class: 'tr-xlab', 'text-anchor': anchor }, svg).textContent = label;
      });
      const line = (vals) => vals.map((v, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)} ${y(v).toFixed(1)}`).join(' ');
      if (n > 1) {
        el('path', { d: `${line(metric.now)} L${x(n - 1)} ${y(0)} L${x(0)} ${y(0)} Z`, fill: `url(#${fillId})` }, svg);
        el('path', { d: line(metric.before.slice(0, n)), class: 'tr-before' }, svg);
        el('path', { d: line(metric.now), class: 'tr-now' }, svg);
      }
      geo = { W, L, R, n, x, y };
      geo.cross = el('line', { y1: T, y2: H - B, class: 'tr-cross', visibility: 'hidden' }, svg);
      geo.dotBefore = el('circle', { r: 4.5, class: 'tr-dot-before', cx: x(0), cy: y(metric.before[0] ?? 0), visibility: n === 1 ? 'visible' : 'hidden' }, svg);
      geo.dotNow = el('circle', { r: 5, class: 'tr-dot-now', cx: x(0), cy: y(metric.now[0] ?? 0), visibility: n === 1 ? 'visible' : 'hidden' }, svg);
      if (focus >= 0) show(Math.min(focus, n - 1));
    };
    const indexAt = (clientX) => {
      const px = clientX - host.getBoundingClientRect().left;
      return geo.n === 1 ? 0 : Math.max(0, Math.min(geo.n - 1, Math.round(((px - geo.L) / (geo.W - geo.L - geo.R)) * (geo.n - 1))));
    };
    host.tabIndex = 0;
    host.addEventListener('pointermove', (e) => show(indexAt(e.clientX)));
    host.addEventListener('pointerleave', hide);
    host.addEventListener('blur', hide);
    host.addEventListener('keydown', (e) => {
      if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
      e.preventDefault();
      const last = geo.n - 1;
      const from = focus < 0 ? last : focus;
      show(e.key === 'Home' ? 0 : e.key === 'End' ? last : Math.max(0, Math.min(last, from + (e.key === 'ArrowLeft' ? -1 : 1))));
    });
    $$('[data-metric]', box).forEach((tab) => tab.addEventListener('click', () => {
      $$('[data-metric]', box).forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
      metric = data.metrics.find((m) => m.key === tab.dataset.metric) || metric;
      draw();
    }));
    draw();
    new ResizeObserver(() => { if (Math.abs(host.clientWidth - geo.W) > 4) draw(); }).observe(host);
  });

  // Share a business: the device's share sheet when it has one, otherwise the link is copied.
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-share]');
    if (!b) return;
    const link = new URL(b.dataset.share, location.href).href;
    try {
      if (navigator.share) await navigator.share({ title: b.dataset.shareTitle || document.title, url: link });
      else { await navigator.clipboard.writeText(link); toast('Link copied. Paste it anywhere to share this business.'); }
    } catch (err) {
      if (err?.name !== 'AbortError') toast(`Could not share. The link is ${link}`, 'red');
    }
  });

  // Find Parking: chips and dropdowns apply at once; typing still needs Enter or Search. Choices inside the
  // Filters pop-up wait for its Show Results button.
  $$('form[data-auto-filter]').forEach((form) => form.addEventListener('change', (e) => {
    if (e.target.closest('dialog')) return;
    // Cars or Motorcycles first asks which of the customer's vehicles they are using (below).
    if (e.target.matches('[data-vehicle-choose]')) return;
    if (e.target.matches('input[type=checkbox], input[type=radio], select')) form.requestSubmit();
  }));

  // Find Parking, signed in: "Which car are you using?" Picking one of My Vehicles (or another) filters by its type and
  // fills its plate into the reservation form. Closing the chooser still filters by the type.
  const chooser = $('[data-vehicle-chooser]');
  if (chooser) {
    const form = chooser.closest('form');
    const useInput = $('[data-use-input]', form);
    const show = (type) => {
      $$('[data-chooser-for]', chooser).forEach((p) => { p.hidden = p.dataset.chooserFor !== type; });
      if (!chooser.open) chooser.showModal();
      $(`[data-chooser-for="${type}"] .vc-option`, chooser)?.focus();
    };
    const done = (use) => {
      if (chooser.open) chooser.close();
      useInput.value = use;
      form.requestSubmit();
    };
    // Escape or a click on the dimmed page closes it like the close button: the type still applies
    chooser.addEventListener('cancel', (e) => { e.preventDefault(); done(''); });
    chooser.addEventListener('click', (e) => { if (e.target === chooser) done(''); });
    form.addEventListener('change', (e) => {
      if (e.target.matches('[data-vehicle-choose]')) show(e.target.value);
      else if (e.target.name === 'vehicle') useInput.value = '';
    });
    chooser.addEventListener('click', (e) => {
      const option = e.target.closest('[data-use]');
      if (option) {
        $(`input[name=vehicle][value="${option.dataset.type}"]`, form).checked = true;
        done(option.dataset.use);
      } else if (e.target.closest('[data-chooser-close]')) done('');
    });
    document.addEventListener('click', (e) => {
      const again = e.target.closest('[data-vehicle-reopen]');
      if (again) { show(again.dataset.vehicleReopen); return; }
      // Tapping the type that is already chosen asks again (no change event fires for it).
      const current = e.target.closest('.vehicle-switch label')?.querySelector('[data-vehicle-choose]:checked');
      if (current) show(current.value);
    });
  }

  // ID photos are taken live with the camera, front and back (partials/id_capture.php). There is no file picker:
  // the captured frame, cropped to the card guide, goes into the slot's hidden file input as a JPEG.
  const camDialog = $('[data-id-camera]');
  if (camDialog && $('[data-shot]')) {
    const video = $('[data-cam-video]', camDialog);
    const msg = $('[data-cam-msg]', camDialog);
    const shoot = $('[data-cam-shoot]', camDialog);
    const switchBtn = $('[data-cam-switch]', camDialog);
    let stream = null;
    let slot = null;
    let facing = 'environment';
    const canUseCamera = window.isSecureContext && !!navigator.mediaDevices?.getUserMedia;
    const unsupported = (text) => $$('[data-id-capture], [data-photo-capture]').forEach((box) => {
      const note = $('[data-cam-unsupported]', box);
      if (text) $('[data-cam-unsupported-text]', note).textContent = text;
      note.hidden = false;
    });
    // Upload Photo: a picked picture is resized (at most 1600 px wide, 800 for a face) and saved as a JPEG in the slot,
    // exactly like a camera shot, so the server only ever receives JPEG.
    const putPhoto = (target, blob, status) => {
      const input = $('[data-shot-input]', target);
      const dt = new DataTransfer();
      dt.items.add(new File([blob], `${input.name}.jpg`, { type: 'image/jpeg' }));
      input.files = dt.files;
      const img = $('[data-shot-preview]', target);
      if (img.src.startsWith('blob:')) URL.revokeObjectURL(img.src);
      img.src = URL.createObjectURL(blob);
      img.hidden = false;
      $('[data-shot-empty]', target).hidden = true;
      $('[data-shot-status]', target).textContent = status;
      $('[data-shot-take-label]', target).textContent = 'Retake';
      target.classList.add('is-taken');
      target.classList.remove('has-error');
      $('.field-error', target)?.remove();
    };
    document.addEventListener('click', (e) => {
      const up = e.target.closest('[data-shot-upload]');
      if (!up) return;
      const target = up.closest('[data-shot]');
      const picker = Object.assign(document.createElement('input'), { type: 'file', accept: 'image/jpeg,image/png,image/webp' });
      picker.addEventListener('change', async () => {
        const file = picker.files[0];
        if (!file) return;
        try {
          const bmp = await createImageBitmap(file);
          const max = target.dataset.camShape === 'face' ? 800 : 1600;
          const scale = Math.min(1, max / Math.max(bmp.width, bmp.height));
          const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(bmp.width * scale), height: Math.round(bmp.height * scale) });
          canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
          canvas.toBlob((blob) => { if (blob) putPhoto(target, blob, 'Photo uploaded'); }, 'image/jpeg', 0.9);
        } catch {
          $('[data-shot-status]', target).textContent = 'That file is not a picture we can read. Choose a JPG or PNG photo.';
        }
      });
      picker.click();
    });
    if (!canUseCamera) {
      unsupported(window.isSecureContext ? '' : 'The camera only works over a secure (https) link. Use Upload Photo instead.');
      $$('[data-shot-take]').forEach((b) => { b.disabled = true; });
    }
    const stop = () => {
      stream?.getTracks().forEach((t) => t.stop());
      stream = null;
      video.srcObject = null;
      shoot.disabled = true;
    };
    const start = async () => {
      stop();
      msg.hidden = false;
      msg.textContent = 'Starting the camera…';
      try {
        stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: facing }, width: { ideal: 1920 }, height: { ideal: 1080 } } });
        video.srcObject = stream;
        await video.play().catch(() => {});
        // The round face guide: 64% of the shorter side of the picture as shown (the crop uses the same share).
        const guide = $('.cam-guide', camDialog);
        const shown = video.getBoundingClientRect();
        guide.style.width = camDialog.classList.contains('is-face') ? `${Math.min(shown.width, shown.height) * 0.64}px` : '';
        msg.hidden = true;
        shoot.disabled = false;
        const cams = (await navigator.mediaDevices.enumerateDevices()).filter((d) => d.kind === 'videoinput');
        switchBtn.hidden = cams.length < 2;
      } catch (err) {
        const name = err?.name || '';
        msg.textContent = name === 'NotAllowedError' || name === 'SecurityError'
          ? 'Camera access was blocked. Allow the camera for this site in your browser settings, or close this and use Upload Photo.'
          : name === 'NotFoundError' || name === 'OverconstrainedError' || name === 'NotReadableError'
            ? 'No camera is available on this device. Close this and use Upload Photo instead.'
            : 'The camera could not start. Close other apps using it and try again.';
        if (name === 'NotFoundError') unsupported('');
      }
    };
    document.addEventListener('click', (e) => {
      const take = e.target.closest('[data-shot-take]');
      if (!take || take.disabled) return;
      slot = take.closest('[data-shot]');
      const face = slot.dataset.camShape === 'face';
      facing = face ? 'user' : 'environment';
      camDialog.classList.toggle('is-face', face);
      $('[data-cam-title]', camDialog).textContent = slot.dataset.label;
      $('[data-cam-hint]', camDialog).textContent = face ? 'Look at the camera with your whole face inside the circle, in good light.' : 'Fit the whole card inside the frame. Avoid glare and shadows.';
      camDialog.showModal();
      start();
    });
    switchBtn.addEventListener('click', () => { facing = facing === 'environment' ? 'user' : 'environment'; start(); });
    camDialog.addEventListener('close', stop);
    shoot.addEventListener('click', () => {
      const vw = video.videoWidth;
      const vh = video.videoHeight;
      if (!vw || !vh || !slot) return;
      // The same box as .cam-guide: 78% of the width, ID-card proportions (85.6 × 54 mm), centred.
      // A face: the square around .cam-guide's circle (64% of the shorter side).
      const face = slot.dataset.camShape === 'face';
      let cw = face ? Math.min(vw, vh) * 0.64 : vw * 0.78;
      let ch = face ? cw : cw * 54 / 85.6;
      if (ch > vh * 0.9) { ch = vh * 0.9; cw = face ? ch : ch * 85.6 / 54; }
      const scale = Math.min(1, (face ? 800 : 1600) / cw);
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(cw * scale);
      canvas.height = Math.round(ch * scale);
      canvas.getContext('2d').drawImage(video, (vw - cw) / 2, (vh - ch) / 2, cw, ch, 0, 0, canvas.width, canvas.height);
      const target = slot;
      canvas.toBlob((blob) => {
        if (!blob) return;
        putPhoto(target, blob, 'Photo taken');
        camDialog.close();
      }, 'image/jpeg', 0.9);
    });
    // Before any other submit handling (the sign-up confirmation): every required photo must be taken.
    document.addEventListener('submit', (e) => {
      const missing = $$('[data-shot][data-required]', e.target).filter((s) => !$('[data-shot-input]', s).files.length);
      if (!missing.length) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      missing.forEach((s) => {
        s.classList.add('has-error');
        if (!$('.field-error', s)) $('.id-shot-info', s).append(Object.assign(document.createElement('p'), { className: 'field-error', textContent: s.dataset.missing || `Take or upload a photo of the ${s.dataset.label.charAt(0).toLowerCase()}${s.dataset.label.slice(1)}.` }));
      });
      missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      $('[data-shot-take]', missing[0]).focus({ preventScroll: true });
    }, true);
  }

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
  // Payment at the gate: the cash field shows only for Cash, and the change is worked out as the amount is typed
  $$('[data-pay]').forEach((box) => {
    const fee = Number(box.dataset.fee);
    const cash = $('[data-pay-cash]', box);
    const amount = $('.pay-amount', box);
    const change = $('[data-pay-change]', box);
    const peso = (n) => `₱${n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    const sync = () => {
      const isCash = $('input[name="pay_method"]:checked', box)?.value === 'Cash';
      cash.hidden = !isCash;
      amount.disabled = !isCash;
      amount.required = isCash;
      const got = Number.parseFloat(amount.value);
      const left = got - fee;
      change.value = !isCash || !Number.isFinite(got) ? '' : (left >= 0 ? peso(left) : `${peso(-left)} short`);
      change.classList.toggle('is-short', isCash && Number.isFinite(got) && left < 0);
    };
    box.addEventListener('input', sync);
    box.addEventListener('change', sync);
    sync();
  });
  // The date filter's fields are sent only once its panel has been opened, so a plain search keeps "All time"
  $$('[data-date-pop]').forEach((pop) => pop.addEventListener('toggle', () => {
    if (pop.open) $$('[disabled]', pop).forEach((el) => { el.disabled = false; });
  }));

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
  // A section with no toggle is a link to another page (View Business History): it is searched but never opened.
  const setOpen = (card, open) => {
    if (!card.querySelector('[data-acc-toggle]')) return;
    card.classList.toggle('is-open', open);
    card.querySelector('[data-acc-toggle]').setAttribute('aria-expanded', open ? 'true' : 'false');
  };
  const syncAll = () => { if (allBtn) allBtn.textContent = shown().length && shown().every((c) => !c.querySelector('[data-acc-toggle]') || c.classList.contains('is-open')) ? 'Collapse All' : 'Expand All'; };
  cards.forEach((card) => {
    card.querySelector('[data-acc-toggle]')?.addEventListener('click', () => { setOpen(card, !card.classList.contains('is-open')); syncAll(); });
    card.querySelectorAll('[data-acc-cancel]').forEach((b) => b.addEventListener('click', () => {
      setTimeout(() => { card.querySelectorAll('[data-email-badge]').forEach((x) => { x.hidden = true; }); card.querySelectorAll('[data-pass-strength-text]').forEach((x) => { x.textContent = ''; }); card.querySelectorAll('[data-pass-eye].is-on').forEach((x) => x.click()); }, 0);
      setOpen(card, false); syncAll();
    }));
  });
  allBtn?.addEventListener('click', () => { const open = shown().some((c) => c.querySelector('[data-acc-toggle]') && !c.classList.contains('is-open')); shown().forEach((c) => setOpen(c, open)); syncAll(); });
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

// Filter tabs (tab_nav): a blue highlight sits under the chosen tab. Choosing another tab remembers where the highlight was,
// so on the next page it slides from there to the new tab.
(() => {
  document.querySelectorAll('[data-seg-tabs]').forEach((nav) => {
    const glider = nav.querySelector('.seg-glider');
    const key = 'segTabs:' + location.pathname + ':' + (nav.getAttribute('aria-label') || '');
    const place = (el, animate) => {
      if (!el) return;
      glider.style.transition = animate ? '' : 'none';
      glider.style.width = el.offsetWidth + 'px';
      glider.style.transform = 'translateX(' + el.offsetLeft + 'px)';
    };
    const active = nav.querySelector('.seg-tab.is-active');
    let from = null;
    try { from = JSON.parse(sessionStorage.getItem(key) || 'null'); sessionStorage.removeItem(key); } catch (e) { from = null; }
    if (from && active && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      glider.style.transition = 'none';
      glider.style.width = from.w + 'px';
      glider.style.transform = 'translateX(' + from.x + 'px)';
      nav.classList.add('is-ready');
      requestAnimationFrame(() => requestAnimationFrame(() => place(active, true)));
    } else {
      place(active, false);
      if (active) nav.classList.add('is-ready');
    }
    if (active) active.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    nav.querySelectorAll('.seg-tab').forEach((tab) => tab.addEventListener('click', (ev) => {
      if (ev.metaKey || ev.ctrlKey || ev.shiftKey || tab.classList.contains('is-active')) return;
      try { sessionStorage.setItem(key, JSON.stringify({ x: active ? active.offsetLeft : tab.offsetLeft, w: active ? active.offsetWidth : tab.offsetWidth })); } catch (e) { /* private mode */ }
      place(tab, true);
      nav.querySelectorAll('.seg-tab').forEach((t) => t.classList.toggle('is-active', t === tab));
    }));
    addEventListener('resize', () => place(nav.querySelector('.seg-tab.is-active'), false));
  });
})();

// A business photo that cannot load (moved, blocked or deleted) shows the ParkWise placeholder instead of a broken image.
(() => {
  const fallback = (img) => {
    if (img.dataset.fallback) return;
    img.dataset.fallback = '1';
    img.src = 'assets/img/lot-placeholder.svg';
  };
  document.addEventListener('error', (e) => {
    const img = e.target;
    if (img instanceof HTMLImageElement && /uploads\/lots\//.test(img.getAttribute('src') || '')) fallback(img);
  }, true);
  // Images that failed before this script ran
  document.querySelectorAll('img[src*="uploads/lots/"]').forEach((img) => { if (img.complete && img.naturalWidth === 0) fallback(img); });
})();

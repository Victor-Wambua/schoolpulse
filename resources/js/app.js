// SchoolPulse front end: vanilla JS, no external requests.
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

// theme
try {
  const t = localStorage.getItem('sp-theme');
  if (t) document.documentElement.dataset.theme = t;
} catch (e) { /* storage unavailable */ }
$$('[data-theme-set]').forEach((b) => b.addEventListener('click', () => {
  document.documentElement.dataset.theme = b.dataset.themeSet;
  try { localStorage.setItem('sp-theme', b.dataset.themeSet); } catch (e) { /* ignore */ }
}));

// dialogs
$$('[data-dialog]').forEach((b) => b.addEventListener('click', () => {
  const d = document.getElementById(b.dataset.dialog);
  if (d && d.showModal) { d.showModal(); (d.querySelector('[autofocus],input:not([type=hidden]),textarea,select') || d).focus?.(); }
}));
$$('dialog [data-close]').forEach((b) => b.addEventListener('click', () => b.closest('dialog').close()));

// "Other" reason reveals the detail field
$$('select[data-other]').forEach((sel) => {
  const target = document.getElementById(sel.dataset.other);
  const sync = () => { target.hidden = sel.value !== 'Other'; };
  sel.addEventListener('change', sync); sync();
});

// attendance register: tap cycles Present -> Late -> Absent, live counts, timer, aria-live
const reg = $('#register');
if (reg) {
  const live = $('#live');
  const order = ['P', 'L', 'A'];
  const words = { P: '✓ Present', L: '◷ Late', A: '✕ Absent', E: 'Excused' };
  const t0 = Date.now();
  const timer = $('#timer');
  setInterval(() => { if (timer) timer.textContent = Math.floor((Date.now() - t0) / 1000) + ' s'; }, 500);
  const counts = () => {
    const c = { P: 0, L: 0, A: 0, E: 0 };
    $$('select.st-sel', reg).forEach((s) => { c[s.value]++; });
    $('#count-P').textContent = c.P; $('#count-L').textContent = c.L; $('#count-A').textContent = c.A + c.E;
  };
  $$('select.st-sel', reg).forEach((sel) => {
    const btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'st';
    const paint = () => {
      btn.dataset.s = sel.value === 'E' ? 'A' : sel.value;
      btn.textContent = words[sel.value];
      btn.setAttribute('aria-label', sel.dataset.who + ': ' + words[sel.value] + '. Tap to change.');
    };
    btn.addEventListener('click', () => {
      const i = order.indexOf(sel.value);
      sel.value = order[(i + 1) % order.length]; // Excused is chosen with its own button
      paint(); counts();
      if (live) live.textContent = sel.dataset.who + ' ' + words[sel.value];
    });
    sel.addEventListener('change', () => { paint(); counts(); });
    sel.hidden = true; sel.tabIndex = -1; sel.parentNode.insertBefore(btn, sel); paint();
    const more = document.createElement('button');
    more.type = 'button'; more.className = 'btn sm ghost'; more.textContent = 'Excused';
    more.setAttribute('aria-label', sel.dataset.who + ': absent, excused');
    more.addEventListener('click', () => { sel.value = sel.value === 'E' ? 'P' : 'E'; paint(); counts(); });
    sel.parentNode.appendChild(more);
  });
  $('#all-present')?.addEventListener('click', () => { $$('select.st-sel', reg).forEach((s) => { s.value = 'P'; s.dispatchEvent(new Event('change')); }); });
  counts();
}

// marks grid: numeric keypad, Enter / arrows move between rows, live validation
const grid = $('#markgrid');
if (grid) {
  const max = parseFloat(grid.dataset.max);
  const inputs = $$('input.mark', grid);
  const check = (inp) => {
    const v = inp.value.trim(); const err = document.getElementById('e-' + inp.dataset.sid); let m = '';
    if (v !== '') {
      const u = v.toUpperCase();
      if (u !== 'ABS' && u !== 'EXC') {
        if (!/^\d{1,4}([.,]\d)?$/.test(v)) m = 'Enter a number, ABS or EXC.';
        else if (parseFloat(v.replace(',', '.')) > max) m = 'Cannot be more than ' + max + '.';
      }
    }
    err.textContent = m; inp.setAttribute('aria-invalid', m ? 'true' : 'false'); return m === '';
  };
  const summary = () => {
    let e = 0, abs = 0, sum = 0, n = 0;
    inputs.forEach((i) => {
      const v = i.value.trim();
      if (v) { e++; if (/^(ABS|EXC)$/i.test(v)) abs++; else if (/^\d/.test(v)) { sum += parseFloat(v.replace(',', '.')); n++; } }
    });
    $('#gsum').textContent = e + ' entered, ' + (inputs.length - e) + ' empty, ' + abs + ' ABS/EXC' + (n ? ', mean ' + (sum / n / max * 100).toFixed(1) + '%' : '');
  };
  inputs.forEach((inp, i) => {
    inp.addEventListener('input', () => { check(inp); summary(); });
    inp.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter' || ev.key === 'ArrowDown') { ev.preventDefault(); (inputs[i + 1] || $('#gsubmit')).focus(); }
      if (ev.key === 'ArrowUp') { ev.preventDefault(); inputs[i - 1]?.focus(); }
    });
  });
  summary();
}

// no inline handlers (strict CSP): auto-submit selects and dates, and print buttons
// Keyboard users must not have the page reload on every arrow key press (WCAG 3.2.2): a change made with the
// keyboard is submitted on Enter or when the field loses focus; a pointer change is submitted straight away.
$$('[data-autosubmit]').forEach((el) => {
  let keyed = false; let dirty = false;
  el.addEventListener('pointerdown', () => { keyed = false; });
  el.addEventListener('keydown', (ev) => {
    if (ev.key === 'Enter' && dirty) { ev.preventDefault(); dirty = false; el.form.submit(); return; }
    keyed = true;
  });
  el.addEventListener('change', () => {
    if (!keyed) { el.form.submit(); return; }
    dirty = true; const live = $('#live'); if (live) live.textContent = 'Press Enter to apply this choice.';
  });
  el.addEventListener('blur', () => { if (dirty) { dirty = false; el.form.submit(); } });
});
$$('[data-print]').forEach((el) => el.addEventListener('click', () => window.print()));

// progressive disclosure on phones: panels marked data-mobile-closed start collapsed below 821 px (open without JS)
if (window.matchMedia('(max-width:820px)').matches) $$('details[data-mobile-closed]').forEach((d) => d.open = false);

// wide tables: make an overflowing scroll area keyboard-reachable, named, and hinted
const sizeRegions = () => $$('.tbl-wrap').forEach((w) => {
  if (w.dataset.scrolls || w.scrollWidth <= w.clientWidth + 1) return;
  const t = w.closest('.card')?.querySelector('h1,h2')?.textContent.trim() || 'Table';
  w.dataset.scrolls = '1'; w.tabIndex = 0; w.setAttribute('role', 'region'); w.setAttribute('aria-label', t + ' (scrolls sideways)');
  const hint = document.createElement('p'); hint.className = 'small muted scroll-hint'; hint.textContent = 'Wide table: scroll sideways to see every column.'; w.before(hint);
});
sizeRegions(); window.addEventListener('resize', sizeRegions);

// slow or lost connection: stop double submits, say what is happening, and pause submitting while offline
const busyNote = (form) => {
  if (form.querySelector('.slow-note')) return;
  const n = document.createElement('p'); n.className = 'callout warn slow-note'; n.setAttribute('role', 'status');
  n.textContent = 'This is taking longer than usual. Your entries are still on this page. Check your connection and do not press Submit again until this page changes.';
  form.append(n);
};
$$('form').forEach((f) => {
  if ((f.method || '').toLowerCase() !== 'post') return;
  f.addEventListener('submit', () => {
    setTimeout(() => {
      $$('button[type=submit]', f).forEach((b) => { b.disabled = true; b.setAttribute('aria-busy', 'true'); });
      const live = $('#live'); if (live) live.textContent = 'Saving, please wait.';
      setTimeout(() => busyNote(f), 8000);
    }, 0);
  });
});
window.addEventListener('pageshow', (e) => { if (e.persisted) $$('form button[type=submit][aria-busy]').forEach((b) => { b.disabled = false; b.removeAttribute('aria-busy'); }); });
const offlineBox = $('#offline');
const syncOnline = () => {
  const off = !navigator.onLine;
  if (offlineBox) offlineBox.hidden = !off;
  $$('form[method=post] button[type=submit]').forEach((b) => {
    if (off) { if (!b.disabled) { b.disabled = true; b.dataset.offlinePaused = '1'; } }
    else if (b.dataset.offlinePaused) { b.disabled = false; delete b.dataset.offlinePaused; }
  });
};
window.addEventListener('offline', syncOnline); window.addEventListener('online', syncOnline); syncOnline();

// printing: show every collapsed panel on paper, then put them back
let reopened = [];
window.addEventListener('beforeprint', () => { reopened = $$('details:not([open])'); reopened.forEach((d) => { d.open = true; }); });
window.addEventListener('afterprint', () => { reopened.forEach((d) => { if (d.hasAttribute('data-mobile-closed')) d.open = false; }); reopened = []; });

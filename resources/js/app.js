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
$$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));
$$('[data-print]').forEach((el) => el.addEventListener('click', () => window.print()));

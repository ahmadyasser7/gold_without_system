/* يحوّل select و input التاريخ إلى نفس بنية غيارك الحقيقية: ui-sel (زر + select أصلي مخفي) و ui-date (حقل + زر التقويم + سهم). */
(function () {
  var ic = function (d, s) { return '<svg class="ui-icon" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="' + d + '"></path></svg>'; };
  var CHEV = 'm6 9 6 6 6-6', CAL = 'M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM4 10h16M8 3v4M16 3v4';
  function txt(sel) {
    var o = sel.selectedOptions[0], t = o ? o.textContent : '', m = /^([A-Z0-9-]{2,}) · (.+)$/.exec(t);
    return m ? '<span>' + m[2] + '</span><span class="mono" style="font-size:11px;color:var(--c-muted)">' + m[1] + '</span>' : '<span>' + t + '</span>';
  }
  function sync(sel, btn) { btn.querySelector('.ui-sel__text').innerHTML = txt(sel); btn.classList.toggle('is-empty', sel.value === '' && !!sel.options.length && sel.options[0].value === ''); }
  /* ===== منتقي التاريخ (تقويم منبثق) — نفس أصناف ui-date__pop الجاهزة في غيارك. القيمة yyyy/mm/dd وتُطلق input+change ===== */
  var MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
  var DAYS = [['سبت', 6], ['أحد', 0], ['اثنين', 1], ['ثلاثاء', 2], ['أربعاء', 3], ['خميس', 4], ['جمعة', 5]]; // الأسبوع يبدأ السبت
  var P = { open: null }; // { inp, btn, pop, y, m, f (يوم التركيز Date) }
  function p2(n) { return (n < 10 ? '0' : '') + n; }
  function fmt(d) { return d.getFullYear() + '/' + p2(d.getMonth() + 1) + '/' + p2(d.getDate()); }
  function same(a, b) { return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate(); }
  function parseVal(s) {
    var m = /^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/.exec(String(s || '').replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }).trim());
    if (!m) return null; var d = new Date(+m[1], +m[2] - 1, +m[3], 12);
    return d.getFullYear() === +m[1] && d.getMonth() === +m[2] - 1 && d.getDate() === +m[3] ? d : null;
  }
  function todayRiyadh() { var s = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Riyadh', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date()).split('-'); return new Date(+s[0], +s[1] - 1, +s[2], 12); }
  function shiftDays(d, n) { var r = new Date(d.getTime()); r.setDate(r.getDate() + n); return r; }
  function shiftMonths(d, n) { var r = new Date(d.getFullYear(), d.getMonth() + n, 1, 12); r.setDate(Math.min(d.getDate(), new Date(r.getFullYear(), r.getMonth() + 1, 0).getDate())); return r; }
  function fire(inp) { inp.dispatchEvent(new Event('input', { bubbles: true })); inp.dispatchEvent(new Event('change', { bubbles: true })); }
  function place() {
    var o = P.open; if (!o) return; var pop = o.pop, r = o.inp.closest('.ui-date').getBoundingClientRect(), w = pop.offsetWidth, h = pop.offsetHeight, vw = innerWidth, vh = innerHeight;
    var left = Math.max(8, Math.min(r.right - w, vw - w - 8)), top = r.bottom + 6; if (top + h > vh - 8 && r.top - h - 6 >= 8) top = r.top - h - 6; else if (top + h > vh - 8) top = Math.max(8, vh - h - 8);
    pop.style.left = Math.round(left) + 'px'; pop.style.top = Math.round(top) + 'px';
  }
  function render(focus) {
    var o = P.open, f = o.f, y = f.getFullYear(), m = f.getMonth(), sel = parseVal(o.inp.value), today = todayRiyadh(), h = '';
    var yFrom = Math.min(today.getFullYear() - 10, y), yTo = Math.max(today.getFullYear() + 10, y), ys = '', ms = '', i;
    for (i = 0; i < 12; i++) ms += '<option value="' + i + '"' + (i === m ? ' selected' : '') + '>' + MONTHS[i] + '</option>';
    for (i = yFrom; i <= yTo; i++) ys += '<option value="' + i + '"' + (i === y ? ' selected' : '') + '>' + i + '</option>';
    h += '<div class="ui-date__bar"><button type="button" class="ui-date__nav" data-dp="prev" aria-label="الشهر السابق">' + ic('m9 6 6 6-6 6', 16) + '</button>' +
      '<select class="ui-date__sel" data-dp="m" aria-label="الشهر">' + ms + '</select><select class="ui-date__sel ui-date__sel--year" data-dp="y" aria-label="السنة">' + ys + '</select>' +
      '<button type="button" class="ui-date__nav" data-dp="next" aria-label="الشهر التالي">' + ic('m15 6-6 6 6 6', 16) + '</button></div><div class="ui-date__week" aria-hidden="true">';
    DAYS.forEach(function (d) { h += '<span>' + d[0] + '</span>'; });
    h += '</div><div class="ui-date__grid" role="grid">';
    var lead = (new Date(y, m, 1).getDay() + 1) % 7, count = new Date(y, m + 1, 0).getDate();
    for (i = 0; i < lead; i++) h += '<span class="ui-date__cell is-blank" aria-hidden="true"></span>';
    for (i = 1; i <= count; i++) {
      var dt = new Date(y, m, i, 12), isSel = sel && same(dt, sel), isF = i === f.getDate();
      h += '<button type="button" class="ui-date__cell' + (isSel ? ' is-sel' : '') + (same(dt, today) ? ' is-today' : '') + '" data-d="' + i + '" tabindex="' + (isF ? 0 : -1) + '"' + (isSel ? ' aria-selected="true"' : '') + ' aria-label="' + i + ' ' + MONTHS[m] + ' ' + y + '">' + i + '</button>';
    }
    h += '</div><div class="ui-date__foot"><button type="button" class="ui-date__link" data-dp="today">اليوم</button><button type="button" class="ui-date__link ui-date__link--muted" data-dp="clear">مسح</button></div>';
    o.pop.innerHTML = h; place();
    if (focus !== false) { var c = o.pop.querySelector('.ui-date__cell[data-d="' + f.getDate() + '"]'); if (c) c.focus({ preventScroll: true }); }
  }
  function closeDp(back) {
    var o = P.open; if (!o) return; P.open = null; o.pop.remove(); o.btn.setAttribute('aria-expanded', 'false');
    document.removeEventListener('mousedown', onDown, true); window.removeEventListener('resize', place); window.removeEventListener('scroll', onScroll, true);
    if (back !== false) o.inp.focus({ preventScroll: true });
  }
  function onDown(e) { var o = P.open; if (o && !o.pop.contains(e.target) && !o.btn.contains(e.target) && e.target !== o.inp) closeDp(false); }
  function onScroll(e) { if (P.open && !P.open.pop.contains(e.target)) place(); }
  function pick(d) { var o = P.open; o.inp.value = fmt(d); closeDp(true); fire(o.inp); }
  function openDp(inp, btn) {
    if (inp.disabled || inp.readOnly) return;
    if (P.open) { var same_ = P.open.inp === inp; closeDp(false); if (same_) return; }
    var pop = document.createElement('div'); pop.className = 'ui-date__pop'; pop.setAttribute('role', 'dialog'); pop.setAttribute('aria-label', 'اختيار التاريخ'); pop.setAttribute('dir', 'rtl');
    pop.style.cssText = 'position:fixed;inset-inline-start:auto;z-index:2000;top:0;left:0';
    (inp.closest('.gk-root') || document.body).appendChild(pop);
    P.open = { inp: inp, btn: btn, pop: pop, f: parseVal(inp.value) || todayRiyadh() }; btn.setAttribute('aria-expanded', 'true');
    pop.addEventListener('click', function (e) {
      var t = e.target.closest('[data-d],[data-dp]'); if (!t || !P.open) return; var f = P.open.f;
      if (t.dataset.d) return pick(new Date(f.getFullYear(), f.getMonth(), +t.dataset.d, 12));
      var k = t.dataset.dp; if (k === 'prev' || k === 'next') { P.open.f = shiftMonths(f, k === 'prev' ? -1 : 1); render(false); var b = pop.querySelector('[data-dp="' + k + '"]'); if (b) b.focus(); }
      else if (k === 'today') pick(todayRiyadh()); else if (k === 'clear') { var i = P.open.inp; closeDp(true); i.value = ''; fire(i); }
    });
    pop.addEventListener('change', function (e) {
      var k = e.target.dataset.dp, f = P.open.f; if (k !== 'm' && k !== 'y') return;
      var n = new Date(k === 'y' ? +e.target.value : f.getFullYear(), k === 'm' ? +e.target.value : f.getMonth(), 1, 12); n.setDate(Math.min(f.getDate(), new Date(n.getFullYear(), n.getMonth() + 1, 0).getDate())); P.open.f = n; render(false); pop.querySelector('[data-dp="' + k + '"]').focus();
    });
    pop.addEventListener('keydown', function (e) {
      var o = P.open; if (!o) return; var k = e.key, t = e.target, f = o.f, n = null;
      if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); return closeDp(true); }
      if (k === 'Tab') { var fs = Array.prototype.filter.call(pop.querySelectorAll('button:not([tabindex="-1"]),select'), function (x) { return !x.classList.contains('is-blank'); }), i = fs.indexOf(t); if (i < 0) return; e.preventDefault(); fs[(i + (e.shiftKey ? -1 : 1) + fs.length) % fs.length].focus(); return; }
      if (!t.classList.contains('ui-date__cell')) { if (k === 'Enter' && t.tagName !== 'SELECT') { e.preventDefault(); e.stopPropagation(); t.click(); } return; }
      if (k === 'ArrowLeft') n = shiftDays(f, 1); else if (k === 'ArrowRight') n = shiftDays(f, -1); else if (k === 'ArrowDown') n = shiftDays(f, 7); else if (k === 'ArrowUp') n = shiftDays(f, -7);
      else if (k === 'PageDown') n = shiftMonths(f, e.shiftKey ? 12 : 1); else if (k === 'PageUp') n = shiftMonths(f, e.shiftKey ? -12 : -1);
      else if (k === 'Home') n = new Date(f.getFullYear(), f.getMonth(), 1, 12); else if (k === 'End') n = new Date(f.getFullYear(), f.getMonth() + 1, 0, 12);
      else if (k === 'Enter' || k === ' ') { e.preventDefault(); e.stopPropagation(); return pick(f); } else return;
      e.preventDefault(); e.stopPropagation(); o.f = n; render(true);
    });
    document.addEventListener('mousedown', onDown, true); window.addEventListener('resize', place); window.addEventListener('scroll', onScroll, true);
    render(true);
  }
  window.ghyUi = function (root) {
    (root || document).querySelectorAll('.ui-field__control > select.ui-input:not([data-sel-native])').forEach(function (sel) {
      var wrap = document.createElement('span'); wrap.className = 'ui-sel';
      var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'ui-input ui-sel__btn ease'; btn.setAttribute('data-sel-btn', ''); btn.dataset.for = sel.id;
      btn.innerHTML = '<span class="ui-sel__text"></span><span class="ui-sel__chev" aria-hidden="true">' + ic(CHEV, 16) + '</span>';
      sel.parentNode.insertBefore(wrap, sel); wrap.appendChild(sel); wrap.appendChild(btn);
      sel.classList.add('ui-sel__native'); sel.setAttribute('data-sel-native', ''); sel.tabIndex = -1;
      var lab = document.querySelector('label[for="' + sel.id + '"]'); if (lab) btn.setAttribute('aria-label', lab.textContent.trim());
      sync(sel, btn);
      sel.addEventListener('change', function () { sync(sel, btn); });
      btn.addEventListener('click', function () { try { sel.showPicker(); } catch (_) {} });
      btn.addEventListener('keydown', function (e) { // ↑↓ على القائمة تغيّر الخيار (arrow-nav.js)
        if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !e.ctrlKey && !e.altKey) { e.preventDefault(); e.stopPropagation(); var i = sel.selectedIndex + (e.key === 'ArrowDown' ? 1 : -1); if (i >= 0 && i < sel.options.length) { sel.selectedIndex = i; sel.dispatchEvent(new Event('change', { bubbles: true })); } }
      }, true);
    });
    (root || document).querySelectorAll('input.ui-input[data-date]:not(.ui-date__text)').forEach(function (inp) {
      var span = document.createElement('span'); span.className = 'ui-date ui-date--date';
      inp.parentNode.insertBefore(span, inp); span.appendChild(inp);
      inp.classList.add('ui-date__text'); inp.removeAttribute('style'); inp.setAttribute('dir', 'ltr'); inp.setAttribute('lang', 'en'); inp.placeholder = 'yyyy/mm/dd'; inp.maxLength = 10;
      var t = document.createElement('span'); t.className = 'ui-date__tools';
      t.innerHTML = '<button type="button" class="ui-date__btn" tabindex="-1" aria-label="فتح التقويم">' + ic(CAL, 16) + '</button><span class="ui-date__chev" aria-hidden="true">' + ic(CHEV, 15) + '</span>';
      span.appendChild(t);
      var cb = t.querySelector('.ui-date__btn'); cb.setAttribute('aria-haspopup', 'dialog'); cb.setAttribute('aria-expanded', 'false');
      cb.addEventListener('click', function () { openDp(inp, cb); });
      inp.addEventListener('keydown', function (e) { if (e.key === 'F4' || (e.altKey && e.key === 'ArrowDown')) { e.preventDefault(); e.stopPropagation(); openDp(inp, cb); } }, true);
    });
  };
  window.ghyUi();
})();

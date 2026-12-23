/*
 * منتقي التواريخ: يحسّن كل input[type=date] (ويُوسَّع للشهر والتاريخ+الوقت) بنافذة تقويم عربية RTL.
 * الحقل الأصلي يبقى مخفيًا بقيمته Y-m-d، والواجهة العامة: initDatePickers(root) و window.DatePickers.
 */
(function (global) {
  'use strict';

  var MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
  var DAYS_FULL = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت']; // الفهرس = Date.getDay()
  var DAYS_SHORT = ['أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'];
  var WEEK_START = 6; // السبت
  var SEL = 'input[type="date"]:not([data-datepicker="off"]), input[type="month"]:not([data-datepicker="off"]), input[type="datetime-local"]:not([data-datepicker="off"])';
  // أزواج «من/إلى» التي تُربط تلقائيًا بنافذة مدى واحدة (الاسم الأول ← الثاني)
  var PAIRS = { date_from: 'date_to', from: 'to', start_date: 'end_date', period_start: 'period_end', from_date: 'to_date' };
  // أصناف التخطيط التي تُنسخ من الحقل الأصلي إلى غلافه (عرض/هامش/تمدد داخل flex وgrid) حتى لا يتغير مكانه في الصفحة
  // (+ إخفاء/إظهار حسب الشاشة: hidden وsm:block وما شابه)
  var LAYOUT_CLASS = /^(?:[a-z0-9-]+:)*(?:-?m[trblxyse]?-|w-|min-w-|max-w-|flex-(?:1|auto|none|initial)$|grow|shrink|basis-|col-|row-|self-|justify-self-|order-|hidden$)|^(?:[a-z0-9-]+:)+(?:block|inline-block)$/;

  function svg(inner, size) {
    return '<svg viewBox="0 0 24 24" width="' + (size || 18) + '" height="' + (size || 18) + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + inner + '</svg>';
  }
  var ICON = {
    cal: svg('<rect x="3" y="4.5" width="18" height="16.5" rx="3.5"/><path d="M8 2.5v4M16 2.5v4M3 10h18"/>'),
    prev: svg('<path d="m9 6 6 6-6 6"/>'),   // في RTL السابق يشير لليمين
    next: svg('<path d="m15 6-6 6 6 6"/>'),
    down: svg('<path d="m6 9 6 6 6-6"/>', 14),
    alert: svg('<circle cx="12" cy="12" r="9"/><path d="M12 8v4.5M12 16h.01"/>', 14)
  };

  /* ---------- أدوات التاريخ (نصوص Y-m-d، المقارنة نصية آمنة) ---------- */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(y, m0, d) { return y + '-' + pad(m0 + 1) + '-' + pad(d); }
  function makeISO(y, mo, d) { // mo من 1 إلى 12
    if (y < 1000 || y > 9999 || mo < 1 || mo > 12 || d < 1) return null;
    if (d > new Date(y, mo, 0).getDate()) return null;
    return iso(y, mo - 1, d);
  }
  function parseISO(s) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
    if (!m || !makeISO(+m[1], +m[2], +m[3])) return null;
    return { y: +m[1], m: +m[2] - 1, d: +m[3] };
  }
  function validISO(s) { return parseISO(s) ? s : ''; }
  function toDate(s) { var p = parseISO(s); return new Date(p.y, p.m, p.d, 12); }
  function fromDate(dt) { return iso(dt.getFullYear(), dt.getMonth(), dt.getDate()); }
  function addDays(s, n) { var dt = toDate(s); dt.setDate(dt.getDate() + n); return fromDate(dt); }
  function addMonths(s, n) {
    var p = parseISO(s), t = new Date(p.y, p.m + n, 1, 12);
    var last = new Date(t.getFullYear(), t.getMonth() + 1, 0).getDate();
    return iso(t.getFullYear(), t.getMonth(), Math.min(p.d, last));
  }
  function startOfMonth(s) { return s.slice(0, 8) + '01'; }
  function endOfMonth(s) { var p = parseISO(s); return iso(p.y, p.m, new Date(p.y, p.m + 1, 0).getDate()); }
  function monthKey(s) { return s.slice(0, 7); }
  function weekdayOf(s) { return toDate(s).getDay(); }
  function colOf(s) { return (weekdayOf(s) - WEEK_START + 7) % 7; }
  // صيغة العرض المعتمدة: 2026/12/01 (القيمة المرسلة تبقى Y-m-d)
  function fmtLong(s) { var p = parseISO(s); return p.y + '/' + pad(p.m + 1) + '/' + pad(p.d); }
  // السنة المالية الحالية من السيرفر على <html data-dp-fiscal="2026-01-01|2026-12-31">
  function fiscalRange() {
    var raw = document.documentElement.getAttribute('data-dp-fiscal') || '', a = raw.split('|');
    return a.length === 2 && parseISO(a[0]) && parseISO(a[1]) && a[0] <= a[1] ? { from: a[0], to: a[1] } : null;
  }
  function fmtAria(s) { var p = parseISO(s); return DAYS_FULL[weekdayOf(s)] + ' ' + p.d + ' ' + MONTHS[p.m] + ' ' + p.y; }
  function todayISO() {
    var o = document.documentElement.getAttribute('data-dp-today');
    return o && parseISO(o) ? o : fromDate(new Date());
  }
  function clampISO(s, b) { if (b.min && s < b.min) s = b.min; if (b.max && s > b.max) s = b.max; return s; }

  function normDigits(str) {
    return str.replace(/[٠-٩]/g, function (c) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(c); })
              .replace(/[۰-۹]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c); });
  }
  // يقبل: Y-m-d  Y/m/d  d/m/Y  d-m-Y  d.m.Y  «5 ديسمبر 2026»، وأرقامًا عربية
  function nowTime() { var n = new Date(); return pad(n.getHours()) + ':' + pad(n.getMinutes()); }
  // kind: date | month | datetime. للشهر: Y/m أو m/Y أو «ديسمبر 2026»؛ للتاريخ والوقت: التاريخ ثم HH:mm (وتُقبل ص/م)
  function parseTyped(raw, kind) {
    var t = normDigits(String(raw || '')).replace(/[‎‏‪-‮]/g, '').trim();
    if (!t) return { empty: true };
    var m, y, mo, d, idx, time = '';
    if (kind === 'month') {
      if ((m = /^(\d{4})[-\/.](\d{1,2})$/.exec(t))) { y = +m[1]; mo = +m[2]; }
      else if ((m = /^(\d{1,2})[-\/.](\d{4})$/.exec(t))) { mo = +m[1]; y = +m[2]; }
      else if ((m = /^(\S+)\s+(\d{4})$/.exec(t)) && (idx = MONTHS.indexOf(m[1])) > -1) { mo = idx + 1; y = +m[2]; }
      else return { error: 'format' };
      var mv = makeISO(y, mo, 1);
      return mv ? { iso: mv } : { error: 'date' };
    }
    if (kind === 'datetime' && (m = /^(.*\S)\s+(\d{1,2}):(\d{2})\s*([apAP][mM]?|ص|م)?$/.exec(t))) {
      var hh = +m[2], mi = +m[3], ap = m[4] || '';
      if (/^(p|م)/i.test(ap) && hh < 12) hh += 12; else if (/^(a|ص)/i.test(ap) && hh === 12) hh = 0;
      if (hh > 23 || mi > 59) return { error: 'time' };
      time = pad(hh) + ':' + pad(mi); t = m[1];
    }
    if ((m = /^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/.exec(t))) { y = +m[1]; mo = +m[2]; d = +m[3]; }
    else if ((m = /^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/.exec(t))) { d = +m[1]; mo = +m[2]; y = +m[3]; }
    else if ((m = /^(\d{1,2})\s+(\S+)\s+(\d{4})$/.exec(t)) && (idx = MONTHS.indexOf(m[2])) > -1) { d = +m[1]; mo = idx + 1; y = +m[3]; }
    else return { error: 'format' };
    var v = makeISO(y, mo, d);
    return v ? { iso: v, time: time } : { error: 'date' };
  }
  function kindOf(input) { return input.type === 'month' ? 'month' : input.type === 'datetime-local' ? 'datetime' : 'date'; }

  /* ---------- حالة عامة ---------- */
  var uid = 0;
  var registry = new WeakMap();   // input -> FieldCtl
  var allCtls = [];
  var openPicker = null;
  var compactOverride = null;     // true/false من المعاينة، null = حسب العرض
  var popoverOK = typeof HTMLElement !== 'undefined' && typeof HTMLElement.prototype.showPopover === 'function';
  var mqCoarse = global.matchMedia ? global.matchMedia('(pointer: coarse)') : null;
  var valueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  function getRaw(el) { return valueDesc.get.call(el); }
  function setRaw(el, v) { valueDesc.set.call(el, v); }
  function isSheet() { return compactOverride !== null ? compactOverride : global.innerWidth <= 640; }
  function isTouch() { return isSheet() || !!(mqCoarse && mqCoarse.matches); }

  /* =====================================================================
     FieldCtl: غلاف الحقل الواحد (الشكل المعروض، الكتابة، التحقق، مزامنة القيمة)
     ===================================================================== */
  function FieldCtl(input) {
    var self = this;
    this.input = input;
    this.kind = kindOf(input);   // date | month | datetime
    this.uid = ++uid;
    this.picker = null;
    this.index = 0;
    this.dirty = false;   // نص مكتوب لم يُعتمد بعد
    this.bad = false;     // نص خاطئ معروض مع رسالة
    this.ptr = false;
    input.setAttribute('data-dp-ready', '1');

    var wrap = document.createElement('div'); wrap.className = 'dp-wrap is-' + this.kind;
    var cls = String(input.getAttribute('class') || '').split(/\s+/), sized = false;
    cls.forEach(function (k) {
      if (!k || !LAYOUT_CLASS.test(k)) return;
      wrap.classList.add(k);
      if (/(?:^|:)(?:w-|flex-(?:1|auto)$|grow|basis-|col-span-full)/.test(k)) sized = true;
    });
    if (!sized) wrap.classList.add('is-auto');   // الحقل الأصلي بلا عرض صريح: يبقى بعرضه الطبيعي لا بعرض الصف كله
    var field = document.createElement('div'); field.className = 'dp-field';
    var ico = document.createElement('span'); ico.className = 'dp-ico'; ico.setAttribute('aria-hidden', 'true'); ico.innerHTML = ICON.cal;
    var text = document.createElement('input');
    text.type = 'text'; text.className = 'dp-text'; text.autocomplete = 'off'; text.spellcheck = false; text.dir = 'rtl';
    text.setAttribute('role', 'combobox'); text.setAttribute('aria-haspopup', 'dialog'); text.setAttribute('aria-expanded', 'false');
    text.setAttribute('autocapitalize', 'off'); text.setAttribute('autocorrect', 'off');
    text.placeholder = input.getAttribute('data-dp-placeholder') || (this.kind === 'month' ? 'اختر الشهر' : this.kind === 'datetime' ? 'اختر التاريخ والوقت' : 'اختر التاريخ');
    var tag = document.createElement('span'); tag.className = 'dp-tag'; tag.setAttribute('aria-hidden', 'true');
    var err = document.createElement('p'); err.className = 'dp-err'; err.id = 'dp-err-' + this.uid; err.setAttribute('role', 'alert'); err.hidden = true;
    field.appendChild(ico); field.appendChild(text); field.appendChild(tag);
    // يطابق الحقل المعروض مقاس الحقل الأصلي وشكله (ارتفاع/خط/حشوة/استدارة) حتى لا يتغير الصف حوله: الحقول المدمجة تبقى مدمجة
    try {
      var cs = global.getComputedStyle(input), box = input.getBoundingClientRect();
      if (box.height >= 24 && box.height < 42 && !(mqCoarse && mqCoarse.matches)) field.style.minHeight = Math.round(box.height) + 'px';
      if (box.height > 0) {
        if (cs.fontSize) text.style.fontSize = cs.fontSize;
        if (cs.borderTopLeftRadius) field.style.borderRadius = cs.borderTopLeftRadius;
        if (cs.paddingLeft && parseFloat(cs.paddingLeft) < 14) { field.style.paddingLeft = cs.paddingLeft; field.style.paddingRight = cs.paddingRight; }
      }
    } catch (e) { /* القياس اختياري */ }
    // أيقونة تقويم خارجية مطلقة الموضع بجوار الحقل (ps-9 + <i data-lucide>): يكفي أيقونة المنتقي فنخفيها لتفادي أيقونتين متراكبتين
    [input.previousElementSibling, input.nextElementSibling].forEach(function (sib) {
      if (sib && /(?:^|\s)absolute(?:\s|$)/.test(String(sib.getAttribute('class') || '')) && (sib.matches('i[data-lucide]') || sib.tagName.toLowerCase() === 'svg')) sib.classList.add('hidden');
    });
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(field); wrap.appendChild(input); wrap.appendChild(err);
    input.classList.add('dp-native'); input.tabIndex = -1; input.setAttribute('aria-hidden', 'true');
    this.wrap = wrap; this.field = field; this.text = text; this.tag = tag; this.err = err;

    // اسم الحقل لقارئ الشاشة: من label المرتبط أو aria-label
    var ids = [], i, lb = input.labels ? Array.prototype.slice.call(input.labels) : [];
    var wl = input.closest('label'); if (wl && lb.indexOf(wl) < 0) lb.push(wl);
    for (i = 0; i < lb.length; i++) { if (!lb[i].id) lb[i].id = 'dp-lbl-' + this.uid + '-' + i; ids.push(lb[i].id); }
    if (ids.length) text.setAttribute('aria-labelledby', ids.join(' '));
    else text.setAttribute('aria-label', input.getAttribute('aria-label') || 'التاريخ');

    // .value البرمجي يحدّث الشكل المعروض
    Object.defineProperty(input, 'value', {
      configurable: true,
      get: function () { return getRaw(this); },
      set: function (v) { setRaw(this, v); self.bad = false; self.dirty = false; self.clearError(); self.refresh(); if (self.picker) self.picker.sync(); }
    });

    field.addEventListener('pointerdown', function () { self.ptr = true; setTimeout(function () { self.ptr = false; }, 400); });
    field.addEventListener('click', function (e) {
      if (self.locked()) return;
      var pk = self.picker, hitIcon = e.target.closest && e.target.closest('.dp-ico');
      if (pk.isOpen && !pk.inline && pk.active === self.index) { if (hitIcon) pk.close(true); }
      else pk.open(self.index);
      if (document.activeElement !== text) text.focus({ preventScroll: true });
    });
    text.addEventListener('focus', function () { if (!self.ptr && !isTouch() && !self.locked()) text.select(); });
    // حقل الكتابة زخرفي (بلا name): أحداثه لا تخرج منه حتى لا تُشغّل الحفظ التلقائي/عدّاد التغييرات عند كل حرف؛
    // الحدثان الحقيقيان input وchange يُطلقان من الحقل الأصلي عند اعتماد القيمة فقط
    text.addEventListener('input', function (e) { e.stopPropagation(); self.dirty = true; self.bad = false; self.clearError(); self.livePreview(); });
    text.addEventListener('change', function (e) { e.stopPropagation(); });
    text.addEventListener('blur', function (e) {
      var rt = e.relatedTarget;
      if (!(rt && self.picker && self.picker.popup.contains(rt))) self.commit();
      if (self.picker) self.picker.checkFocus();
    });
    text.addEventListener('keydown', function (e) { self.onKey(e); });
    input.addEventListener('focus', function () { if (document.activeElement === input) text.focus({ preventScroll: true }); });
    input.addEventListener('click', function () {   // نقرة على <label for=...> تصل للحقل الأصلي المخفي: افتح النافذة
      if (self.locked() || !self.picker) return;
      self.picker.open(self.index);
      text.focus({ preventScroll: true });
    });
    input.addEventListener('invalid', function (e) {
      e.preventDefault();
      var v = input.validity, msg;
      if (v.valueMissing) msg = 'هذا الحقل مطلوب، اختر تاريخًا.';
      else if (v.rangeUnderflow) msg = 'التاريخ أقل من الحد الأدنى المسموح (' + self.show(self.limit('min')) + ').';
      else if (v.rangeOverflow) msg = 'التاريخ أكبر من الحد الأقصى المسموح (' + self.show(self.limit('max')) + ').';
      else msg = input.validationMessage || 'التاريخ غير صحيح.';
      self.setError(msg, false);
      if (!FieldCtl.focusedInvalid) { FieldCtl.focusedInvalid = true; setTimeout(function () { FieldCtl.focusedInvalid = false; }, 0); text.focus({ preventScroll: false }); }
    });
    if (input.form) input.form.addEventListener('reset', function () {
      setTimeout(function () { self.dirty = false; self.bad = false; self.clearError(); self.refresh(); if (self.picker) self.picker.sync(); }, 0);
    });
    if (typeof MutationObserver !== 'undefined') {
      new MutationObserver(function () { self.refresh(); if (self.picker) self.picker.sync(); })
        .observe(input, { attributes: true, attributeFilter: ['min', 'max', 'disabled', 'readonly', 'required', 'class', 'style', 'hidden'] });
    }
  }
  FieldCtl.prototype.locked = function () { return this.input.disabled || this.input.readOnly; };
  // ----- قيمة الحقل الأصلي كتاريخ ISO (Y-m-d) بغض النظر عن نوعه: date | month (Y-m) | datetime-local (Y-m-dTH:i)
  FieldCtl.prototype.dateOf = function (v) {
    v = String(v || '');
    if (this.kind === 'month') return /^\d{4}-\d{2}$/.test(v) && parseISO(v + '-01') ? v + '-01' : '';
    return validISO(this.kind === 'datetime' ? v.slice(0, 10) : v);
  };
  FieldCtl.prototype.getDate = function () { return this.dateOf(getRaw(this.input)); };
  FieldCtl.prototype.getTime = function () {
    var m = this.kind === 'datetime' ? /^(\d{2}):(\d{2})/.exec(getRaw(this.input).slice(11)) : null;
    return m && +m[1] < 24 && +m[2] < 60 ? m[1] + ':' + m[2] : '';
  };
  FieldCtl.prototype.limit = function (which) {   // min | max كتاريخ ISO (الشهر: الأول/آخر يوم)
    var v = this.dateOf(this.input[which]);
    return v && this.kind === 'month' && which === 'max' ? endOfMonth(v) : v;
  };
  FieldCtl.prototype.compose = function (d, time) {
    if (!d) return '';
    if (this.kind === 'month') return d.slice(0, 7);
    if (this.kind === 'datetime') return d + 'T' + (time || this.getTime() || nowTime());
    return d;
  };
  FieldCtl.prototype.show = function (d) {   // نص العرض: 2026/12/01 | 2026/12 | 2026/12/01  14:30
    if (!d) return '';
    if (this.kind === 'month') return d.slice(0, 4) + '/' + d.slice(5, 7);
    var t = this.kind === 'datetime' ? this.getTime() : '';
    return fmtLong(d) + (t ? '  ' + t : '');
  };
  FieldCtl.prototype.refresh = function () {
    var input = this.input, t = this.text, v = this.getDate(), today = todayISO();
    if (!this.dirty && !this.bad) t.value = this.show(v);
    this.wrap.classList.toggle('is-filled', !!v);
    this.tag.textContent = v && this.kind !== 'month' ? (v === today ? 'اليوم' : DAYS_FULL[weekdayOf(v)]) : '';
    this.tag.classList.toggle('is-today', !!v && v === today);
    t.disabled = input.disabled;
    this.wrap.classList.toggle('is-disabled', input.disabled);
    this.wrap.classList.toggle('is-readonly', input.readOnly);
    t.readOnly = input.readOnly || isTouch();
    if (isTouch()) t.setAttribute('inputmode', 'none'); else t.removeAttribute('inputmode');
    t.setAttribute('aria-required', input.required ? 'true' : 'false');
    t.setAttribute('aria-readonly', input.readOnly ? 'true' : 'false');
    // الحقل الأصلي قد يُخفى/يُظهر برمجيًا (class hidden أو hidden أو display:none): الغلاف يتبعه
    this.wrap.classList.toggle('hidden', input.classList.contains('hidden'));
    this.wrap.hidden = input.hidden || input.style.display === 'none';
  };
  FieldCtl.prototype.setError = function (msg, custom) {
    this.wrap.classList.add('is-invalid');
    this.err.hidden = false;
    this.err.innerHTML = ICON.alert + '<span></span>';
    this.err.lastChild.textContent = msg;
    this.text.setAttribute('aria-invalid', 'true');
    this.text.setAttribute('aria-describedby', this.err.id);
    if (custom) { this.bad = true; this.input.setCustomValidity(msg); }
  };
  FieldCtl.prototype.clearError = function () {
    this.bad = false;
    this.wrap.classList.remove('is-invalid');
    this.err.hidden = true; this.err.textContent = '';
    this.text.removeAttribute('aria-invalid'); this.text.removeAttribute('aria-describedby');
    this.input.setCustomValidity('');
  };
  // v = تاريخ ISO (Y-m-d) أو ''، وtime = HH:mm للتاريخ+الوقت (يُحتفظ بالوقت الحالي إن لم يُمرَّر)
  FieldCtl.prototype.setValue = function (v, fire, time) {
    var old = getRaw(this.input);
    setRaw(this.input, this.compose(v, time));
    var changed = old !== getRaw(this.input);
    this.dirty = false; this.bad = false; this.clearError(); this.refresh();
    if (fire && changed) {
      this.input.dispatchEvent(new Event('input', { bubbles: true }));
      this.input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (this.picker) this.picker.sync();
  };
  FieldCtl.prototype.fail = function (msg) { this.dirty = false; this.setError(msg, true); };
  FieldCtl.prototype.commit = function () {
    if (!this.dirty) return;
    this.dirty = false;
    var r = parseTyped(this.text.value, this.kind);
    if (r.empty) { this.setValue('', true); if (this.input.required) this.setError('هذا الحقل مطلوب، اختر تاريخًا.', true); return; }
    if (r.error) {
      var hint = this.kind === 'month' ? '2026/12 أو 12/2026' : this.kind === 'datetime' ? '2026/12/25 14:30' : '2026/12/25 أو 25/12/2026';
      return this.fail(r.error === 'date' ? 'هذا التاريخ غير موجود في التقويم.' : r.error === 'time' ? 'الوقت غير صحيح، اكتبه هكذا: 14:30' : 'صيغة التاريخ غير مفهومة. اكتبه هكذا: ' + hint);
    }
    var v = r.iso, mn = this.limit('min'), mx = this.limit('max');
    if (mn && v < mn) return this.fail('التاريخ أقل من الحد الأدنى المسموح (' + this.show(mn) + ').');
    if (mx && v > mx) return this.fail('التاريخ أكبر من الحد الأقصى المسموح (' + this.show(mx) + ').');
    if (this.picker && this.picker.range) {
      var other = this.picker.ctls[1 - this.index].getDate();
      if (this.index === 1 && other && v < other) return this.fail('تاريخ النهاية أقل من تاريخ البداية.');
      if (this.index === 0 && other && v > other) return this.fail('تاريخ البداية أكبر من تاريخ النهاية.');
    }
    this.setValue(v, true, r.time);
  };
  FieldCtl.prototype.livePreview = function () {
    var pk = this.picker; if (!pk || !pk.isOpen) return;
    var r = parseTyped(this.text.value, this.kind);
    if (r.iso) pk.goTo(r.iso);
  };
  FieldCtl.prototype.onKey = function (e) {
    var pk = this.picker, k = e.key;
    if (this.locked()) return;
    if (k === 'ArrowDown' || k === 'F4') {
      e.preventDefault();
      if (!pk.isOpen || pk.active !== this.index) pk.open(this.index);
      pk.focusGrid();
      return;
    }
    if (k === 'Tab') {   // الخروج من الحقل: اعتمد المكتوب وأغلق النافذة ليذهب Tab للحقل التالي لا لأزرارها
      if (pk.isOpen && !pk.inline) { this.commit(); pk.close(false); }
      return;
    }
    if (k === 'Escape') {
      if (pk.isOpen && !pk.inline) { e.preventDefault(); e.stopPropagation(); this.dirty = false; this.clearError(); this.refresh(); pk.close(false); }
      else if (this.dirty || this.bad) { this.dirty = false; this.clearError(); this.refresh(); }
      return;
    }
    if (k === 'Enter') {
      var wasOpen = pk.isOpen && !pk.inline, changed = this.dirty;
      this.commit();
      if (wasOpen) { e.preventDefault(); pk.close(false); }
      else if (changed) e.preventDefault();
    }
  };

  /* =====================================================================
     Picker: النافذة (حقل واحد أو مدى من حقلين)
     ===================================================================== */
  function Picker(ctls, hostSel) {
    var self = this;
    this.ctls = ctls;
    ctls.forEach(function (c, i) { c.picker = self; c.index = i; });
    this.range = ctls.length > 1;
    this.id = 'dp-pop-' + (++uid);
    this.host = hostSel ? document.querySelector(hostSel) : null;
    this.inline = !!this.host;
    var first = ctls[0].input;
    this.forceSheet = this.inline && ctls.some(function (c) { return c.input.getAttribute('data-dp-sheet') === '1'; });
    this.kind = ctls[0].kind;
    this.baseView = this.kind === 'month' ? 'months' : 'days';   // الشهر: لا شبكة أيام، يبدأ من لوحة الأشهر
    this.view = first.getAttribute('data-dp-view') || this.baseView;
    this.isOpen = this.inline;
    this.active = 0; this.base = ''; this.focusISO = ''; this.viewYear = 0; this.yearStart = 0; this.pickPanel = 0;
    this.panels = 1; this.sheet = this.forceSheet; this.showPresets = false; this.pendingFocus = null;

    var el = document.createElement('div');
    el.className = 'dp-pop' + (this.inline ? ' is-inline' : '');
    el.id = this.id; el.dir = 'rtl';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-label', this.range ? 'اختيار المدى الزمني' : 'اختيار التاريخ');
    if (!this.inline) { if (popoverOK) el.setAttribute('popover', 'manual'); else el.hidden = true; }
    var inner = document.createElement('div'); inner.className = 'dp-inner'; el.appendChild(inner);
    this.popup = el; this.inner = inner;
    (this.inline ? this.host : ctls[ctls.length - 1].wrap).appendChild(el);
    ctls.forEach(function (c) { c.text.setAttribute('aria-controls', self.id); });

    el.addEventListener('click', function (e) { self.onClick(e); });
    el.addEventListener('keydown', function (e) { self.onKey(e); });
    el.addEventListener('change', function (e) { self.onChange(e); });
    el.addEventListener('mouseover', function (e) { var d = e.target.closest && e.target.closest('.dp-day'); if (d) self.preview(d.getAttribute('data-iso')); });
    el.addEventListener('mouseleave', function () { self.preview(''); });
    el.addEventListener('focusout', function () { self.checkFocus(); });

    if (this.inline) {
      this.layout(); this.seed(0); this.render();
      global.addEventListener('resize', function () {
        var was = self.panels; self.layout();
        if (was !== self.panels) { self.seed(self.active); self.render(); }
      });
    }
  }
  Picker.prototype.layout = function () {
    this.panels = this.range && !this.sheet && global.innerWidth >= 900 ? 2 : 1;
    this.showPresets = this.range && !this.ctls.some(function (c) { return c.input.getAttribute('data-dp-presets') === 'off'; });
  };
  Picker.prototype.val = function (i) { return this.ctls[i].getDate(); };
  Picker.prototype.bounds = function () {
    var min = '', max = '';
    this.ctls.forEach(function (c) {
      var a = c.limit('min'), b = c.limit('max');
      if (a && (!min || a > min)) min = a;
      if (b && (!max || b < max)) max = b;
    });
    return { min: min, max: max };
  };
  Picker.prototype.clearable = function () {
    return !this.ctls.some(function (c) { return c.input.required || c.input.getAttribute('data-dp-clearable') === 'false'; });
  };
  Picker.prototype.contains = function (t) {
    return this.popup.contains(t) || this.ctls.some(function (c) { return c.wrap.contains(t); });
  };
  Picker.prototype.sync = function () { if (this.isOpen) this.render(); };
  Picker.prototype.seed = function (i) {
    var s, b = this.bounds();
    if (!this.range) s = this.val(0);
    else s = i === 0 ? (this.val(0) || this.val(1)) : (this.val(1) || this.val(0));
    s = clampISO(s || todayISO(), b);
    this.focusISO = s;
    this.base = startOfMonth(s);
    this.viewYear = parseISO(s).y; this.yearStart = this.viewYear - 5; this.pickPanel = 0;
    if (this.range && i === 1 && this.val(1) && this.panels > 1) this.base = addMonths(startOfMonth(s), -(this.panels - 1));
  };
  Picker.prototype.markActive = function () {
    var self = this;
    this.ctls.forEach(function (c, k) { c.wrap.classList.toggle('is-open', self.isOpen && !self.inline && k === self.active); });
  };

  Picker.prototype.open = function (i) {
    var ctl = this.ctls[i];
    if (ctl.locked()) return;
    if (this.inline) { this.active = i; this.seed(i); this.render(); return; }
    if (openPicker && openPicker !== this) openPicker.close(false);
    var was = this.isOpen;
    this.active = i;
    this.sheet = isSheet();
    this.layout();
    this.view = this.baseView;
    this.seed(i);
    this.popup.classList.toggle('is-sheet', this.sheet);
    this.ctls.forEach(function (c) { c.text.setAttribute('aria-expanded', 'true'); });
    this.isOpen = true;
    this.markActive();
    this.render();
    if (!was) this.show();
    this.place();
  };
  Picker.prototype.show = function () {
    var p = this.popup;
    openPicker = this;
    if (popoverOK) { try { p.showPopover(); } catch (e) { /* مفتوحة مسبقًا */ } } else p.hidden = false;
    p.setAttribute('data-open', '1');
    this.bindGlobal();
  };
  Picker.prototype.close = function (refocus) {
    if (!this.isOpen || this.inline) return;
    var self = this, p = this.popup;
    this.ctls.forEach(function (c) { c.commit(); });
    this.isOpen = false;
    if (openPicker === this) openPicker = null;
    if (popoverOK) { try { p.hidePopover(); } catch (e) { /* مغلقة */ } } else p.hidden = true;
    p.removeAttribute('data-open');
    this.unbindGlobal();
    this.ctls.forEach(function (c) { c.wrap.classList.remove('is-open'); c.text.setAttribute('aria-expanded', 'false'); });
    if (refocus) this.ctls[this.active].text.focus({ preventScroll: true });
  };
  Picker.prototype.bindGlobal = function () {
    var self = this;
    this._down = function (e) { if (!self.sheet && !self.contains(e.target)) self.close(false); };
    this._click = function (e) {
      if (!self.sheet || self.contains(e.target)) return;
      e.preventDefault(); e.stopPropagation(); self.close(false);
    };
    this._rep = function () {
      if (!self.ctls[0].input.isConnected) { self.close(false); return; }
      self.place();
    };
    document.addEventListener('pointerdown', this._down, true);
    document.addEventListener('click', this._click, true);
    global.addEventListener('resize', this._rep);
    global.addEventListener('scroll', this._rep, true);
  };
  Picker.prototype.unbindGlobal = function () {
    document.removeEventListener('pointerdown', this._down, true);
    document.removeEventListener('click', this._click, true);
    global.removeEventListener('resize', this._rep);
    global.removeEventListener('scroll', this._rep, true);
  };
  Picker.prototype.checkFocus = function () {
    var self = this;
    if (this.inline) return;
    setTimeout(function () {
      if (!self.isOpen) return;
      var a = document.activeElement;
      if (!a || a === document.body) return;
      if (!self.contains(a)) self.close(false);
    }, 0);
  };
  Picker.prototype.place = function () {
    if (this.inline || !this.isOpen) return;
    var p = this.popup;
    if (this.sheet) { p.style.top = ''; p.style.left = ''; p.removeAttribute('data-placement'); return; }
    var anchor = (this.range ? this.ctls[0] : this.ctls[this.active]).field.getBoundingClientRect();
    p.style.top = '0px'; p.style.left = '0px';
    var r = p.getBoundingClientRect();
    var vw = document.documentElement.clientWidth, vh = global.innerHeight, gap = 6, mg = 8;
    var below = vh - anchor.bottom - mg, above = anchor.top - mg;
    var flip = r.height + gap > below && above > below;
    var top = flip ? anchor.top - gap - r.height : anchor.bottom + gap;
    top = Math.max(mg, Math.min(top, vh - r.height - mg));
    var left = anchor.right - r.width;               // محاذاة الحافة اليمنى (بداية الاتجاه RTL)
    left = Math.max(mg, Math.min(left, vw - r.width - mg));
    p.style.top = top + 'px'; p.style.left = left + 'px';
    p.setAttribute('data-placement', flip ? 'top' : 'bottom');
  };

  /* ---------- الاختيار ---------- */
  // التاريخ+الوقت: اختيار اليوم لا يغلق النافذة لأن الوقت يُختار بعده (الإغلاق بزر «تم» أو بالنقر خارجها)
  Picker.prototype.afterPick = function () { if (this.inline || this.kind === 'datetime') this.render(); else this.close(true); };
  Picker.prototype.pickDay = function (s) {
    var b = this.bounds();
    if ((b.min && s < b.min) || (b.max && s > b.max)) return;
    this.focusISO = s; this.showMonthOf(s);
    if (!this.range) { this.ctls[0].setValue(s, true); this.afterPick(); return; }
    var f = this.val(0), t = this.val(1);
    if (this.active === 0) {
      this.ctls[0].setValue(s, true);
      if (t && t < s) this.ctls[1].setValue('', true);
      this.active = 1; this.markActive(); this.render();
    } else if (f && s < f) {
      this.ctls[0].setValue(s, true); this.ctls[1].setValue('', true); this.render();
    } else {
      this.ctls[1].setValue(s, true);
      if (!f) { this.active = 0; this.markActive(); this.render(); } else this.afterPick();
    }
  };
  Picker.prototype.presets = function (ctx) {
    var T = todayISO(), tp = parseISO(T), y = tp.y, lm = addMonths(T, -1);
    var q0 = Math.floor(tp.m / 3) * 3, qs = iso(y, q0, 1), qe = endOfMonth(iso(y, q0 + 2, 1));
    var pq = addMonths(qs, -3), fy = fiscalRange(), yFrom = y + '-01-01', yTo = y + '-12-31';
    var list = [
      { id: 'today', label: 'اليوم', from: T, to: T },
      { id: 'yesterday', label: 'أمس', from: addDays(T, -1), to: addDays(T, -1) },
      { id: '7', label: 'آخر 7 أيام', from: addDays(T, -6), to: T },
      { id: '30', label: 'آخر 30 يومًا', from: addDays(T, -29), to: T },
      { id: 'month', label: 'هذا الشهر', from: startOfMonth(T), to: endOfMonth(T) },
      { id: 'lastmonth', label: 'الشهر الماضي', from: startOfMonth(lm), to: endOfMonth(lm) },
      { id: 'quarter', label: 'هذا الربع', from: qs, to: qe },
      { id: 'lastquarter', label: 'الربع الماضي', from: pq, to: endOfMonth(addMonths(pq, 2)) }
    ];
    // «السنة المالية» من إعدادات المساحة؛ وإن طابقت السنة الميلادية تحلّ محل «هذه السنة» بلا تكرار
    if (fy) list.push({ id: 'fiscal', label: 'السنة المالية', from: fy.from, to: fy.to });
    if (!fy || fy.from !== yFrom || fy.to !== yTo) list.push({ id: 'year', label: 'هذه السنة', from: yFrom, to: yTo });
    list.push({ id: 'lastyear', label: 'السنة الماضية', from: (y - 1) + '-01-01', to: (y - 1) + '-12-31' });
    list.forEach(function (p) {
      if (ctx.min && p.from < ctx.min) p.from = ctx.min;
      if (ctx.max && p.to > ctx.max) p.to = ctx.max;
      p.dis = p.from > p.to;
    });
    return list;
  };
  Picker.prototype.applyPreset = function (id) {
    var p = this.presets(this.bounds()).filter(function (x) { return x.id === id; })[0];
    if (!p || p.dis) return;
    this.ctls[0].setValue(p.from, true);
    this.ctls[1].setValue(p.to, true);
    this.active = 1;
    if (this.inline) { this.focusISO = p.from; this.base = startOfMonth(p.from); this.render(); } else this.close(true);
  };
  Picker.prototype.clearAll = function () {
    this.ctls.forEach(function (c) { c.setValue('', true); });
    this.active = 0;
    if (this.inline) { this.markActive(); this.render(); } else this.close(true);
  };

  /* ---------- التنقل ---------- */
  Picker.prototype.showMonthOf = function (target) {
    var key = monthKey(target), baseKey = monthKey(this.base), lastKey = monthKey(addMonths(this.base, this.panels - 1));
    if (key < baseKey) this.base = startOfMonth(target);
    else if (key > lastKey) this.base = addMonths(startOfMonth(target), -(this.panels - 1));
  };
  Picker.prototype.goTo = function (s) {
    s = clampISO(s, this.bounds());
    this.focusISO = s; this.view = this.baseView; this.viewYear = parseISO(s).y; this.showMonthOf(s); this.render();
  };
  Picker.prototype.moveFocus = function (target) {
    target = clampISO(target, this.bounds());
    this.focusISO = target; this.showMonthOf(target);
    this.pendingFocus = '.dp-day[data-iso="' + target + '"]';
    this.render();
  };
  Picker.prototype.focusGrid = function () {
    if (this.view !== this.baseView) this.view = this.baseView;
    this.pendingFocus = this.baseView === 'days' ? '.dp-day[tabindex="0"]' : '.dp-pick.is-sel,.dp-pick.is-cur';
    this.render();
  };
  Picker.prototype.shift = function (n) {
    if (this.view === 'days') {
      this.base = addMonths(this.base, n);
      this.focusISO = clampISO(addMonths(this.focusISO, n), this.bounds());
    } else if (this.view === 'months') {
      this.viewYear += n;
    } else {
      this.yearStart += 12 * n;
    }
    this.render();
  };
  Picker.prototype.pickMonth = function (m) {
    var b = this.bounds();
    var target = clampISO(iso(this.viewYear, m, 1), b);
    if (this.kind === 'month') {   // حقل شهر: الاختيار نهائي ويغلق النافذة
      this.focusISO = target; this.ctls[0].setValue(target, true); this.afterPick(); return;
    }
    this.base = addMonths(startOfMonth(target), -this.pickPanel);
    this.focusISO = target; this.view = 'days';
    this.pendingFocus = '.dp-title[data-act="months"]';
    this.render();
  };
  Picker.prototype.pickYear = function (y) {
    if (this.kind === 'month') {   // حقل شهر: بعد السنة نرجع للأشهر لا للأيام
      this.viewYear = y; this.view = 'months'; this.pendingFocus = '.dp-title[data-act="years"]'; this.render(); return;
    }
    var b = this.bounds(), cur = parseISO(this.base);
    var target = clampISO(iso(y, cur.m, 1), b);
    this.base = startOfMonth(target); this.focusISO = target; this.view = 'days';
    this.pendingFocus = '.dp-title[data-act="years"]';
    this.render();
  };
  Picker.prototype.preview = function (h) {
    if (!this.range) return;
    var f = this.val(0), t = this.val(1), a = '', b = '';
    if (h) {
      if (this.active === 1 && f && !t && h > f) { a = f; b = h; }
      else if (this.active === 0 && t && !f && h < t) { a = h; b = t; }
    }
    Array.prototype.forEach.call(this.popup.querySelectorAll('.dp-day'), function (btn) {
      var s = btn.getAttribute('data-iso');
      btn.parentNode.classList.toggle('in-preview', !!a && s > a && s < b);
    });
  };

  /* ---------- الأحداث داخل النافذة ---------- */
  Picker.prototype.onClick = function (e) {
    var t = e.target.closest ? e.target.closest('[data-act],[data-iso]') : null;
    if (!t || !this.popup.contains(t) || t.disabled) return;
    var act = t.getAttribute('data-act'), b = this.bounds();
    if (!act) { this.pickDay(t.getAttribute('data-iso')); return; }
    switch (act) {
      case 'prev': this.shift(-1); break;
      case 'next': this.shift(1); break;
      case 'months':
        this.pickPanel = +t.getAttribute('data-k') || 0;
        this.viewYear = parseISO(addMonths(this.base, this.pickPanel)).y;
        this.view = 'months'; this.pendingFocus = '.dp-title[data-act="years"]'; this.render(); break;
      case 'years':
        if (this.view === 'days') { this.pickPanel = +t.getAttribute('data-k') || 0; this.viewYear = parseISO(addMonths(this.base, this.pickPanel)).y; }
        this.yearStart = this.viewYear - 5;
        this.view = 'years'; this.pendingFocus = '.dp-pick.is-sel,.dp-pick.is-cur'; this.render(); break;
      case 'pm': this.pickMonth(+t.getAttribute('data-m')); break;
      case 'py': this.pickYear(+t.getAttribute('data-y')); break;
      case 'today': this.pickDay(clampISO(todayISO(), b)); break;
      case 'now': this.ctls[0].setValue(clampISO(todayISO(), b), true, nowTime()); this.render(); break;
      case 'clear': this.clearAll(); break;
      case 'close': this.close(true); break;
      case 'preset': this.applyPreset(t.getAttribute('data-p')); break;
      case 'seg':
        this.active = +t.getAttribute('data-i'); this.markActive();
        var v = this.val(this.active); if (v) this.goTo(v); else this.render();
        break;
    }
  };
  Picker.prototype.onKey = function (e) {
    var k = e.key;
    if (k === 'Escape') {
      if (this.inline) return;
      e.preventDefault(); e.stopPropagation();
      if (this.view !== this.baseView) { this.view = this.baseView; this.pendingFocus = this.baseView === 'days' ? '.dp-day[tabindex="0"]' : '.dp-pick.is-sel,.dp-pick.is-cur'; this.render(); }
      else this.close(true);
      return;
    }
    var d = e.target.closest ? e.target.closest('.dp-day') : null;
    if (!d) return;
    var s = d.getAttribute('data-iso'), c = colOf(s), next = null;
    switch (k) {
      case 'ArrowLeft': next = addDays(s, 1); break;     // RTL: اليسار = الأمام
      case 'ArrowRight': next = addDays(s, -1); break;
      case 'ArrowDown': next = addDays(s, 7); break;
      case 'ArrowUp': next = addDays(s, -7); break;
      case 'Home': next = addDays(s, -c); break;
      case 'End': next = addDays(s, 6 - c); break;
      case 'PageUp': next = addMonths(s, e.shiftKey ? -12 : -1); break;
      case 'PageDown': next = addMonths(s, e.shiftKey ? 12 : 1); break;
      default: return;
    }
    e.preventDefault();
    this.moveFocus(next);
  };

  /* ---------- الرسم ---------- */
  Picker.prototype.focusKey = function () {
    var a = document.activeElement;
    if (!a || a === document.body || !this.popup.contains(a) || !a.attributes) return '';
    var sel = '', i, n;
    for (i = 0; i < a.attributes.length; i++) {
      n = a.attributes[i].name;
      if (n.indexOf('data-') === 0 && n !== 'data-open') sel += '[' + n + '="' + a.attributes[i].value + '"]';
    }
    return sel;
  };
  Picker.prototype.ensureVisibleFocus = function () {
    var keys = [], i;
    this.focusISO = clampISO(this.focusISO, this.bounds());
    for (i = 0; i < this.panels; i++) keys.push(monthKey(addMonths(this.base, i)));
    if (keys.indexOf(monthKey(this.focusISO)) < 0) this.focusISO = clampISO(startOfMonth(this.base), this.bounds());
  };
  Picker.prototype.render = function () {
    var st = this.scroller ? this.scroller.scrollTop : 0;
    var fk = this.pendingFocus || this.focusKey(), had = !!this.pendingFocus || (this.popup.contains(document.activeElement) && document.activeElement !== document.body);
    this.pendingFocus = null;
    this.ensureVisibleFocus();
    var b = this.bounds();
    var ctx = {
      min: b.min, max: b.max, today: todayISO(),
      sel: this.range ? '' : this.val(0),
      from: this.range ? this.val(0) : '', to: this.range ? this.val(1) : ''
    };
    var wide = this.range && this.showPresets && this.panels === 2;
    var chips = this.range && this.showPresets && !wide;
    var h = '';
    if (this.sheet) h += '<div class="dp-grab" aria-hidden="true"></div>';
    h += '<div class="dp-scroll">';
    if (this.range) h += this.rangeBar(ctx);
    if (chips) h += this.presetsHTML(ctx, true);
    h += '<div class="dp-body">';
    if (wide) h += this.presetsHTML(ctx, false);
    h += '<div class="dp-main">';
    h += this.view === 'days' ? this.daysHTML(ctx) : this.view === 'months' ? this.monthsHTML(ctx) : this.yearsHTML(ctx);
    h += '</div></div>' + (this.kind === 'datetime' ? this.timeHTML() : '') + '</div>' + this.footHTML(ctx);
    this.popup.classList.toggle('is-sheet', this.sheet);
    this.popup.classList.toggle('is-wide', this.panels === 2);
    this.popup.classList.toggle('has-side', wide);
    this.inner.innerHTML = h;
    this.scroller = this.inner.querySelector('.dp-scroll');
    if (st && this.scroller) this.scroller.scrollTop = st;
    if (had) {
      var el = fk ? this.popup.querySelector(fk) : null;
      if (!el || el.disabled) el = this.popup.querySelector('.dp-day[tabindex="0"]');
      if (el) el.focus({ preventScroll: true });
    }
    if (this.isOpen && !this.inline) this.place();
  };
  function navBtn(act, label, on) {
    return '<button type="button" class="dp-nav" data-act="' + act + '" aria-label="' + label + '"' + (on ? '' : ' disabled') + '>' + (act === 'prev' ? ICON.prev : ICON.next) + '</button>';
  }
  Picker.prototype.rangeBar = function (ctx) {
    var self = this, segs = [['من', ctx.from], ['إلى', ctx.to]];
    return '<div class="dp-rangebar" role="group" aria-label="طرفا المدى">' + segs.map(function (s, i) {
      return '<button type="button" class="dp-rseg' + (self.active === i ? ' is-active' : '') + '" data-act="seg" data-i="' + i + '" aria-pressed="' + (self.active === i) + '"><span class="dp-rlbl">' +
        s[0] + '</span><span class="dp-rval">' + (s[1] ? fmtLong(s[1]) : 'اختر التاريخ') + '</span></button>';
    }).join('') + '</div>';
  };
  Picker.prototype.presetsHTML = function (ctx, chips) {
    var h = '<div class="dp-presets' + (chips ? ' is-chips' : '') + '" role="group" aria-label="اختصارات المدى">';
    this.presets(ctx).forEach(function (p) {
      h += '<button type="button" class="dp-preset' + (p.from === ctx.from && p.to === ctx.to ? ' is-active' : '') + '" data-act="preset" data-p="' + p.id + '"' + (p.dis ? ' disabled' : '') + '>' + p.label + '</button>';
    });
    return h + '</div>';
  };
  Picker.prototype.footHTML = function (ctx) {
    var h = '', dis = (ctx.min && ctx.today < ctx.min) || (ctx.max && ctx.today > ctx.max) ? ' disabled' : '';
    if (!this.range) {
      var act = this.kind === 'datetime' ? 'now' : 'today', lbl = this.kind === 'datetime' ? 'الآن' : this.kind === 'month' ? 'هذا الشهر' : 'اليوم';
      h += '<button type="button" class="dp-btn is-brand" data-act="' + act + '"' + dis + '>' + lbl + '</button>';
    }
    if (this.clearable()) h += '<button type="button" class="dp-btn is-quiet" data-act="clear">' + (this.range ? 'مسح المدى' : 'مسح') + '</button>';
    if (!this.inline || this.forceSheet) h += '<span class="dp-spacer"></span><button type="button" class="dp-btn" data-act="close">' + (this.kind === 'datetime' ? 'تم' : 'إغلاق') + '</button>';
    return h ? '<div class="dp-foot">' + h + '</div>' : '';
  };
  // صف الوقت (للتاريخ+الوقت فقط): ساعة 00–23 ودقيقة 00–59، والقيمة تُحفظ HH:mm
  Picker.prototype.timeHTML = function () {
    var t = this.ctls[0].getTime(), hh = t ? +t.slice(0, 2) : -1, mm = t ? +t.slice(3, 5) : -1, i;
    function sel(act, n, cur, label) {
      var o = '<select class="dp-sel" data-act="' + act + '" aria-label="' + label + '">' + (cur < 0 ? '<option value="" selected>--</option>' : '');
      for (i = 0; i < n; i++) o += '<option value="' + i + '"' + (i === cur ? ' selected' : '') + '>' + pad(i) + '</option>';
      return o + '</select>';
    }
    return '<div class="dp-time" role="group" aria-label="الوقت"><span class="dp-time-l">الوقت</span>' +
      '<div class="dp-time-f" dir="ltr">' + sel('hh', 24, hh, 'الساعة') + '<span class="dp-time-c" aria-hidden="true">:</span>' + sel('mm', 60, mm, 'الدقيقة') + '</div></div>';
  };
  Picker.prototype.onChange = function (e) {
    var t = e.target, act = t && t.getAttribute ? t.getAttribute('data-act') : '';
    if (act !== 'hh' && act !== 'mm') return;
    var hs = this.popup.querySelector('[data-act="hh"]'), ms = this.popup.querySelector('[data-act="mm"]');
    var hh = hs && hs.value !== '' ? +hs.value : 0, mm = ms && ms.value !== '' ? +ms.value : 0;
    var ctl = this.ctls[0], d = ctl.getDate() || clampISO(todayISO(), this.bounds());
    ctl.setValue(d, true, pad(hh) + ':' + pad(mm));
    this.render();
  };
  Picker.prototype.daysHTML = function (ctx) {
    var h = '<div class="dp-panels">';
    for (var k = 0; k < this.panels; k++) h += this.monthHTML(k, ctx);
    return h + '</div>';
  };
  Picker.prototype.monthHTML = function (k, ctx) {
    var first = addMonths(this.base, k), p = parseISO(first), title = MONTHS[p.m] + ' ' + p.y;
    var canPrev = !ctx.min || endOfMonth(addMonths(this.base, -1)) >= ctx.min;
    var canNext = !ctx.max || startOfMonth(addMonths(this.base, this.panels)) <= ctx.max;
    var h = '<div class="dp-month"><div class="dp-head">';
    h += k === 0 ? navBtn('prev', 'الشهر السابق', canPrev) : '<span class="dp-nav-ph"></span>';
    h += '<div class="dp-titles"><button type="button" class="dp-title" data-act="months" data-k="' + k + '" aria-label="اختيار الشهر، الحالي ' + MONTHS[p.m] + '">' + MONTHS[p.m] + ICON.down + '</button>' +
         '<button type="button" class="dp-title" data-act="years" data-k="' + k + '" aria-label="اختيار السنة، الحالية ' + p.y + '">' + p.y + ICON.down + '</button></div>';
    h += k === this.panels - 1 ? navBtn('next', 'الشهر التالي', canNext) : '<span class="dp-nav-ph"></span>';
    h += '</div>';
    if (k === 0) h += '<span class="dp-sr" aria-live="polite">' + title + '</span>';
    h += '<div class="dp-grid" role="grid" aria-label="' + title + '"><div class="dp-row" role="row">';
    var c, r, wd;
    for (c = 0; c < 7; c++) {
      wd = (c + WEEK_START) % 7;
      h += '<div class="dp-dowc' + (wd === 5 || wd === 6 ? ' is-wk' : '') + '" role="columnheader" aria-label="' + DAYS_FULL[wd] + '">' + DAYS_SHORT[wd] + '</div>';
    }
    h += '</div>';
    var start = addDays(first, -colOf(first)), mk = monthKey(first), s;
    for (r = 0; r < 6; r++) {
      h += '<div class="dp-row" role="row">';
      for (c = 0; c < 7; c++) { s = addDays(start, r * 7 + c); h += this.cellHTML(s, c, mk, ctx); }
      h += '</div>';
    }
    return h + '</div></div>';
  };
  Picker.prototype.cellHTML = function (s, c, mk, ctx) {
    var inMonth = monthKey(s) === mk;
    if (!inMonth && this.panels > 1) return '<div class="dp-cell" role="gridcell" aria-hidden="true"></div>';
    var dis = (ctx.min && s < ctx.min) || (ctx.max && s > ctx.max);
    var wd = (c + WEEK_START) % 7, wk = wd === 5 || wd === 6;
    var cell = 'dp-cell' + (inMonth ? '' : ' is-out'), sel = false;
    if (this.range) {
      var f = ctx.from, t = ctx.to;
      sel = s === f || s === t;
      if (f && t && f < t) {
        if (s > f && s < t) cell += ' in-range';
        if (s === f) cell += ' rs';
        if (s === t) cell += ' re';
      }
    } else sel = s === ctx.sel;
    var cls = 'dp-day' + (wk ? ' is-wk' : '') + (s === ctx.today ? ' is-today' : '') + (sel ? ' is-sel' : '');
    var label = fmtAria(s) + (s === ctx.today ? '، اليوم' : '') + (dis ? '، غير متاح' : '');
    return '<div class="' + cell + '" role="gridcell"' + (sel ? ' aria-selected="true"' : '') + (dis ? ' aria-disabled="true"' : '') + '>' +
      '<button type="button" class="' + cls + '" data-iso="' + s + '" tabindex="' + (inMonth && s === this.focusISO ? 0 : -1) + '"' + (dis ? ' disabled' : '') +
      ' aria-label="' + label + '"' + (s === ctx.today ? ' aria-current="date"' : '') + '>' + parseISO(s).d + '</button></div>';
  };
  Picker.prototype.monthsHTML = function (ctx) {
    var y = this.viewYear, today = parseISO(ctx.today), v = this.range ? this.val(this.active) : ctx.sel, sp = v ? parseISO(v) : null;
    var canPrev = !ctx.min || iso(y - 1, 11, 31) >= ctx.min, canNext = !ctx.max || iso(y + 1, 0, 1) <= ctx.max;
    var h = '<div class="dp-sub"><div class="dp-head">' + navBtn('prev', 'السنة السابقة', canPrev) +
      '<div class="dp-titles"><button type="button" class="dp-title" data-act="years" aria-label="اختيار السنة، الحالية ' + y + '">' + y + ICON.down + '</button></div>' +
      navBtn('next', 'السنة التالية', canNext) + '</div><div class="dp-pickgrid" role="group" aria-label="الأشهر">';
    for (var m = 0; m < 12; m++) {
      var dis = (ctx.min && endOfMonth(iso(y, m, 1)) < ctx.min) || (ctx.max && iso(y, m, 1) > ctx.max);
      var cur = today.y === y && today.m === m, on = sp && sp.y === y && sp.m === m;
      h += '<button type="button" class="dp-pick' + (on ? ' is-sel' : '') + (cur && !on ? ' is-cur' : '') + '" data-act="pm" data-m="' + m + '"' + (dis ? ' disabled' : '') + '>' + MONTHS[m] + '</button>';
    }
    return h + '</div></div>';
  };
  Picker.prototype.yearsHTML = function (ctx) {
    var y0 = this.yearStart, today = parseISO(ctx.today), v = this.range ? this.val(this.active) : ctx.sel, sp = v ? parseISO(v) : null;
    var canPrev = !ctx.min || iso(y0 - 1, 11, 31) >= ctx.min, canNext = !ctx.max || iso(y0 + 12, 0, 1) <= ctx.max;
    var h = '<div class="dp-sub"><div class="dp-head">' + navBtn('prev', '12 سنة سابقة', canPrev) +
      '<div class="dp-titles"><span class="dp-title">' + y0 + ' – ' + (y0 + 11) + '</span></div>' +
      navBtn('next', '12 سنة لاحقة', canNext) + '</div><div class="dp-pickgrid" role="group" aria-label="السنوات">';
    for (var i = 0; i < 12; i++) {
      var y = y0 + i, dis = (ctx.min && iso(y, 11, 31) < ctx.min) || (ctx.max && iso(y, 0, 1) > ctx.max);
      var cur = today.y === y, on = sp && sp.y === y;
      h += '<button type="button" class="dp-pick' + (on ? ' is-sel' : '') + (cur && !on ? ' is-cur' : '') + '" data-act="py" data-y="' + y + '"' + (dis ? ' disabled' : '') + '>' + y + '</button>';
    }
    return h + '</div></div>';
  };

  /* =====================================================================
     التهيئة والمراقبة
     ===================================================================== */
  function unwrapStale(input) {   // حقل منسوخ بـ cloneNode من حقل محسَّن سابقًا
    var wrap = input.closest('.dp-wrap');
    if (wrap && wrap.parentNode) { wrap.parentNode.insertBefore(input, wrap); wrap.parentNode.removeChild(wrap); }
    input.removeAttribute('data-dp-ready'); input.removeAttribute('aria-hidden'); input.classList.remove('dp-native');
  }
  function initList(inputs) {
    var fresh = [];
    inputs.forEach(function (input) {
      if (registry.has(input) || !input.parentNode) return;
      if (input.hasAttribute('data-dp-ready')) unwrapStale(input);
      var c = new FieldCtl(input);
      registry.set(input, c); allCtls.push(c); fresh.push(c);
    });
    var done = [];
    fresh.forEach(function (c) {
      if (done.indexOf(c) > -1) return;
      var name = c.input.getAttribute('data-dp-range'), group = [c];
      if (!name) {   // ربط تلقائي لأزواج «من/إلى» المعروفة داخل نفس النموذج (يُعطَّل بـ data-dp-range="off")
        var mate = PAIRS[c.input.name], scopeA = c.input.form || document;
        var other = mate ? scopeA.querySelector('input[type="date"][name="' + mate + '"]') : null, oc = other ? registry.get(other) : null;
        if (oc && !oc.picker && done.indexOf(oc) < 0 && other.getAttribute('data-dp-range') !== 'off') group = [c, oc];
      }
      if (name && name !== 'off') {
        var scope = c.input.form || c.input.closest('[data-dp-scope]') || document;
        var mates = Array.prototype.filter.call(scope.querySelectorAll('input[type="date"][data-dp-range]'), function (el) {
          var k = registry.get(el); return el.getAttribute('data-dp-range') === name && k && !k.picker;
        });
        var rank = function (el) { var r = el.getAttribute('data-dp-role'); return r === 'from' ? 0 : r === 'to' ? 1 : 0; };
        mates.sort(function (a, b) { return rank(a) - rank(b); });
        if (mates.length >= 2) group = [registry.get(mates[0]), registry.get(mates[1])];
      }
      group.forEach(function (x) { done.push(x); });
      var host = '';
      group.forEach(function (x) { host = host || x.input.getAttribute('data-dp-inline') || ''; });
      new Picker(group, host);
    });
    fresh.forEach(function (c) { c.refresh(); });
    return fresh.length;
  }
  function collect(node, out) {
    if (node.nodeType !== 1 || (node.closest && node.closest('.dp-pop'))) return;
    if (node.matches && node.matches(SEL)) out.push(node);
    if (node.querySelectorAll) Array.prototype.forEach.call(node.querySelectorAll(SEL), function (el) { out.push(el); });
  }
  var observed = [];
  function observe(root) {
    var node = root === document ? document.documentElement : root;
    if (!node || observed.indexOf(node) > -1 || typeof MutationObserver === 'undefined') return;
    observed.push(node);
    new MutationObserver(function (muts) {
      var found = [];
      muts.forEach(function (m) { Array.prototype.forEach.call(m.addedNodes, function (n) { collect(n, found); }); });
      if (found.length) initList(found);
    }).observe(node, { childList: true, subtree: true });
  }
  function initDatePickers(root) {
    root = root || document;
    var list = [];
    collect(root.nodeType === 9 ? root.documentElement : root, list);
    var n = initList(list);
    observe(root);
    return n;
  }

  function refreshAll() {
    allCtls = allCtls.filter(function (c) { return c.input.isConnected; });
    allCtls.forEach(function (c) { c.refresh(); });
  }
  if (global.matchMedia) {
    var mqW = global.matchMedia('(max-width: 640px)');
    if (mqW.addEventListener) mqW.addEventListener('change', refreshAll);
  }
  // رجوع/تقدّم المتصفح قد يعيد قيم الحقول الأصلية بعد التهيئة بلا أي حدث: اعرضها من جديد
  global.addEventListener('pageshow', refreshAll);
  global.addEventListener('load', refreshAll);

  global.initDatePickers = initDatePickers;
  global.DatePickers = {
    init: initDatePickers,
    setCompact: function (v) { compactOverride = v === null ? null : !!v; refreshAll(); },
    closeAll: function () { if (openPicker) openPicker.close(false); },
    showError: function (input, msg) { var c = registry.get(input); if (c) c.setError(msg, false); },
    type: function (input, str) { var c = registry.get(input); if (c) { c.text.value = str; c.dirty = true; c.commit(); } },
    util: { today: todayISO, addDays: addDays, addMonths: addMonths, startOfMonth: startOfMonth, endOfMonth: endOfMonth, fmtLong: fmtLong }
  };
})(window);
export const initDatePickers = window.initDatePickers;

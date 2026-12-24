/* تنقّل الكيبورد المشترك لصفحات V2 المبنية على غيارك — مُعمَّم من ghy/nav.js (غيارك: enter-next.js + arrow-nav.js + doc-keys).
   الاستخدام:  GkNav.init({ root: '#form', stops: '#bar a, #bar button', modal: () => dlgOpen, enter: (e, el) => bool })
   - Enter = Tab (Shift+Enter للخلف، يلتف)، لا يضغط زرًّا ولا يحفظ أبدًا
   - الأسهم تنتقل بالموضع على الشاشة (فوق/تحت/يمين/يسار) ؛ ↑↓ على select تغيّر الخيار
   - Ctrl+Enter يضغط/يفتح العنصر المركَّز
   - hook: opts.enter(e, el) يرجع true إذا عالج الحدث بنفسه (مثل إضافة سطر عند آخر حقل) */
(function () {
  var FIELDS = '[data-sel-btn]:not([disabled]),input:not([type="hidden"]):not([type="button"]):not([type="submit"]):not([disabled]):not([readonly]), select:not([disabled]):not([data-sel-native]), textarea:not([disabled]):not([readonly]), [data-nav-stop]:not([disabled]), button[aria-pressed]:not([disabled])';
  var TEXT = ['text', 'search', 'tel', 'url', 'email', 'number', 'password'];
  var DIRS = { ArrowUp: 'up', ArrowDown: 'down', ArrowLeft: 'left', ArrowRight: 'right' };
  var visible = function (n) { return n.getClientRects().length > 0 && getComputedStyle(n).visibility !== 'hidden'; };
  var focusField = function (t) { if (!t) return; t.focus(); if (t instanceof HTMLInputElement && TEXT.indexOf(t.type) > -1) { try { t.select(); } catch (_) {} } };
  var box = function (n) { var r = n.getBoundingClientRect(); return { n: n, l: r.left, r: r.right, t: r.top, b: r.bottom, x: (r.left + r.right) / 2, y: (r.top + r.bottom) / 2 }; };

  var active = null;

  /* بداية الصفحة (لا عنصر مركَّز): Enter يذهب لأول حقل أو زر في الصفحة (Shift+Enter لآخر نقطة) — يعمل بصفحات GkNav.init وبباقي الصفحات */
  function focusFirst(shift) {
    if (document.querySelector('dialog[open], [role=dialog]:not([hidden])')) return false;
    var list;
    if (active) {
      if (active.modal()) return false;
      var fs = active.fields(), all = active.stops();
      list = shift ? all : (fs.length ? fs : all);
    } else {
      var root = document.querySelector('#page, .cmp-sub, main, form') || document.body;
      var ok = function (n) { return n.tabIndex >= 0 && visible(n) && !n.closest('[role=dialog], [data-nav-skip], details:not([open])'); };
      var fl = [].slice.call(root.querySelectorAll(FIELDS)).filter(ok);
      var bl = [].slice.call(document.querySelectorAll('button:not([disabled]), a[href]')).filter(function (n) { return ok(n) && !n.closest('nav, header, .cmp-top'); });
      list = shift ? fl.concat(bl) : (fl.length ? fl : bl);
    }
    if (!list || !list.length) return false;
    focusField(shift ? list[list.length - 1] : list[0]);
    return true;
  }

  function init(opts) {
    var root = typeof opts.root === 'string' ? document.querySelector(opts.root) : opts.root;
    if (!root) return;
    var modal = opts.modal || function () { return false; };
    // أزرار شريط الصفحة (حفظ/إلغاء/طباعة…) جزء من التنقّل افتراضيًا مع الحقول، ما لم تحدّد الصفحة stops خاصة.
    var stopsSel = opts.stops || '#cmp-bar-tools a, #cmp-bar-tools button';
    var head = function () { return stopsSel ? [].slice.call(document.querySelectorAll(stopsSel)).filter(function (n) { return visible(n) && n.tabIndex >= 0 && !n.disabled && n.getAttribute('aria-disabled') !== 'true'; }) : []; };
    var fields = function () {
      return [].slice.call(root.querySelectorAll(FIELDS)).filter(function (n) {
        return n.tabIndex >= 0 && visible(n) && !n.closest('[role=dialog], [data-nav-skip]') && !n.closest('details:not([open])');
      });
    };
    var stops = function () { return head().concat(fields()); };
    active = { fields: fields, stops: stops, modal: modal };
    var inRoot = function (el) { return root.contains(el) || (stopsSel && el.matches(stopsSel)); };

    function nextStop(el, step) {
      var list = stops(), at = list.indexOf(el);
      if (at === -1) { var after = list.findIndex(function (n) { return el.compareDocumentPosition(n) & Node.DOCUMENT_POSITION_FOLLOWING; }); if (step > 0) return after === -1 ? list[0] : list[after]; at = after === -1 ? list.length : after; }
      return list[at + step] || (list.length ? (step > 0 ? list[0] : list[list.length - 1]) : null);
    }
    function fieldAt(el, dir) {
      var me = box(el), all = stops().filter(function (n) { return n !== el; }).map(box);
      var gapX = function (c) { return Math.max(0, c.l - me.r, me.l - c.r); };
      var byX = function (a, b) { return Math.abs(a.x - me.x) - Math.abs(b.x - me.x); };
      if (dir === 'left' || dir === 'right') {
        var side = all.filter(function (c) { return dir === 'left' ? c.x < me.x - 2 : c.x > me.x + 2; });
        var row = side.filter(function (c) { return (c.y > me.t && c.y < me.b) || (me.y > c.t && me.y < c.b); });
        if (row.length) return row.sort(byX)[0].n;
        var line = el.closest('tbody tr'), own = line ? side.filter(function (c) { return c.n.closest('tr') === line; }) : [];
        return own.length ? own.sort(byX)[0].n : null;
      }
      var down = dir === 'down', tr = el.closest('tbody tr'), cell = el.closest('td');
      var beyond = all.filter(function (c) { return (down ? c.t >= me.b - 4 : c.b <= me.t + 4) && !(tr && c.n.closest('tr') === tr && c.n.closest('td') !== cell); });
      if (!beyond.length) return null;
      var first = beyond.reduce(function (a, c) { return (down ? c.t < a.t : c.b > a.b) ? c : a; });
      var nx = first.n.closest('tbody tr');
      var rw = beyond.filter(function (c) { return nx ? c.n.closest('tr') === nx : c.y > first.t - 2 && c.y < first.b + 2; });
      return rw.sort(function (a, b) { return gapX(a) - gapX(b) || byX(a, b); })[0].n;
    }

    window.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || e.isComposing || e.altKey || e.metaKey) return;
      var el = e.target;
      // Enter بدون عنصر مركَّز (بداية الصفحة): يذهب لأول حقل (Shift+Enter لآخر نقطة)
      if ((el === document.body || el === document.documentElement) && !e.ctrlKey && !modal() && !document.querySelector('dialog[open]')) {
        var fs = fields(), all = stops(), pick = e.shiftKey ? all[all.length - 1] : (fs[0] || all[0]);
        if (pick) { e.preventDefault(); e.stopPropagation(); focusField(pick); }
        return;
      }
      if (!(el instanceof HTMLElement) || modal() || el.closest('[role=dialog], [role=alertdialog]') || !inRoot(el)) return;
      if (e.ctrlKey) { // Ctrl+Enter: يضغط/يفتح العنصر المركَّز
        if (el.matches('button, a[href], summary, [data-sel-btn]')) { e.preventDefault(); e.stopPropagation(); el.click(); }
        return;
      }
      if (opts.enter && opts.enter(e, el) === true) { e.preventDefault(); e.stopPropagation(); return; }
      e.preventDefault(); e.stopPropagation(); // Enter لا يضغط زرًّا ولا يحفظ أبدًا
      focusField(nextStop(el, e.shiftKey ? -1 : 1));
    }, true);

    window.addEventListener('keydown', function (e) {
      var dir = DIRS[e.key];
      if (!dir || e.isComposing || e.ctrlKey || e.altKey || e.metaKey || e.shiftKey || e.defaultPrevented) return;
      var el = e.target;
      if (!(el instanceof HTMLElement) || modal() || el.closest('[role=dialog], [role=alertdialog]') || !inRoot(el)) return;
      if (opts.arrow && opts.arrow(e, el, dir) === true) return;
      var horizontal = dir === 'left' || dir === 'right';
      if (!horizontal && el.matches('select, [data-sel-btn]')) return;
      var isText = el instanceof HTMLInputElement && ['date', 'checkbox', 'radio', 'range'].indexOf(el.type) === -1;
      e.stopPropagation();
      if (isText && el.value !== '' && horizontal) {
        var from = el.selectionStart, to = el.selectionEnd;
        if (!(from === 0 && to === el.value.length)) {
          if (from !== to || (from !== 0 && from !== el.value.length)) return; // المؤشر يتحرك داخل النص
          setTimeout(function () { if (document.activeElement === el && el.selectionStart === from && el.selectionEnd === to) focusField(fieldAt(el, dir)); }, 0);
          return;
        }
      }
      e.preventDefault();
      focusField(fieldAt(el, dir));
    }, true);
  }
  window.addEventListener('keydown', function (e) {
    if (active || e.key !== 'Enter' || e.isComposing || e.altKey || e.metaKey || e.ctrlKey || e.defaultPrevented) return;
    if (e.target !== document.body && e.target !== document.documentElement) return;
    if (focusFirst(e.shiftKey)) { e.preventDefault(); e.stopPropagation(); }
  }, true);
  window.GkNav = { init: init, focusField: focusField, focusFirst: focusFirst };
})();

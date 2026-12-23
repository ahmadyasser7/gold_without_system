/* مساعد القوائم/الجداول (مؤشر الصف + التحديد) لصفحات غيارك V2 — مأخوذ من منطق A-1-index-frame.html.
   يعمل على DOM (لا يملك الحالة): الصفوف عناصر tr.lst-row بداخل tbody ؛ المؤشر = .lst-cur ؛ المحدّد = .lst-chk
     GkList.init({
       scroll: '#scroll',            // حاوية الجدول (تُمرَّر لإظهار الصف الحالي)
       rows: '#tb tr.lst-row',       // محدّد الصفوف
       onOpen(row), onToggle(row), onSelectAll(), onDelete(rows), onPage(+1|-1)   // callbacks اختيارية
       modal: () => GkUi.dialogOpen()
     })  → { cur(), set(i), rows() }
   المفاتيح (والتركيز خارج حقول الإدخال/الأزرار): ↑ ↓ Home End تحريك المؤشر · Space تحديد · Ctrl+A تحديد الكل ·
   Ctrl+Enter فتح · Delete حذف/إلغاء · PageDown/PageUp صفحة تالية/سابقة. */
(function () {
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };
  function init(o) {
    var i = 0, rows = function () { return [].slice.call(document.querySelectorAll(o.rows)); };
    var sc = typeof o.scroll === 'string' ? document.querySelector(o.scroll) : o.scroll;
    function paint(scrollTo) {
      var rs = rows();
      if (i >= rs.length) i = Math.max(0, rs.length - 1);
      rs.forEach(function (r, k) { r.classList.toggle('lst-cur', k === i); });
      var r = rs[i];
      if (scrollTo && r && sc) {
        var a = r.getBoundingClientRect(), b = sc.getBoundingClientRect();
        if (a.top < b.top + 30) sc.scrollTop -= (b.top + 30 - a.top);
        else if (a.bottom > b.bottom) sc.scrollTop += (a.bottom - b.bottom);
      }
    }
    function set(k, scrollTo) { i = k; paint(scrollTo !== false); }
    document.addEventListener('keydown', function (e) {
      if (e.isComposing || (o.modal && o.modal())) return;
      var t = e.target, mod = e.ctrlKey || e.metaKey, rs = rows();
      if (typing(t) || (t.matches && t.matches('button,a,summary') && e.key !== 'Delete') || !rs.length) return;
      if (!mod && !e.altKey && !e.shiftKey && /^(ArrowDown|ArrowUp|Home|End)$/.test(e.key)) {
        e.preventDefault();
        set(e.key === 'ArrowDown' ? Math.min(rs.length - 1, i + 1) : e.key === 'ArrowUp' ? Math.max(0, i - 1) : e.key === 'Home' ? 0 : rs.length - 1);
      } else if (!mod && !e.altKey && e.code === 'Space') { e.preventDefault(); o.onToggle && o.onToggle(rs[i]); }
      else if (mod && e.code === 'KeyA') { e.preventDefault(); o.onSelectAll && o.onSelectAll(); }
      else if (mod && e.key === 'Enter') { e.preventDefault(); o.onOpen && o.onOpen(rs[i]); }
      else if (!mod && e.key === 'Delete') { e.preventDefault(); o.onDelete && o.onDelete(rs[i]); }
      else if (!mod && e.key === 'PageDown') { e.preventDefault(); o.onPage && o.onPage(1); }
      else if (!mod && e.key === 'PageUp') { e.preventDefault(); o.onPage && o.onPage(-1); }
    });
    if (sc) sc.addEventListener('click', function (e) {
      var tr = e.target.closest(o.rows.split(' ').pop()); if (!tr) return;
      var k = rows().indexOf(tr); if (k > -1) set(k, false);
    });
    paint(false);
    return { cur: function () { return i; }, set: set, repaint: paint, rows: rows };
  }
  window.GkList = { init: init };
})();

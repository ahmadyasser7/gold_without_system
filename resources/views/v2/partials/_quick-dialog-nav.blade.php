{{-- V2 · تنقّل الكيبورد داخل حوارات الإضافة السريعة: Enter/↓ = الحقل التالي، Shift+Enter/↑ = السابق،
     الأزرار (حفظ ثم إلغاء) ضمن دورة التنقل بعد الحقول، وEnter لا يضغط زرًّا ولا يحفظ أبدًا (يلتف عند الأخير). الضغط على الزر المركَّز بالمسطرة (Space). الحفظ بـ Ctrl+S أو الزر، وEsc يغلق — من معالجات الصفحة.
     المتغيرات: $dlg (معرّف الحوار)، $save (معرّف زر الحفظ)، $close (معرّف زر الإلغاء). --}}
<script>
(function () {
  var dlg = document.getElementById(@json($dlg)), save = document.getElementById(@json($save)), close = document.getElementById(@json($close ?? ''));
  if (!dlg) return;
  dlg.dataset.nav = '1'; /* يتخطّاه التنقّل العام _dialog-nav */
  var fields = function () {
    return [].slice.call(dlg.querySelectorAll('input:not([type=hidden]):not([type=button]):not([type=submit]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled])'))
      .filter(function (n) { return n.getClientRects().length > 0; })
      .concat([save, close].filter(function (b) { return b && !b.disabled && b.getClientRects().length > 0; })); /* الحقول ثم زر الحفظ ثم الإلغاء */
  };
  var go = function (n) { if (!n) return; n.focus(); if (n.select && n.tagName === 'INPUT') { try { n.select(); } catch (_) {} } };
  dlg.addEventListener('keydown', function (e) {
    var k = e.key, t = e.target;
    if (e.isComposing || e.metaKey || e.altKey) return;
    if (e.ctrlKey) { /* Ctrl+Enter = ضغط/تبديل العنصر المركَّز (خانة، زر، قائمة)؛ الحفظ Ctrl+S من معالج الصفحة */
      if (k === 'Enter' && t instanceof HTMLElement && t.matches('button, input[type=checkbox], input[type=radio], select')) { e.preventDefault(); e.stopPropagation(); t.click(); }
      else if (k === 'Enter') { e.preventDefault(); e.stopPropagation(); }
      return;
    }
    if (!(t instanceof HTMLElement) || t.tagName === 'A') return;
    if ((k === 'ArrowLeft' || k === 'ArrowRight') && t instanceof HTMLInputElement && t.type === 'radio') { /* السهمان يبدّلان الخيار داخل مجموعة الراديو */
      var grp = [].slice.call(dlg.querySelectorAll('input[type=radio][name="' + t.name + '"]')), gi = grp.indexOf(t); e.preventDefault(); e.stopPropagation();
      var nx = grp[(gi + (k === 'ArrowLeft' ? 1 : grp.length - 1)) % grp.length]; nx.focus(); nx.click(); return;
    }
    var isEnter = k === 'Enter', isDown = k === 'ArrowDown', isUp = k === 'ArrowUp';
    if (!isEnter && !isDown && !isUp) return;
    if (t.tagName === 'TEXTAREA' && (isEnter && !e.shiftKey || isDown || isUp)) return; /* السطر الجديد/التحرك داخل النص */
    if (t.tagName === 'SELECT' && (isDown || isUp)) return;
    var list = fields(), at = list.indexOf(t);
    if (at === -1) return;
    e.preventDefault(); e.stopPropagation();
    var back = isUp || (isEnter && e.shiftKey);
    if (back) { go(list[(at - 1 + list.length) % list.length]); return; }
    go(list[(at + 1) % list.length]); /* يلتف عند آخر حقل؛ Enter لا يحفظ أبدًا — الحفظ بـ Ctrl+S أو الزر */
  });
})();
</script>

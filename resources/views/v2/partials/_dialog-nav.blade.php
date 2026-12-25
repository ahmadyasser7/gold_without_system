{{-- V2 · تنقّل الكيبورد العام داخل نوافذ الإنشاء/التعديل (.vd .ac-dlg .wh-dlg .st-dlg dialog …): Enter/↓ = الحقل التالي، Shift+Enter/↑ = السابق،
     الأزرار ضمن الدورة بعد الحقول، وEnter لا يحفظ (يلتف عند الأخير)؛ الحفظ بـ Ctrl+S أو بالزر، وEsc من معالج الصفحة.
     تتخطّى الحوارات التي لها تنقّل خاص (data-nav) أو حوارات التأكيد والحاسبات والاستيراد المخصّص (.cfm-dlg .sv-dlg .qp-dlg .erp-dialog).
     مستمع واحد على document (مرحلة الالتقاط) فيشمل النوافذ المضافة لاحقًا بلا تعديل كل صفحة. --}}
<script>
(function () {
  var DLG = '.vd,.ac-dlg,.wh-dlg,.st-dlg,.ws-dlg,dialog,[role=dialog],[id^=dlg]', SKIP = '[data-nav],[data-nonav],.cfm-dlg,.sv-dlg,.qp-dlg,.erp-dialog';
  var FIELDS = 'input:not([type=hidden]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])';
  var go = function (n) { if (!n) return; n.focus(); if (n.tagName === 'INPUT' && n.select && /^(text|number|search|tel|email|url|password|date|)$/.test(n.type)) { try { n.select(); } catch (_) {} } };
  document.addEventListener('keydown', function (e) {
    var t = e.target; if (!(t instanceof HTMLElement) || e.isComposing || e.metaKey || e.altKey) return;
    var dlg = t.closest(DLG); if (!dlg || dlg.closest(SKIP) || dlg.matches(SKIP)) return;
    var k = e.key, list = function () { return [].slice.call(dlg.querySelectorAll(FIELDS)).filter(function (n) { return n.getClientRects().length > 0 && n.tabIndex !== -1 && !n.closest('[hidden]'); }); };
    if (e.ctrlKey) {
      if (k.toLowerCase() === 's') { /* حفظ النافذة بدل حفظ الصفحة */
        var f = t.closest('form') || dlg.querySelector('form'), b = dlg.querySelector('button[type=submit]:not([disabled]), .ui-btn--primary:not([disabled])');
        e.preventDefault(); e.stopPropagation(); if (b) b.click(); else if (f && f.requestSubmit) f.requestSubmit(); return;
      }
      if (k === 'Enter') { e.preventDefault(); e.stopPropagation(); if (t.matches('button, input[type=checkbox], input[type=radio]')) t.click(); }
      return;
    }
    if (t.tagName === 'A' || t.matches('[role=combobox],[aria-expanded=true]')) return;
    if ((k === 'ArrowLeft' || k === 'ArrowRight') && t instanceof HTMLInputElement && t.type === 'radio') {
      var grp = [].slice.call(dlg.querySelectorAll('input[type=radio][name="' + t.name + '"]')), gi = grp.indexOf(t); e.preventDefault(); e.stopPropagation();
      var nx = grp[(gi + (k === 'ArrowLeft' ? 1 : grp.length - 1)) % grp.length]; nx.focus(); nx.click(); return;
    }
    var en = k === 'Enter', dn = k === 'ArrowDown', up = k === 'ArrowUp'; if (!en && !dn && !up) return;
    if (t.tagName === 'TEXTAREA' && ((en && !e.shiftKey) || dn || up)) return;
    if (t.tagName === 'SELECT' && (dn || up)) return;
    var l = list(), at = l.indexOf(t); if (at === -1) return;
    e.preventDefault(); e.stopPropagation();
    var back = up || (en && e.shiftKey);
    go(l[(at + (back ? -1 : 1) + l.length) % l.length]);
  }, true);
})();
</script>

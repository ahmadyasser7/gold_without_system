/* مكوّنات تفاعل مشتركة لصفحات غيارك V2 (مأخوذة من معاينة A-1-index-frame.html):
     GkUi.confirm(text, { ok:'تأكيد', title:'هل أنت متأكد؟', tone:'danger'|'warn'|'info', cancel:'إلغاء' }) → Promise<boolean>
        Esc = إلغاء، Ctrl+Enter = تأكيد، Tab يبدّل بين الزرّين، Enter يضغط الزر المركَّز (كغيارك). التركيز الابتدائي: «إلغاء» للخطِر (danger) وإلا «تأكيد».
     GkUi.toast(text, ms=1800)  رسالة عائمة أسفل اليسار (نفس مظهر #toast بالمعاينة)
     GkUi.dialogOpen()          هل يوجد حوار تأكيد مفتوح؟ (لتعطيل مفاتيح الصفحة أثناءه) */
(function () {
  var ICONS = {
    danger: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
    warn: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/>'
  };
  var root = function () { return document.querySelector('.gk-root.cmp-framed') || document.querySelector('.gk-root') || document.body; };

  function confirm(text, o) {
    o = o || {};
    var tone = o.tone || 'danger';
    return new Promise(function (res) {
      var prev = document.activeElement, host = root();
      var r = document.createElement('div');
      r.className = 'cfm-root';
      r.innerHTML = '<div class="cfm-scrim"></div><div class="cfm-dlg cfm-dlg--' + tone + '" role="alertdialog" aria-modal="true" tabindex="-1"><span class="cfm-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + (ICONS[tone] || ICONS.danger) + '</svg></span><h2 class="cfm-title"></h2><p class="cfm-text"></p><div class="cfm-acts"><button type="button" class="ui-btn ui-btn--primary cfm-ok' + (tone === 'danger' ? ' cfm-ok--danger' : '') + '"></button><button type="button" class="ui-btn ui-btn--plain cfm-cancel"></button></div></div>';
      r.querySelector('.cfm-title').textContent = o.title || 'هل أنت متأكد؟';
      r.querySelector('.cfm-text').textContent = text;
      var ok = r.querySelector('.cfm-ok'), cn = r.querySelector('.cfm-cancel');
      ok.textContent = o.ok || 'تأكيد'; cn.textContent = o.cancel || 'إلغاء';
      function close(v) {
        document.removeEventListener('keydown', kd, true);
        host.classList.remove('cfm-lock'); r.remove();
        if (prev && prev.focus) prev.focus();
        res(v);
      }
      function kd(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(false); }
        else if (e.key === 'Enter' && e.ctrlKey) { e.preventDefault(); e.stopPropagation(); close(true); }
        else if (e.key === 'Enter') { e.stopPropagation(); /* كغيارك: Enter يضغط الزر المركَّز أصليًا (تأكيد أو إلغاء) */ }
        else if (e.key === 'Tab') {
          e.preventDefault(); e.stopPropagation();
          var it = [cn, ok], at = it.indexOf(document.activeElement);
          it[(at + (e.shiftKey ? -1 : 1) + 2) % 2].focus();
        }
      }
      ok.onclick = function () { close(true); };
      cn.onclick = function () { close(false); };
      r.querySelector('.cfm-scrim').onclick = function () { close(false); };
      document.addEventListener('keydown', kd, true);
      host.classList.add('cfm-lock'); host.appendChild(r); (tone === 'danger' ? cn : ok).focus();
    });
  }

  var tt;
  function toast(text, ms) {
    var h = root(), e = h.querySelector(':scope > .gk-toast');
    if (!e) { e = document.createElement('div'); e.className = 'gk-toast'; e.setAttribute('role', 'status'); h.appendChild(e); }
    e.textContent = text; e.hidden = false;
    clearTimeout(tt); tt = setTimeout(function () { e.hidden = true; }, ms || 1800);
  }

  window.GkUi = { confirm: confirm, toast: toast, dialogOpen: function () { return !!document.querySelector('.cfm-root'); } };
})();

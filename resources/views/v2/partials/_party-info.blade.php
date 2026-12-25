{{-- سطر معلومات الطرف المختار (عميل/مورد) تحت حقل الاختيار: الرصيد، الجوال، العنوان، الرقم الضريبي، السجل التجاري. مصدره فاتورة البيع؛ يُضمَّن بصفحات المستندات الأخرى.
     الاستعمال: ضع <div id="partyInfo" class="fsa-pinfo" role="status" hidden></div> تحت الحقل، ثم window.partyInfoLoad(el, 'customer'|'supplier'|null, id). --}}
<style>.fsa-pinfo{margin:4px 0 0;padding:5px 10px;border-radius:6px;background:var(--c-surface-soft,#f6f8fd);color:var(--c-muted,#5b6b86);font-size:12.5px;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.fsa-pinfo[hidden]{display:none}</style>
<script>
(function () {
  var seq = 0, urls = { customer: @json(url('/customers')), supplier: @json(url('/suppliers')) };
  function fm(n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  window.partyInfoLoad = function (box, kind, id) {
    if (!box) return; var n = ++seq;
    if (!kind || !id || !urls[kind]) { box.hidden = true; box.textContent = ''; return; }
    fetch(urls[kind] + '/' + encodeURIComponent(id) + '/summary', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw 0; return r.json(); })
      .then(function (d) {
        if (n !== seq) return;
        var p = [];
        if (d.balance !== null && d.balance !== undefined) {
          var b = +d.balance;
          if (kind === 'supplier') p.push(b > 0 ? 'الرصيد: له علينا ' + fm(b) + ' ر.س' : b < 0 ? 'الرصيد: لنا عليه ' + fm(-b) + ' ر.س' : 'الرصيد: صفر');
          else p.push(b > 0 ? 'الرصيد: عليه مستحق ' + fm(b) + ' ر.س' : b < 0 ? 'الرصيد: له ' + fm(-b) + ' ر.س' : 'الرصيد: صفر');
        }
        if (d.phone) p.push('الجوال: ' + d.phone);
        p.push('العنوان: ' + (d.address || 'غير مسجّل'));
        p.push('الرقم الضريبي: ' + (d.tax_number || 'غير مسجّل'));
        p.push('السجل التجاري: ' + (d.commercial_register || 'غير مسجّل'));
        var t = p.join('  ·  '); box.textContent = t; box.title = t; box.hidden = false;
      }).catch(function () { if (n === seq) box.hidden = true; });
  };
})();
</script>

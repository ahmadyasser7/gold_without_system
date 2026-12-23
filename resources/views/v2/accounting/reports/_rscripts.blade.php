@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  $$('.rp-date').forEach(function (el) { el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; }); });
  var p = $('#bPrint'); if (p) document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') { e.preventDefault(); window.open(p.href, '_blank'); } });
  $$('[data-det]').forEach(function (b) { b.addEventListener('click', function () { var k = b.dataset.det; var open = b.dataset.open !== '1'; b.dataset.open = open ? '1' : '0'; b.textContent = open ? '▾' : '◂'; $$('tr[data-of="' + k + '"]').forEach(function (r) { r.hidden = !open; }); }); });
  var a = $('#bAll'); if (a) a.addEventListener('click', function () { var open = a.dataset.open !== '1'; a.dataset.open = open ? '1' : '0'; a.textContent = open ? 'إخفاء كل التفاصيل' : 'عرض كل التفاصيل'; $$('[data-det]').forEach(function (b) { if ((b.dataset.open === '1') !== open) b.click(); }); });
});
</script>
@endpush

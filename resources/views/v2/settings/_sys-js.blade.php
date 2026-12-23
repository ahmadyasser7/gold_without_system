{{-- سلوك مشترك لصفحات «النظام» (10–18): رسائل الجلسة + المفضلة + حوارات + Ins/Ctrl+S. يُضمَّن داخل <script> الصفحة (قبل كودها).
     $favTitle · الحوارات: [data-dlg-open="id"] تفتح #id.ac-dlg، [data-dlg-close] تغلق. window.SYS.onSave = function للـCtrl+S. --}}
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]):not([type=radio]),textarea,select'); };
  var SYS = window.SYS = { onSave: null, onIns: null };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @endif
  @if (isset($errors) && $errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  var PAGE_TITLE = @json($favTitle ?? 'الإعدادات');
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: PAGE_TITLE }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();
  var dirty = function () { var a = $('#ac'); if (a) a.classList.add('dirty'); };
  function openDlg(id) { var d = document.getElementById(id); if (!d) return null; d.hidden = false; var f = d.querySelector('input:not([type=hidden]):not([type=checkbox]),select,textarea'); if (f) { f.focus(); if (f.select && f.type !== 'color') { try { f.select(); } catch (e) {} } } return d; }
  function closeDlg(d) { d = d || $('.ac-dlg:not([hidden])'); if (d) d.hidden = true; }
  SYS.open = openDlg; SYS.close = closeDlg;
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-dlg-open]'); if (o) { e.preventDefault(); openDlg(o.getAttribute('data-dlg-open')); return; }
    var c = e.target.closest('[data-dlg-close]'); if (c) { e.preventDefault(); closeDlg(c.closest('.ac-dlg')); return; }
    if (e.target.classList && e.target.classList.contains('ac-dlg')) closeDlg(e.target);
  });
  document.addEventListener('keydown', function (e) {
    var open = $('.ac-dlg:not([hidden])');
    if (e.key === 'Escape' && open) { e.preventDefault(); closeDlg(open); return; }
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && open) { var f = open.querySelector('form') || open.closest('form'); if (f) { e.preventDefault(); if (f.requestSubmit) f.requestSubmit(); else f.submit(); } return; }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (!open && SYS.onSave) SYS.onSave(); return; }
    if (e.key === 'Insert' && !open && !typing(e.target) && SYS.onIns) { e.preventDefault(); SYS.onIns(); }
  });

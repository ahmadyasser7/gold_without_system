{{-- سلوك مشترك لصفحات الإعدادات V2 (يُضمَّن داخل <script> الصفحة): رسائل الجلسة، المفضلة، تتبّع التغييرات، Ctrl+S لحفظ النموذج #sform.
     المتغير $favTitle. يعرّف: $ $$ dlgOpen typing markDirty. --}}
  var dlgOpen = function () { return !!document.querySelector('.ac-dlg') || (window.GkUi && GkUi.dialogOpen()); };
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]):not([type=radio]),textarea,select'); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @endif
  var PAGE_TITLE = @json($favTitle ?? 'الإعدادات');
  function paintFav() { if (!window.V2 || !$('#star')) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  if ($('#star')) $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: PAGE_TITLE }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();
  var SFORM = $('#sform');
  function markDirty() { var a = $('#ac'); if (a) a.classList.add('dirty'); }
  if (SFORM) {
    SFORM.addEventListener('input', markDirty); SFORM.addEventListener('change', markDirty);
    var guard = function (e) { if ($('#ac').classList.contains('dirty') && !SFORM.dataset.sub) { e.preventDefault(); e.returnValue = ''; } };
    window.addEventListener('beforeunload', guard);
    SFORM.addEventListener('submit', function () { SFORM.dataset.sub = '1'; });
  }
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && e.code === 'KeyS') { e.preventDefault(); if (!dlgOpen() && $('#bSave')) $('#bSave').click(); }
  });

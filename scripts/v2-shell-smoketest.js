window.addEventListener('load', function () { setTimeout(function () {
  var R = [], ok = function (n, c) { R.push((c ? 'PASS ' : 'FAIL ') + n); };
  var $ = function (s) { return document.querySelector(s); };
  var key = function (t, code, o) { o = o || {}; var e = new KeyboardEvent('keydown', Object.assign({ code: code, key: o.key || code, bubbles: true, cancelable: true }, o)); t.dispatchEvent(e); return e; };
  // palette
  $('#v2Search').click(); ok('palette opens by click', !$('#v2Jump').hidden);
  var q = $('#v2Q'); q.value = 'فواتير'; q.dispatchEvent(new Event('input', { bubbles: true }));
  ok('palette results', document.querySelectorAll('#v2Res .cmp-jump__item').length > 0);
  key(q, 'ArrowDown'); ok('palette ArrowDown moves', document.querySelectorAll('#v2Res .cmp-jump__item')[1] && document.querySelectorAll('#v2Res .cmp-jump__item')[1].classList.contains('is-on'));
  key(document.body, 'Escape'); ok('Esc closes palette', $('#v2Jump').hidden);
  key(document.body, 'KeyF', { ctrlKey: true, shiftKey: true }); ok('Ctrl+Shift+F opens palette', !$('#v2Jump').hidden);
  key(document.body, 'KeyF', { ctrlKey: true, shiftKey: true }); ok('Ctrl+Shift+F toggles closed', $('#v2Jump').hidden);
  // popovers
  document.querySelectorAll('#v2Host [data-pop]').forEach(function (g) {
    var b = g.querySelector('[data-pb]'), m = g.querySelector('.hpop,.cmp-top__menu,.cmp-disp__pop');
    b.click(); var open = !m.hidden; var r = m.getBoundingClientRect();
    ok('popover ' + g.dataset.pop + ' opens (w=' + Math.round(r.width) + ')', open && r.width > 50);
  });
  ok('only last popover open', document.querySelectorAll('#v2Host [data-pop] .hpop:not([hidden]), #v2Host .cmp-top__menu:not([hidden]), #v2Host .cmp-disp__pop:not([hidden])').length === 1);
  document.body.click(); ok('click outside closes popovers', document.querySelectorAll('#v2Host .cmp-top__menu:not([hidden])').length === 0);
  // fold & hide
  $('#v2Fold').click(); ok('fold toggles', $('#v2Bar').classList.contains('is-folded')); $('#v2Fold').click();
  $('#v2Hide').click(); ok('hide bar', $('#v2Host').classList.contains('cmp-bar-off')); $('#v2Hide').click();
  // zoom
  document.querySelector('[data-zoom="10"]').click(); ok('zoom 110', $('#v2ZoomVal').textContent === '110%'); document.querySelector('[data-zoom="0"]').click();
  // tabs
  ok('tab rendered', document.querySelectorAll('#v2Tabs .cmp-win__tab').length === 1);
  // dashboard keyboard
  var stops = document.querySelectorAll('[data-stop]'); stops[0].focus();
  key(stops[0], 'Enter'); ok('dashboard Enter moves focus', document.activeElement !== stops[0] && !!document.activeElement.closest('[data-stop],#v2Host,#v2Search'));
  // GkNav on injected form
  var f = document.createElement('form'); f.id = 'tf'; f.innerHTML = '<input id="a" style="display:block"><input id="b" style="display:block"><select id="s" style="display:block"><option>1</option><option>2</option></select><input id="c" style="display:block"><button type="button" id="btn" data-nav-stop>x</button>';
  document.querySelector('.cmp-sub').appendChild(f); GkNav.init({ root: '#tf' });
  $('#a').focus(); var e = key($('#a'), 'Enter', { key: 'Enter' }); ok('GkNav Enter→next + prevented', document.activeElement.id === 'b' && e.defaultPrevented);
  key($('#b'), 'Enter', { key: 'Enter', shiftKey: true }); ok('GkNav Shift+Enter→prev', document.activeElement.id === 'a');
  $('#c').focus(); key($('#c'), 'Enter', { key: 'Enter' }); ok('GkNav Enter on last field→button', document.activeElement.id === 'btn');
  var clicked = false; $('#btn').onclick = function () { clicked = true; }; key($('#btn'), 'Enter', { key: 'Enter' }); ok('GkNav Enter does not press button', !clicked);
  key($('#btn'), 'Enter', { key: 'Enter', ctrlKey: true }); ok('GkNav Ctrl+Enter presses button', clicked);
  $('#a').focus(); key($('#a'), 'ArrowDown', { key: 'ArrowDown' }); ok('GkNav ArrowDown moves by position', document.activeElement.id !== 'a');
  // confirm
  GkUi.confirm('اختبار', { ok: 'نعم' }).then(function (v) { ok('confirm Ctrl+Enter → true', v === true); });
  ok('confirm dialog open', GkUi.dialogOpen()); key(document.body, 'Enter', { key: 'Enter', ctrlKey: true });
  GkUi.confirm('x').then(function (v) { ok('confirm Esc → false', v === false); finish(); }); key(document.body, 'Escape', { key: 'Escape' });
  function finish() { setTimeout(function () { var p = document.createElement('pre'); p.id = 'res'; p.textContent = R.join('\n'); document.body.prepend(p); }, 50); }
}, 600); });

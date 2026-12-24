{{-- V2 · معالج استيراد العملاء/الموردين (4 خطوات): رفع ← مطابقة الأعمدة ← معاينة ← اعتماد.
     يخدم العملاء والموردين ($partyType). الحد 500 صف و2MB؛ التحقق نفسه بـPartyExcelImportService. --}}
@extends('v2.layouts.gk')
@php
    $isC = $partyType === 'customer';
    $pfx = $isC ? 'customers' : 'suppliers';
    $N = $isC ? 'العملاء' : 'الموردين';
@endphp
@section('title', 'استيراد '.$N)

@push('head')
@include('v2.parties._css')
<style>
.gk-root .wz-steps{display:flex;gap:6px;margin-bottom:12px}
.gk-root .wz-steps span{flex:1;padding:8px 10px;background:#fff;border:1px solid #e3e3e3;border-radius:8px;font-size:12.5px;color:#6b6b6b;text-align:center}
.gk-root .wz-steps span.on{border-color:#0b7285;color:#0b7285;font-weight:600}
.gk-root .wz-steps span.done{background:#e6f4f1;color:#0b7285}
.gk-root .wz-drop{display:block!important;width:100%;box-sizing:border-box;min-height:150px;line-height:2;border:2px dashed #c9c9c9;border-radius:10px;padding:34px;text-align:center;background:#fafafa;cursor:pointer}
.gk-root .wz-drop.over{border-color:#0b7285;background:#eef8fa}
.gk-root .wz-t{width:100%;border-collapse:collapse;font-size:12.5px}
.gk-root .wz-t th,.gk-root .wz-t td{padding:6px 8px;border-bottom:1px solid #eee;text-align:right}
.gk-root .wz-t th{background:#f7f7f7;font-weight:600}
.gk-root .wz-t select{width:100%;height:30px;border:1px solid #d6d6d6;border-radius:6px;padding:0 6px;font:inherit;background:#fff}
.gk-root .wz-st-ready{color:#0a7a3d}.gk-root .wz-st-duplicate{color:#b26a00}.gk-root .wz-st-error{color:#b3261e}
.gk-root .wz-cnt{display:flex;gap:10px;margin-bottom:10px}
.gk-root .wz-cnt button{padding:6px 12px;border:1px solid #ddd;border-radius:999px;background:#fff;font:inherit;cursor:pointer}
.gk-root .wz-cnt button.on{border-color:#0b7285;color:#0b7285;font-weight:600}
.gk-root .wz-msg{padding:9px 12px;border-radius:8px;background:#fdecea;color:#b3261e;margin-bottom:10px;font-size:13px}
.gk-root .wz-foot{display:flex;gap:8px;justify-content:space-between;margin-top:14px}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec">العملاء والموردين</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($pfx.'.index') }}" class="cmp-bar__sec" style="font-weight:500">{{ $N }}</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="#" class="cmp-bar__page" aria-current="page">استيراد من Excel</a>
    <div class="cmp-bar__tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">استيراد {{ $N }}</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">@if(current_employee_can_route($pfx.'.import.template'))<a href="{{ route($pfx.'.import.template') }}" class="ui-btn ui-btn--soft fsa-act lst-b">تنزيل القالب</a>@endif<a href="{{ route($pfx.'.index') }}" class="ui-btn ui-btn--soft fsa-act lst-b">رجوع</a></div></div></div>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" style="background:#f0f0f0">
 <div class="pf" id="wz">
  <div class="wz-steps" id="steps"><span class="on">1. رفع الملف</span><span>2. مطابقة الأعمدة</span><span>3. المعاينة</span><span>4. الاعتماد</span></div>
  <div class="pf-card">
    <div class="wz-msg" id="msg" hidden></div>

    <section id="s1" style="display:block">
      <label class="wz-drop" id="drop" for="file"><b>اسحب ملف Excel أو CSV هنا أو اضغط للاختيار</b><br><small>xlsx · xls · csv — حتى 2 ميجابايت و{{ $maxRows }} صف. الصف الأول عناوين الأعمدة.</small><br><span id="fname"></span></label>
      <input type="file" id="file" accept=".xlsx,.xls,.csv,.txt" hidden>
    </section>

    <section id="s2" hidden>
      <p style="margin:0 0 8px">طابق كل عمود في ملفك بحقل في النظام (تم الاقتراح تلقائيًا). حقل «الاسم»{{ $isC ? ' و«الجوال»' : '' }} إلزامي.</p>
      <table class="wz-t"><thead><tr><th>عمود الملف</th><th>مثال</th><th>الحقل بالنظام</th></tr></thead><tbody id="map"></tbody></table>
      <div class="wz-foot"><button type="button" class="ui-btn ui-btn--soft" data-back="1">رجوع</button><button type="button" class="ui-btn ui-btn--primary" id="toPrev">معاينة</button></div>
    </section>

    <section id="s3" hidden>
      <div class="wz-cnt" id="cnt"></div>
      <div style="max-height:380px;overflow:auto"><table class="wz-t"><thead><tr><th>الصف</th><th>الاسم</th><th>الجوال</th><th>الرقم الضريبي</th><th>رصيد افتتاحي</th><th>الحالة</th></tr></thead><tbody id="prev"></tbody></table></div>
      <div class="wz-foot"><button type="button" class="ui-btn ui-btn--soft" data-back="2">رجوع للمطابقة</button><span><button type="button" class="ui-btn ui-btn--soft" id="dlErr">تنزيل المستبعد CSV</button> <button type="button" class="ui-btn ui-btn--primary" id="commit">اعتماد الجاهز</button></span></div>
    </section>
  </div>
 </div>
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var CSRF = @json(csrf_token()), FIELDS = @json($fields), IS_C = @json($isC);
  var U = { analyze: @json(route($pfx.'.import.analyze')), preview: @json(route($pfx.'.import.preview')), commit: @json(route($pfx.'.import.commit')) };
  var token = '', info = null, result = null, filter = 'all';
  var ST = { ready: 'جاهز', duplicate: 'مكرر (يُتخطّى)', error: 'خطأ (يُستبعد)' };

  function step(n) {
    ['s1', 's2', 's3'].forEach(function (id, i) { $('#' + id).hidden = i !== n - 1; });
    [].forEach.call(document.querySelectorAll('#steps span'), function (s, i) { s.classList.toggle('on', i === n - 1); s.classList.toggle('done', i < n - 1); });
    msg('');
  }
  function msg(t) { var m = $('#msg'); m.textContent = t || ''; m.hidden = !t; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  async function post(url, body) {
    var r = await fetch(url, { method: 'POST', body: body, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF }, credentials: 'same-origin' });
    var j = await r.json().catch(function () { return {}; });
    if (!r.ok) throw new Error(j.message || 'تعذّر تنفيذ الطلب.');
    return j;
  }
  function mapping() { var m = {}; [].forEach.call(document.querySelectorAll('#map select'), function (s) { if (s.value) m[s.dataset.c] = s.value; }); return m; }
  function fd() { var f = new FormData(); f.append('token', token); var m = mapping(); Object.keys(m).forEach(function (c) { f.append('mapping[' + c + ']', m[c]); }); return f; }

  async function upload(file) {
    if (!file) return;
    $('#fname').textContent = file.name; msg('');
    var f = new FormData(); f.append('excel_file', file);
    try {
      info = await post(U.analyze, f); token = info.token;
      var opts = '<option value="">— تجاهل —</option>' + Object.keys(FIELDS).map(function (k) { return '<option value="' + k + '">' + esc(FIELDS[k]) + '</option>'; }).join('');
      $('#map').innerHTML = info.headers.map(function (h, i) {
        var ex = info.sample.map(function (r) { return r[i]; }).filter(Boolean).slice(0, 2).join(' ، ');
        return '<tr><td>' + esc(h) + '</td><td style="color:#888">' + esc(ex) + '</td><td><select data-c="' + i + '">' + opts + '</select></td></tr>';
      }).join('');
      [].forEach.call(document.querySelectorAll('#map select'), function (s) { s.value = info.suggested[+s.dataset.c] || ''; });
      step(2);
    } catch (e) { msg(e.message); }
  }
  $('#file').addEventListener('change', function () { upload(this.files[0]); });
  var drop = $('#drop');
  ['dragover', 'dragenter'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { upload(e.dataTransfer.files[0]); });

  function render() {
    var c = result;
    $('#cnt').innerHTML = [['all', 'الكل', c.items.length], ['ready', 'جاهز', c.ready], ['duplicate', 'مكرر', c.duplicate], ['error', 'أخطاء', c.error]].map(function (x) {
      return '<button type="button" data-f="' + x[0] + '" class="' + (filter === x[0] ? 'on' : '') + '">' + x[1] + ' (' + x[2] + ')</button>';
    }).join('');
    $('#prev').innerHTML = c.items.filter(function (i) { return filter === 'all' || i.status === filter; }).map(function (i) {
      return '<tr><td>' + i.row + '</td><td>' + esc(i.name) + '</td><td dir="ltr">' + esc(i.phone) + '</td><td dir="ltr">' + esc(i.tax_number) + '</td><td>' + esc(i.opening_balance) + '</td><td class="wz-st-' + i.status + '">' + ST[i.status] + (i.reason ? ' — ' + esc(i.reason) : '') + '</td></tr>';
    }).join('');
    $('#commit').disabled = c.ready === 0;
  }
  $('#cnt').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { filter = b.dataset.f; render(); } });
  $('#toPrev').addEventListener('click', async function () {
    try { result = await post(U.preview, fd()); filter = 'all'; render(); step(3); } catch (e) { msg(e.message); }
  });
  $('#commit').addEventListener('click', async function () {
    if (!(await GkUi.confirm('اعتماد ' + result.ready + ' صف جاهز؟ لا يمكن التراجع إلا بالأرشفة.'))) return;
    try { var j = await post(U.commit, fd()); location.href = j.redirect; } catch (e) { msg(e.message); }
  });
  $('#dlErr').addEventListener('click', function () {
    var rows = [['الصف', 'الحالة', 'السبب', 'الاسم', 'الجوال']].concat(result.items.filter(function (i) { return i.status !== 'ready'; }).map(function (i) { return [i.row, ST[i.status], i.reason || '', i.name || '', i.phone || '']; }));
    var csv = '\ufeff' + rows.map(function (r) { return r.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'import-excluded.csv'; a.click();
  });
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-back]'); if (b) step(+b.dataset.back); });
});
</script>
@endpush

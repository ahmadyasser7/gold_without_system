{{-- V2 · نموذج القيد اليدوي (إنشاء/تعديل). المتغيرات: $accounts، $journalEntry (اختياري للتعديل)، $importedLines (اختياري) --}}
@php
    $je = $journalEntry ?? null;
    $isEdit = (bool) $je;
    $isPosted = $isEdit && $je->status === 'posted';
    $canAutosave = ! $isPosted;
    $title = $isEdit ? 'تعديل القيد '.$je->entry_no : 'قيد يدوي جديد';
    $initial = old('lines', $isEdit ? $je->lines->map(fn ($l) => ['line_id' => $l->id, 'accounting_account_id' => $l->accounting_account_id, 'description' => $l->description, 'debit' => (float) $l->debit ?: null, 'credit' => (float) $l->credit ?: null])->all() : ($importedLines ?? []));
    $accJs = $accounts->map(fn ($a) => ['id' => $a->id, 'c' => $a->code, 'n' => $a->name_ar])->values();
    $dateVal = old('entry_date', $isEdit ? $je->entry_date->format('Y-m-d') : now()->toDateString());
@endphp

@push('head')
<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell__main{background:#f0f0f0!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.jf-page,.gk-root #page{margin:0!important;border-radius:0!important;max-width:none!important;flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column;padding:10px 12px;gap:8px;overflow:auto}
.gk-root .jf-card{background:#fff;border:1px solid var(--c-line);border-radius:6px}
.gk-root .jf-head{display:grid;grid-template-columns:150px 1fr 170px;gap:10px;padding:10px 12px}
.gk-root .jf-head label,.gk-root .jf-corr label{display:block;font-size:12.5px;margin-bottom:3px;color:#000}
.gk-root .jf-in{width:100%;box-sizing:border-box;height:22px;border:1px solid #aab2bf;border-radius:2px;padding:0 6px;font:inherit;font-size:13.5px;background:#fff}
.gk-root .jf-head input[name=entry_date]{height:33px;border-radius:10px;font-weight:500;border-color:#e3e9f3}
.gk-root .jf-in:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.15)}
.gk-root .jf-in[disabled]{background:#f1f3f6;color:#888}
.gk-root .jf-corr{padding:0 12px 10px}
.gk-root .jf-note{margin:0 12px 0;padding:6px 10px;border-radius:4px;font-size:12.5px;background:#fff7e0;border:1px solid #f0d58c;color:#7a5600}
.gk-root .jf-lh{display:flex;align-items:center;gap:10px;padding:6px 12px;border-bottom:1px solid var(--c-line);font-size:12.5px}
.gk-root .jf-lh b{font-size:13px}
.gk-root table.jf-t{width:100%;border-collapse:collapse}
.gk-root .jf-t th{height:29px;font-size:12px;font-weight:600;text-align:right;padding:0 8px;background:#e7f3f2;border-bottom:1px solid var(--c-line)}
.gk-root .jf-t td{font-size:13px;padding:2px 6px;border-bottom:1px solid #eef1f5;vertical-align:middle}
.gk-root .jf-t td .jf-in{height:21px;border:0;border-radius:0;font-size:13.5px}.gk-root .jf-t td .jf-in:focus{box-shadow:inset 0 0 0 1px #155eef}
.gk-root .jf-t .n{width:34px;text-align:center;color:#888}
.gk-root .jf-t .m{width:130px}.gk-root .jf-t .x{width:34px;text-align:center}
.gk-root .jf-t .m input{text-align:left;font-weight:600}
.gk-root .jf-x{border:0;background:none;color:#999;cursor:pointer;font-size:15px}.gk-root .jf-x:hover{color:#c4293a}
.gk-root .jf-add{display:flex;gap:8px;padding:8px 12px}
.gk-root .jf-foot{display:flex;align-items:center;gap:10px;padding:8px 12px}
.gk-root .jf-tot{border:1px solid var(--c-line);border-radius:4px;padding:3px 12px;min-width:104px;background:#fff}
.gk-root .jf-tot small{display:block;font-size:11px;color:#666}.gk-root .jf-tot b{font-size:14px}
.gk-root .jf-tot.ok b{color:#16856b}.gk-root .jf-tot.bad b{color:#c4293a}
.gk-root .jf-sp{flex:1}
.gk-root .jf-foot .ui-btn{height:51.5px;padding:0 18px}
.gk-root .jf-head label,.gk-root .jf-corr label{font-size:12px;font-weight:400;color:#000}
.gk-root .jf-as{font-size:11.5px;color:#777}.gk-root .jf-as.ok{color:#16856b}.gk-root .jf-as.err{color:#c4293a}
.jf-pop[hidden]{display:none}
.jf-pop{font-family:inherit;position:fixed;z-index:80;background:#fff;border:1px solid #9fb0c8;border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.18);max-height:240px;overflow:auto;font-size:12.5px}
.jf-pop div{padding:3px 8px;cursor:pointer;white-space:nowrap}.jf-pop div.on{background:#e4eeff}
.jf-pop div b{font-family:var(--font-mono,monospace);margin-inline-end:6px}
.gk-root button.jf-dis{opacity:.45;pointer-events:none}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,460px);box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px;display:grid;gap:8px}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
</style>
@endpush

@section('title', $title)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('accounting.journal-entries.index') }}" class="cmp-bar__page">القيود اليومية</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $title }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ $title }}</span>@if ($canAutosave)<span class="jf-as" id="as">{{ $isEdit ? 'مسودة — يُحفظ تلقائيًا' : 'يبدأ الحفظ التلقائي بعد أول سطر مكتمل' }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          @unless ($isEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImp">استيراد Excel</button>@endunless
          <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $isEdit ? route('accounting.journal-entries.show', $je) : route('accounting.journal-entries.index') }}">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub jf-page" id="page">
  <form method="POST" id="jf" action="{{ $isEdit ? route('accounting.journal-entries.update', $je) : route('accounting.journal-entries.store') }}" data-autosave="{{ route('accounting.journal-entries.autosave') }}" autocomplete="off" style="display:contents">
    @csrf
    @if ($isEdit)@method('PUT')@endif
    @if ($canAutosave)<input type="hidden" name="autosave_entry_id" id="aid" value="{{ $isEdit ? $je->id : old('autosave_entry_id') }}">@endif
    <input type="hidden" name="then_post" id="thenPost" value="0" disabled>
    <section class="jf-card">
      <div class="jf-head">
        <div><label for="j-date">التاريخ <b style="color:#c4293a">*</b></label><input class="jf-in mono" id="j-date" name="entry_date" type="text" required placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', $dateVal) }}"></div>
        <div><label for="j-desc">البيان <span class="lst-dim">(اختياري)</span></label><input class="jf-in" id="j-desc" name="description" type="text" maxlength="500" placeholder="مثال: مصروفات شهر ديسمبر" value="{{ old('description', $isEdit ? $je->description : '') }}"></div>
        <div><label>رقم القيد</label><input class="jf-in mono" type="text" disabled value="{{ $isEdit ? $je->entry_no : 'يُعطى عند الحفظ' }}"></div>
      </div>
      @if ($isPosted)
        <div class="jf-note">قيد مُرحَّل — يُحفظ التعديل كتصحيح موثَّق في سجل النشاط ويجب أن يبقى متوازنًا.</div>
        <div class="jf-corr" style="margin-top:8px"><label for="j-corr">سبب التعديل <b style="color:#c4293a">*</b> <span class="lst-dim">(10 أحرف على الأقل)</span></label><textarea class="jf-in" id="j-corr" name="correction_reason" rows="2" required minlength="10" maxlength="2000" style="height:48px;padding:6px 8px">{{ old('correction_reason') }}</textarea></div>
      @endif
    </section>

    <section class="jf-card">
      <div class="jf-lh"><b>الأسطر (<span id="lc">0</span>)</b><span class="lst-dim">Enter ينقلك للخانة التالية ويفتح سطرًا جديدًا · حتى 500 سطر</span></div>
      <table class="jf-t" id="jt">
        <thead><tr><th class="n">#</th><th style="width:34%">الحساب</th><th>بيان السطر</th><th class="m">مدين</th><th class="m">دائن</th><th class="x"></th></tr></thead>
        <tbody id="jb"></tbody>
      </table>
      <div class="jf-add"><button type="button" class="ui-btn ui-btn--soft" id="bAdd">+ سطر جديد</button><button type="button" class="ui-btn ui-btn--soft" id="bAdd10">+ 10 أسطر</button></div>
    </section>

    <section class="jf-card jf-foot">
      <div class="jf-tot"><small>إجمالي المدين</small><b class="mono" id="td">0.00</b></div>
      <div class="jf-tot"><small>إجمالي الدائن</small><b class="mono" id="tc">0.00</b></div>
      <div class="jf-tot" id="tdiff"><small>الفرق</small><b class="mono" id="tf">0.00</b></div>
      <span class="jf-sp"></span>
      <a class="ui-btn ui-btn--plain" href="{{ $isEdit ? route('accounting.journal-entries.show', $je) : route('accounting.journal-entries.index') }}">إلغاء</a>
      <button type="submit" class="ui-btn ui-btn--soft jf-dis" id="bSave">{{ $isPosted ? 'حفظ التصحيح' : 'حفظ كمسودة' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
      @unless ($isPosted)<button type="submit" class="ui-btn ui-btn--primary jf-dis" id="bPost">ترحيل القيد <kbd class="dv-k" dir="ltr">F9</kbd></button>@endunless
    </section>
  </form>
</div>

@unless ($isEdit)
<div class="vd" id="dlgImp" hidden>
  <form method="POST" action="{{ route('accounting.journal-entries.import.upload') }}" enctype="multipart/form-data">@csrf
    <h3>استيراد أسطر قيد من Excel</h3>
    <div class="b"><div><p class="lst-dim" style="margin:0">«كود الحساب» يطابق حسابًا في الدليل يقبل الترحيل اليدوي. الأسطر الصالحة تُعبّأ في النموذج لمراجعتها قبل الحفظ.</p><a href="{{ route('accounting.journal-entries.import.template') }}">تنزيل القالب</a></div><div><input class="jf-in" type="file" name="excel_file" accept=".xlsx,.xls" required style="height:28px"></div></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">رفع وتعبئة النموذج</button><button class="ui-btn ui-btn--plain" type="button" id="impX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endunless
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Enter</kbd> الخانة التالية</span>
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  @unless ($isPosted)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endunless
  <span><kbd dir="ltr">Ctrl+Del</kbd> حذف السطر</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var ACC = @json($accJs), INIT = @json($initial), CAN_AS = @json($canAutosave), IS_POSTED = @json($isPosted);
  var form = $('#jf'), jb = $('#jb'), idx = 0, byId = {};
  ACC.forEach(function (a) { byId[a.id] = a; });
  @if (session('status')) GkUi.toast(@json(session('status')), 2800); @endif
  @if (session('warning')) GkUi.toast(@json(session('warning')), 5200); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  var f2 = function (n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

  /* ---- الأسطر ---- */
  function rowEl(l) {
    var i = idx++, tr = document.createElement('tr'), a = byId[l.accounting_account_id || l.account_id];
    tr.innerHTML = '<td class="n"></td><td><input type="hidden" name="lines[' + i + '][accounting_account_id]" class="ja" value="' + (a ? a.id : '') + '">' +
      (l.line_id ? '<input type="hidden" name="lines[' + i + '][line_id]" value="' + l.line_id + '">' : '') +
      '<input class="jf-in jq" type="text" placeholder="ابحث بالكود أو الاسم…" value="' + (a ? a.c + ' · ' + a.n : '').replace(/"/g, '&quot;') + '"></td>' +
      '<td><input class="jf-in jd" type="text" maxlength="500" name="lines[' + i + '][description]" placeholder="بيان السطر (اختياري)"></td>' +
      '<td class="m"><input class="jf-in mono jm" type="text" inputmode="decimal" autocomplete="off" dir="ltr" lang="en" name="lines[' + i + '][debit]"></td>' +
      '<td class="m"><input class="jf-in mono jc" type="text" inputmode="decimal" autocomplete="off" dir="ltr" lang="en" name="lines[' + i + '][credit]"></td>' +
      '<td class="x"><button type="button" class="jf-x" tabindex="-1" title="حذف السطر">✕</button></td>';
    $('.jd', tr).value = l.description || ''; $('.jm', tr).value = l.debit || ''; $('.jc', tr).value = l.credit || '';
    jb.appendChild(tr); return tr;
  }
  function renum() { $$('#jb tr').forEach(function (r, k) { $('.n', r).textContent = k + 1; }); $('#lc').textContent = jb.children.length; }
  function isEmpty(r) { return !$('.ja', r).value && !$('.jd', r).value.trim() && !(+$('.jm', r).value) && !(+$('.jc', r).value); }
  function isDone(r) { return $('.ja', r).value && ((+$('.jm', r).value) > 0 || (+$('.jc', r).value) > 0); }
  function addRow(l) { var r = rowEl(l || {}); renum(); calc(); return r; }
  function totals() { var d = 0, c = 0; $$('#jb tr').forEach(function (r) { d += +$('.jm', r).value || 0; c += +$('.jc', r).value || 0; }); return [d, c]; }
  function calc() {
    var t = totals(), diff = Math.round((t[0] - t[1]) * 100) / 100, has = t[0] > 0 || t[1] > 0, ok = has && Math.abs(diff) <= 0.01;
    var full = $$('#jb tr').filter(isDone).length >= 2;
    $('#td').textContent = f2(t[0]); $('#tc').textContent = f2(t[1]); $('#tf').textContent = f2(diff);
    $('#tdiff').className = 'jf-tot ' + (ok ? 'ok' : (has ? 'bad' : ''));
    var can = ok && full;
    $('#bSave').classList.toggle('jf-dis', !can); var p = $('#bPost'); if (p) p.classList.toggle('jf-dis', !can);
  }
  function ensureTrailing() { var l = jb.lastElementChild; if (l && isDone(l)) addRow(); }
  jb.addEventListener('input', function (e) { if (e.target.classList.contains('jm') || e.target.classList.contains('jc')) { var v = e.target.value.replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }).replace(/[^0-9.]/g, ''); var p = v.split('.'); if (p.length > 2) v = p[0] + '.' + p.slice(1).join(''); if (v !== e.target.value) e.target.value = v; } calc(); if (e.target.classList.contains('jm') && +e.target.value) $('.jc', e.target.closest('tr')).value = ''; if (e.target.classList.contains('jc') && +e.target.value) $('.jm', e.target.closest('tr')).value = ''; calc(); ensureTrailing(); schedule(); });
  jb.addEventListener('click', function (e) { var b = e.target.closest('.jf-x'); if (b) { b.closest('tr').remove(); renum(); calc(); schedule(); } });
  $('#bAdd').addEventListener('click', function () { addRow(); });
  $('#bAdd10').addEventListener('click', function () { for (var i = 0; i < 10; i++) addRow(); });
  (INIT.length ? INIT : [{}, {}]).forEach(function (l) { rowEl(l); }); renum(); if (INIT.length) ensureTrailing(); renum(); calc();

  /* ---- منتقي الحساب ---- */
  var pop = document.createElement('div'); pop.className = 'jf-pop'; pop.hidden = true; document.body.appendChild(pop);
  var popIn = null, popSel = 0, popList = [];
  function showPop(inp) {
    popIn = inp; var q = inp.value.trim().toLowerCase();
    popList = ACC.filter(function (a) { return !q || a.c.indexOf(q) === 0 || (a.c + ' ' + a.n).toLowerCase().indexOf(q) > -1; }).slice(0, 60); popSel = 0;
    pop.innerHTML = popList.map(function (a, i) { return '<div data-i="' + i + '"' + (i === 0 ? ' class="on"' : '') + '><b>' + a.c + '</b>' + a.n + '</div>'; }).join('') || '<div class="lst-dim">لا نتائج</div>';
    var r = inp.getBoundingClientRect(); pop.style.left = r.left + 'px'; pop.style.top = (r.bottom + 2) + 'px'; pop.style.minWidth = Math.max(300, r.width) + 'px'; pop.hidden = false;
  }
  function hidePop() { pop.hidden = true; popIn = null; }
  function pick(i) {
    var a = popList[i]; if (!a || !popIn) return; var tr = popIn.closest('tr');
    $('.ja', tr).value = a.id; popIn.value = a.c + ' · ' + a.n; var inp = popIn; hidePop(); calc(); schedule(); ensureTrailing(); return inp;
  }
  jb.addEventListener('focusin', function (e) { if (e.target.classList.contains('jq')) { e.target.select(); showPop(e.target); } });
  jb.addEventListener('input', function (e) { if (e.target.classList.contains('jq')) { $('.ja', e.target.closest('tr')).value = ''; showPop(e.target); calc(); } });
  jb.addEventListener('focusout', function (e) { if (e.target.classList.contains('jq')) setTimeout(function () { if (document.activeElement !== e.target) { hidePop(); var tr = e.target.closest('tr'), a = byId[$('.ja', tr).value]; e.target.value = a ? a.c + ' · ' + a.n : ''; } }, 120); });
  pop.addEventListener('mousedown', function (e) { var d = e.target.closest('[data-i]'); if (d) { e.preventDefault(); var inp = pick(+d.dataset.i); if (inp) $('.jd', inp.closest('tr')).focus(); } });

  /* ---- لوحة المفاتيح داخل الشبكة ---- */
  var order = ['jq', 'jd', 'jm', 'jc'];
  jb.addEventListener('keydown', function (e) {
    var t = e.target, tr = t.closest('tr'); if (!tr) return;
    if (t.classList.contains('jq') && !pop.hidden) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); popSel = Math.max(0, Math.min(popList.length - 1, popSel + (e.key === 'ArrowDown' ? 1 : -1))); $$('div', pop).forEach(function (d, i) { d.classList.toggle('on', i === popSel); if (i === popSel) d.scrollIntoView({ block: 'nearest' }); }); return; }
      if (e.key === 'Enter' || e.key === 'Tab') { if (popList.length) { if (e.key === 'Enter') e.preventDefault(); var inp = pick(popSel); if (e.key === 'Enter' && inp) $('.jd', tr).focus(); } return; }
      if (e.key === 'Escape') { e.stopPropagation(); hidePop(); return; }
    }
    if ((e.ctrlKey || e.metaKey) && e.key === 'Delete') { e.preventDefault(); var nx = tr.nextElementSibling || tr.previousElementSibling; tr.remove(); renum(); calc(); schedule(); if (jb.children.length < 2) { addRow(); } if (nx) $('.jq', nx).focus(); return; }
    if (e.key === 'Enter') {
      e.preventDefault(); var cls = order.filter(function (c) { return t.classList.contains(c); })[0], k = order.indexOf(cls);
      if (k < 3) { $('.' + order[k + 1], tr).focus(); }
      else { var n = tr.nextElementSibling; if (!n) { if (isDone(tr)) n = addRow(); } if (n) $('.jq', n).focus(); }
    }
  });

  /* ---- التاريخ ---- */
  $('#j-date').addEventListener('input', function () { var el = this, d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });

  /* ---- الحفظ التلقائي (للمسودات) ---- */
  var tm = null, busy = false, again = false, final_ = false, asEl = $('#as');
  function setAs(msg, cls) { if (asEl) { asEl.textContent = msg; asEl.className = 'jf-as ' + (cls || ''); } }
  function dateIso() { return $('#j-date').value.replace(/\//g, '-'); }
  function collect() { return $$('#jb tr').filter(function (r) { return $('.ja', r).value; }).map(function (r) { return { accounting_account_id: $('.ja', r).value, description: $('.jd', r).value, debit: $('.jm', r).value || null, credit: $('.jc', r).value || null }; }); }
  function canAs() { return CAN_AS && /^\d{4}-\d{2}-\d{2}$/.test(dateIso()) && ($('#aid').value || $$('#jb tr').some(isDone)); }
  function autosave() {
    if (final_ || !canAs()) return; if (busy) { again = true; return; } busy = true; again = false; setAs('جاري الحفظ…');
    fetch(form.dataset.autosave, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': $('input[name=_token]', form).value },
      body: JSON.stringify({ autosave_entry_id: $('#aid').value || null, entry_date: dateIso(), description: $('#j-desc').value, lines: collect() }) })
      .then(function (r) { if (!r.ok) throw 0; return r.json(); })
      .then(function (d) { if (!d.saved) return; $('#aid').value = d.entry_id; setAs('حُفظ تلقائيًا ' + d.updated_at + ' — ' + d.entry_no, 'ok'); if (d.edit_url && location.pathname.indexOf('/create') > -1) history.replaceState({}, '', d.edit_url); })
      .catch(function () { setAs('تعذّر الحفظ التلقائي — ستُعاد المحاولة', 'err'); again = true; })
      .then(function () { busy = false; if (again && !final_) setTimeout(autosave, 3000); });
  }
  function schedule() { if (final_ || !canAs()) return; clearTimeout(tm); setAs('تغييرات بانتظار الحفظ…'); tm = setTimeout(autosave, 650); }
  $('#j-date').addEventListener('input', schedule); $('#j-desc').addEventListener('input', schedule);

  /* ---- الإرسال ---- */
  var wantPost = false;
  function submit(post) {
    if ($('#bSave').classList.contains('jf-dis')) { GkUi.toast('القيد غير متوازن أو ينقصه سطران مكتملان', 2400); return; }
    wantPost = post; if (typeof form.requestSubmit === 'function') form.requestSubmit(); else form.submit();
  }
  $('#bSave').addEventListener('click', function (e) { e.preventDefault(); submit(false); });
  var bp = $('#bPost'); if (bp) bp.addEventListener('click', function (e) { e.preventDefault(); submit(true); });
  form.addEventListener('submit', function () {
    final_ = true; clearTimeout(tm);
    $('#j-date').value = dateIso();
    $$('#jb tr').forEach(function (r) { if (isEmpty(r)) r.remove(); });
    var tp = $('#thenPost'); tp.disabled = !wantPost; tp.value = wantPost ? '1' : '0';
  });

  /* ---- استيراد + مفاتيح عامة ---- */
  var di = $('#dlgImp'); if (di) { $('#bImp').addEventListener('click', function () { di.hidden = false; }); $('#impX').addEventListener('click', function () { di.hidden = true; }); }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (di && !di.hidden) { di.hidden = true; return; } if (!pop.hidden) return; location.href = $('#bBack').href; return; }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); submit(false); }
    else if (e.key === 'F9' && bp) { e.preventDefault(); submit(true); }
  });
  var first = $('.jq', jb.firstElementChild); if (first && !INIT.length) first.focus(); else if (!INIT.length) { $('#j-date').focus(); }
});
</script>
@endpush

@extends('v2.layouts.gk')
{{-- V2 · صلاحيات دور — بنمط القوائم المعتمد: شريط (اسم الدور + ملخص) + تبويبات المجموعات + مصفوفة صلاحيات واحدة بترويسة ثابتة. $role $pages $groups $actions $pageActions --}}
@php
    $byGroup = collect($pages)->map(fn ($p, $k) => array_merge($p, ['key' => $k]))->groupBy('group');
    $shown = collect($groups)->filter(fn ($gl, $gk) => isset($byGroup[$gk]));
    $nPages = $byGroup->flatten(1)->count();
    $empN = $role->employees()->count();
@endphp
@push('head')
<style>
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root{--tt:#0b7285}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0;background:#fff}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}.gk-root .lst-scroll:focus{outline:none}
.gk-root .rl-head{display:flex;gap:14px;align-items:flex-end;padding:8px 10px;border-bottom:1px solid var(--c-line);background:#fff;flex-wrap:wrap}
.gk-root .rl-head .rl-f{display:flex;flex-direction:column;gap:3px;min-width:260px}
.gk-root .rl-head label{font-size:12px;font-weight:700;color:var(--c-muted)}.gk-root .rl-head label i{color:#c4293a;font-style:normal}
.gk-root .rl-head input[type=text]{height:28px;border:1px solid #8f9aab;border-radius:3px;padding:0 8px;font:inherit;font-size:13px;background:#fff;user-select:text}
.gk-root .rl-head input[type=text]:focus{outline:0;border-color:#155eef;box-shadow:0 0 0 2px #e8f0ff}
.gk-root .rl-st{display:flex;gap:0;margin-inline-start:auto;border:1px solid var(--c-line);border-radius:4px}
.gk-root .rl-st>div{padding:5px 16px;border-inline-start:1px solid var(--c-line);font-size:12px;color:var(--c-muted);display:flex;gap:8px;align-items:baseline}
.gk-root .rl-st>div:first-child{border-inline-start:0}.gk-root .rl-st b{font-size:15px;color:var(--c-ink)}
.gk-root .rl-err{margin:8px 10px 0;padding:6px 10px;background:#fdecec;border:1px solid #f3b5ba;color:#a4202f;font-size:12.5px;border-radius:3px}
.gk-root #mx th.c,.gk-root #mx td.c{text-align:center;width:86px}
.gk-root #mx thead th label{display:inline-flex;gap:5px;align-items:center;cursor:pointer;font-weight:700}
.gk-root #mx tr.rl-g td{background:#e6f4f7;color:#0b7285;font-weight:700;padding-block:5px;border-top:1px solid #b9dde4}
.gk-root #mx td.pg label{display:inline-flex;gap:7px;align-items:center;cursor:pointer;margin:0}
.gk-root #mx input[type=checkbox]{width:15px;height:15px;accent-color:#0b7285;cursor:pointer;margin:0}
.gk-root #mx tr.lst-row:hover td{background:#f5fbfc}
.gk-root #mx tr.rl-has td.pg{font-weight:700}
.gk-root .lst-tab{flex:none}.gk-root .lst-tabs{overflow-x:auto}
</style>
@endpush
@section('title', 'صلاحيات الدور: '.$role->name)
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('employees.index') }}" class="cmp-bar__sec" aria-label="الموظفون"><i data-ic="users" data-s="16"></i><span>الموظفون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('roles.index') }}" class="cmp-bar__page">الأدوار والصلاحيات</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $role->name }}</span> <span class="lst-count"><b class="mono">{{ $empN }}</b>موظف</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts" id="bar">
        <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('roles.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        <span class="dv-sep" aria-hidden="true"></span>
        <button type="submit" form="fRole" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ الصلاحيات <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  @if ($errors->any())<div class="rl-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fRole" method="POST" action="{{ route('roles.update', $role) }}" style="display:contents">@csrf @method('PUT')
    <div class="rl-head">
      <div class="rl-f"><label for="rn">اسم الدور <i>*</i></label><input id="rn" type="text" name="name" required value="{{ old('name', $role->name) }}"></div>
      <div class="rl-st"><div>صفحات بصلاحيات <b class="mono" id="nSel">0</b> <span>من {{ $nPages }}</span></div><div>صلاحيات ممنوحة <b class="mono" id="nChk">0</b></div></div>
    </div>
    <div class="lst-tabs" role="group" aria-label="المجموعة"><div class="lst-seg" id="tabs">
      <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">الكل <b>{{ $nPages }}</b></button>
      @foreach ($shown as $gk => $gl)<button type="button" class="lst-tab" data-v="{{ $gk }}" aria-pressed="false">{{ $gl }} <b>{{ $byGroup[$gk]->count() }}</b></button>@endforeach
    </div></div>
    <div class="lst-body"><section class="lst-card" aria-label="مصفوفة الصلاحيات">
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        <table class="ui-table lst-grid" id="mx">
          <thead><tr><th class="lst-grow">الصفحة</th>@foreach ($actions as $ak => $al)<th class="c"><label title="تحديد العمود كله (للمعروض)"><input type="checkbox" data-col="{{ $ak }}"> {{ $al }}</label></th>@endforeach</tr></thead>
          <tbody id="tb">
          @foreach ($shown as $gk => $gl)
            <tr class="rl-g" data-g="{{ $gk }}"><td colspan="{{ count($actions) + 1 }}">{{ $gl }}</td></tr>
            @foreach ($byGroup[$gk] as $pg)
              <tr class="lst-row" data-g="{{ $gk }}"><td class="lst-grow pg"><label><input type="checkbox" data-row-toggle title="تحديد كل صلاحيات هذي الصفحة"> {{ $pg['label'] }}</label></td>
                @foreach ($actions as $ak => $al)<td class="c"><input type="checkbox" name="pages[{{ $pg['key'] }}][]" value="{{ $ak }}" data-rc data-a="{{ $ak }}" @checked(in_array($ak, $pageActions[$pg['key']] ?? [], true)) aria-label="{{ $al }} — {{ $pg['label'] }}"></td>@endforeach</tr>
            @endforeach
          @endforeach
          </tbody>
        </table>
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo"></span><span class="lst-foot__sp"></span><span class="lst-foot__note">حدّد الصفحة لمنح كل صلاحياتها، أو العمود لمنح الصلاحية لكل الصفحات المعروضة.</span></div>
    </section></div>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var tab = '';
  function visRows() { return $$('#tb tr.lst-row').filter(function (r) { return !r.hidden; }); }
  function count() {
    var pagesSel = 0, chk = 0;
    $$('#tb tr.lst-row').forEach(function (r) { var n = r.querySelectorAll('[data-rc]:checked').length; chk += n; if (n) pagesSel++; r.classList.toggle('rl-has', n > 0); });
    $('#nSel').textContent = pagesSel; $('#nChk').textContent = chk;
    $('#finfo').textContent = visRows().length + ' صفحة معروضة';
  }
  function colState() { $$('[data-col]').forEach(function (h) { var cs = visRows().map(function (r) { return r.querySelector('[data-a="' + h.dataset.col + '"]'); }); h.checked = cs.length > 0 && cs.every(function (c) { return c.checked; }); }); }
  $$('#tb tr.lst-row').forEach(function (r) {
    var t = r.querySelector('[data-row-toggle]'), cs = [].slice.call(r.querySelectorAll('[data-rc]'));
    function s() { t.checked = cs.every(function (c) { return c.checked; }); }
    t.addEventListener('change', function () { cs.forEach(function (c) { c.checked = t.checked; }); count(); colState(); });
    cs.forEach(function (c) { c.addEventListener('change', function () { s(); count(); colState(); }); }); s();
  });
  $$('[data-col]').forEach(function (h) { h.addEventListener('change', function () { var on = h.checked; visRows().forEach(function (r) { var c = r.querySelector('[data-a="' + h.dataset.col + '"]'); c.checked = on; c.dispatchEvent(new Event('change')); }); }); });
  function apply() { $$('#tb tr').forEach(function (r) { r.hidden = !!tab && r.dataset.g !== tab; }); count(); colState(); }
  $('#tabs').addEventListener('click', function (e) { var b = e.target.closest('.lst-tab'); if (!b) return; tab = b.dataset.v; $$('#tabs .lst-tab').forEach(function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); });
  apply();
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'صلاحيات الدور: {{ $role->name }}' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); $('#fRole').requestSubmit(); }
    else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href;
  });
});
</script>
@endpush

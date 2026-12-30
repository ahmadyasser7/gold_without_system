{{-- V2 · صفحة القسم — نسخة طبق الأصل من «الصفحة الرئيسية للقسم» في غيارك (company/partials/section-home.blade.php + company-section-home.css، التصميم C):
     نفس الأصناف cmp-sh__* ونفس الأيقونات. المتغيرات: $section, $pages, $today, $recent, $primary, $counters --}}
@extends('v2.layouts.gk')

@section('title', $section['label'])

@php
    $icons = [
        'pos' => 'M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6', 'doc' => 'M6 3h9l4 4v14H6z M14 3v5h5 M9 12h6 M9 16h4',
        'undo' => 'M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4', 'tag' => 'M3 12V4h8l10 10-8 8z M7.5 7.5h.01',
        'upload' => 'M12 16V4 M7 9l5-5 5 5 M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3', 'inbox' => 'M12 3v8 M9 8l3 3 3-3 M3 14h5l1 3h6l1-3h5 M3 14v6h18v-6',
        'outbox' => 'M12 11V3 M9 6l3-3 3 3 M3 14h5l1 3h6l1-3h5 M3 14v6h18v-6', 'layers' => 'M12 3l9 5-9 5-9-5z M3 12.5l9 5 9-5 M3 16.5l9 5 9-5',
        'box' => 'M21 8l-9-5-9 5 9 5 9-5z M3 8v8l9 5 9-5V8 M12 13v8', 'ware' => 'M3 21V9l9-5 9 5v12 M7 21v-8h10v8 M7 17h10',
        'list' => 'M8 6h13 M8 12h13 M8 18h13 M3.5 6h.01 M3.5 12h.01 M3.5 18h.01', 'scale' => 'M12 3v18 M6 7h12 M6 7l-3 7a3.4 3.4 0 0 0 6 0z M18 7l-3 7a3.4 3.4 0 0 0 6 0z M8 21h8',
        'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 21a7 7 0 0 1 14 0 M16 3.5a4 4 0 0 1 0 7.5 M22 21a7 7 0 0 0-4-6.3',
        'truck' => 'M2 6h12v10H2z M14 10h4l3 3v3h-7 M6.5 19a1.6 1.6 0 1 0 0-.01 M17.5 19a1.6 1.6 0 1 0 0-.01',
        'wallet' => 'M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a1 1 0 0 1 1-1h13v3 M16 13.5h2', 'book' => 'M5 4h12a2 2 0 0 1 2 2v14H7a2 2 0 0 1-2-2z M5 18a2 2 0 0 1 2-2h12 M9 8h6',
        'bank' => 'M3 10l9-6 9 6 M5 10v8 M9.5 10v8 M14.5 10v8 M19 10v8 M3 21h18', 'cash' => 'M3 7h18v10H3z M12 14.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z M6 10v.01 M18 14v.01',
        'chart' => 'M3 3v18h18 M7 15l4-4 3 3 6-6', 'report' => 'M6 3h9l4 4v14H6z M14 3v5h5 M9 13h7 M9 17h5', 'calc' => 'M6 3h12v18H6z M9 7h6 M9 12h.01 M12 12h.01 M15 12h.01 M9 16h.01 M12 16h.01 M15 16h.01',
        'grid' => 'M4 4h7v7H4z M13 4h7v7h-7z M4 13h7v7H4z M13 13h7v7h-7z', 'plus' => 'M12 5v14 M5 12h14', 'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm9 3-4.3-4.3',
        'star' => 'M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z', 'chev-left' => 'm15 6-6 6 6 6',
        'gear' => 'M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'tree' => 'M4 4h6v5H4z M14 10h6v5h-6z M14 17h6v4h-6z M7 9v9.5h7 M7 12.5h7', 'swap' => 'M7 4 3 8l4 4 M3 8h14 M17 20l4-4-4-4 M21 16H7',
        'card' => 'M3 6h18v12H3z M3 10h18 M7 15h3', 'id' => 'M4 5h16v14H4z M9 11a2 2 0 1 0 0-.01 M5.8 16.5a3.4 3.4 0 0 1 6.4 0 M14 10h4 M14 14h4',
        'payroll' => 'M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z M9 8h6 M9 12h6 M9 16h3', 'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3 2',
        'store' => 'M4 9l1.5-5h13L20 9 M4 9v11h16V9 M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0 M10 20v-5h4v5',
        'building' => 'M4 21V5l8-2 8 2v16 M9 9h.01 M15 9h.01 M9 13h.01 M15 13h.01 M10 21v-4h4v4', 'user' => 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21a8 8 0 0 1 16 0',
        'archive' => 'M3 4h18v4H3z M5 8v12h14V8 M10 12h4', 'ushield' => 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M3 21a7 7 0 0 1 10-6.3 M18 13l4 1.5V17c0 2.5-1.8 3.8-4 4.5-2.2-.7-4-2-4-4.5v-2.5z',
        'percent' => 'M19 5L5 19 M7 7.5h.01 M17 16.5h.01', 'lock' => 'M6 11h12v9H6z M8 11V7a4 4 0 0 1 8 0v4', 'printer' => 'M7 9V3h10v6 M7 17H4v-8h16v8h-3 M7 14h10v7H7z',
        'sparkle' => 'M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z M19 16v4 M17 18h4', 'hourglass' => 'M6 3h12 M6 21h12 M7 3c0 5 5 6 5 9s-5 4-5 9 M17 3c0 5-5 6-5 9s5 4 5 9',
        'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4', 'sliders' => 'M4 7h10 M18 7h2 M4 17h2 M10 17h10 M16 5v4 M8 15v4',
        'flame' => 'M12 3c1 4 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 0-4 0-6 1-9z', 'barcode' => 'M4 5v14 M7 5v14 M11 5v14 M14 5v14 M18 5v14 M20 5v14',
        'history' => 'M3 12a9 9 0 1 0 3-6.7 M3 4v5h5 M12 8v4l3 2', 'trend' => 'M3 17l6-6 4 4 8-8 M15 7h6v6', 'gem' => 'M6 4h12l3 5-9 12L3 9z M3 9h18',
        'coins' => 'M12 6a6 3 0 1 0 0 .01 M6 6v6c0 1.7 2.7 3 6 3s6-1.3 6-3V6 M6 12v6c0 1.7 2.7 3 6 3s6-1.3 6-3v-6', 'calendar' => 'M4 6h16v14H4z M4 10h16 M8 3v5 M16 3v5',
        'globe' => 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z M3 12h18 M12 3a14 14 0 0 1 0 18 M12 3a14 14 0 0 0 0 18',    ];
    $byRoute = [
        'sales-invoices.index' => 'doc', 'sales-returns.index' => 'undo', 'price-quotes.index' => 'tag', 'price-quote-returns.index' => 'undo', 'customer-reservations.index' => 'wallet',
        'quotations.index' => 'upload', 'quotation-returns.index' => 'undo', 'purchase-invoices.index' => 'doc', 'purchase-returns.index' => 'undo', 'purchase-vouchers.index' => 'inbox',
        'offer-vouchers.index' => 'upload', 'offer-returns.index' => 'undo', 'items.index' => 'box', 'categories.index' => 'layers', 'warehouses.index' => 'ware', 'stocktakes.index' => 'list',
        'weight-stocktakes.index' => 'scale', 'customers.index' => 'users', 'suppliers.index' => 'truck', 'accounting.accounts.index' => 'book', 'accounting.journal-entries.index' => 'doc',
        'accounting.cash-accounts.index' => 'wallet', 'accounting.receipt-vouchers.index' => 'inbox', 'accounting.payment-vouchers.index' => 'outbox', 'accounting.cash-transfers.index' => 'swap', 'accounting.expenses.index' => 'outbox',
        'accounting.accounts.index' => 'tree', 'accounting.reports.trial-balance' => 'scale', 'accounting.reports.balance-sheet' => 'bank', 'accounting.reports.income-statement' => 'trend',
        'accounting.reports.cash-flow' => 'cash', 'accounting.reports.general-ledger' => 'book', 'accounting.reports.party-balances' => 'users', 'accounting.reports.control-report' => 'shield',
        'unpaid-items.index' => 'hourglass', 'customer-payouts.index' => 'outbox', 'variant-prices.index' => 'coins', 'gold-balances.index' => 'coins', 'gold-scraps.index' => 'flame',
        'print-cards.index' => 'barcode', 'variant-definitions.index' => 'sliders', 'ai-images.index' => 'sparkle', 'opening-balances.index' => 'wallet', 'customer-statement' => 'report', 'supplier-statement' => 'report',
        'reports.consignment' => 'upload', 'reports.purchases' => 'cart', 'reports.sales-profit' => 'trend', 'reports.inventory' => 'box', 'reports.offer-vouchers' => 'tag', 'reports.stock-balances' => 'layers',
        'reports.item-movements' => 'history', 'reports.stock-turnover' => 'trend', 'reports.daily-closing.index' => 'lock', 'reports.aging' => 'hourglass', 'reports.exhibitions' => 'building',
        'reports.commissions' => 'percent', 'reports.weight-balances' => 'scale', 'reports.weight-purchases' => 'cart', 'reports.weight-sales' => 'trend', 'reports.weight-offers' => 'tag',
        'reports.gold-weight' => 'scale', 'reports.vat' => 'percent', 'reports.vat-sales-detail' => 'report', 'reports.vat-purchases-detail' => 'report', 'reports.gold-sales' => 'chart', 'reports.scrap' => 'scale', 'reports.vat-return' => 'percent', 'reports.daily-activity' => 'calendar',
        'reports.daily-position' => 'chart', 'reports.walk-in-patterns' => 'history', 'employees.reports' => 'chart', 'payroll-runs.index' => 'payroll', 'employees.index' => 'id', 'roles.index' => 'ushield',
        'employees.advances' => 'wallet', 'employee-statement' => 'report', 'settings.payroll-accounts' => 'calc', 'exhibitions.index' => 'store', 'ecommerce.index' => 'globe',
        'settings.general' => 'gear', 'settings.navigation' => 'list', 'settings.numbering' => 'calc', 'settings.sales-defaults' => 'cash', 'settings.printing' => 'printer', 'settings.card-types.index' => 'card',
        'settings.card-designs.index' => 'tag', 'settings.printers.index' => 'printer', 'settings.activity-log' => 'history', 'settings.ai-image-generation' => 'sparkle', 'settings.features' => 'grid',
        'settings.backups' => 'archive', 'workspaces.choose' => 'building',    ];
    $svg = fn (string $n, int $s = 17, float $w = 1.8) => '<svg class="ui-icon" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" stroke-width="'.$w.'" aria-hidden="true" focusable="false"><path d="'.($icons[$n] ?? $icons['doc']).'"></path></svg>';
    $n = count($pages);
    $pagesWord = $n === 1 ? 'صفحة واحدة' : ($n === 2 ? 'صفحتان' : ($n <= 10 ? $n.' صفحات' : $n.' صفحة'));
    $hasSide = (bool) ($today || $recent);
    $sectionIcon = $icons['grid'];
@endphp

@push('head')
<style>
/* الصفحة تتمرر داخليًا (النافذة ثابتة) — كما في مضيف غيارك */
.gk-root .pv2 .cmp-shell__main:has(>.cmp-sh){overflow:auto}
[hidden]{display:none!important}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:{{ $section['color'] }}" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec"><span>لوحة التحكم</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('sections.show', $section['key']) }}" class="cmp-bar__page" aria-current="page">{{ $section['label'] }}</a>
  </div>
</nav>
@endsection

@section('gk_main')
<section class="cmp-sh" id="page" style="--sec: {{ $section['color'] }}" aria-labelledby="cmp-sh-title" dir="rtl">
  <header class="cmp-sh__head">
    <h1 id="cmp-sh-title" class="cmp-sh__title">{{ $section['label'] }}</h1>
    <span class="cmp-sh__cnt" id="shCnt">{{ $pagesWord }}</span>
    <span class="cmp-sh__sp"></span>
    @if ($primary)<a href="{{ $primary['url'] }}" class="cmp-sh__primary" id="secNew" data-stop>{!! $svg('plus', 15, 2.2) !!}{{ $primary['label'] }}</a>@endif
    <label class="cmp-sh__srch">{!! $svg('search', 16) !!}
      <input type="search" id="secQ" placeholder="ابحث في صفحات {{ $section['label'] }}" aria-label="ابحث في صفحات {{ $section['label'] }}" autocomplete="off"></label>
  </header>

  <div class="cmp-sh__cols {{ $hasSide ? '' : 'is-solo' }}">
    <div class="cmp-sh__pg">
      <h2 class="cmp-sh__t">صفحات {{ $section['label'] }}</h2>
      <div class="cmp-sh__list" id="secList">
        @foreach ($pages as $p)
          @php $ic = $byRoute[$p['route'] ?? ''] ?? 'doc'; $ct = $counters[$p['route'] ?? ''] ?? null; @endphp
          <div class="cmp-sh__row" data-sh-row data-sh-name="{{ $p['label'].' '.$p['desc'] }}">
            <button type="button" class="cmp-sh__fav" data-fav-url="{{ parse_url($p['url'], PHP_URL_PATH) }}" data-fav-title="{{ $p['label'] }}" aria-pressed="false" aria-label="تثبيت {{ $p['label'] }} في المفضلة">{!! $svg('star', 16) !!}</button>
            <a href="{{ $p['url'] }}" class="cmp-sh__a" data-stop>
              <span class="cmp-sh__ico">{!! $svg($ic) !!}</span>
              <span class="cmp-sh__tx"><b>{{ $p['label'] }}</b>@if ($p['desc'])<small>{{ $p['desc'] }}</small>@endif</span>
              @if ($ct && $ct['n'] > 0)<span class="cmp-sh__ct"><span class="cmp-sh__cn">{{ $ct['n'] }}</span><span class="cmp-sh__cl">{{ $ct['l'] }}</span></span>@endif
            </a>
          </div>
        @endforeach
        <p class="cmp-sh__empty" id="secNone" hidden>لا صفحات تطابق بحثك.</p>
      </div>
    </div>

    @if ($hasSide)
    <aside class="cmp-sh__side" aria-label="ملخص {{ $section['label'] }}">
      @if ($today)
      <section class="cmp-sh__box">
        <h2 class="cmp-sh__t">اليوم في {{ $section['label'] }}</h2>
        <div class="cmp-sh__kg">
          @foreach ($today as [$l, $v])
            @php $unit = str_ends_with($v, ' ر.س') ? 'ر.س' : null; $val = $unit ? substr($v, 0, -strlen(' ر.س')) : $v; @endphp
            <div class="cmp-sh__kc"><span class="cmp-sh__kl">{{ $l }}</span><span class="cmp-sh__kv">{{ $val }}@if ($unit)<small>{{ $unit }}</small>@endif</span></div>
          @endforeach
        </div>
      </section>
      @endif
      @if ($recent)
      <section class="cmp-sh__box">
        <h2 class="cmp-sh__t">آخر النشاط</h2>
        <ul class="cmp-sh__acts">
          @foreach ($recent as $r)
            <li class="cmp-sh__ac"><a href="{{ $r['url'] }}" data-stop style="display:contents">
              <span class="cmp-sh__at"><b>{{ $r['title'] }}</b><small>{{ $r['sub'] }}@if ($r['draft']) · مسودة @endif</small></span>
              @if ($r['value'] !== '')<span class="cmp-sh__am">{{ $r['value'] }}</span>@endif
              <span class="cmp-sh__tm" dir="ltr">{{ $r['date'] }}</span></a></li>
          @endforeach
        </ul>
      </section>
      @endif
    </aside>
    @endif
  </div>
</section>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">/</kbd> بحث في الصفحات</span>
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>
  <span><kbd dir="ltr">Enter</kbd> فتح</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var q = document.getElementById('secQ'), rows = [].slice.call(document.querySelectorAll('#secList [data-sh-row]')), none = document.getElementById('secNone'), cnt = document.getElementById('shCnt');
  var norm = function (s) { return (s || '').replace(/[\u064B-\u065F]/g, '').replace(/[أإآ]/g, 'ا').replace(/ؤ/g, 'و').replace(/ئ/g, 'ي').toLowerCase(); };
  var vis = function () { return rows.filter(function (r) { return !r.hidden; }); };
  function filter() {
    var t = norm(q.value.trim());
    rows.forEach(function (r) { r.hidden = !!t && norm(r.dataset.shName).indexOf(t) === -1; });
    none.hidden = vis().length > 0;
  }
  q.addEventListener('input', filter);
  q.addEventListener('keydown', function (e) {
    var v = vis();
    /* الحقل للتصفية فقط: Enter لا يفتح أي صفحة ولا ينقل التركيز؛ التنقّل للنتائج بالسهم ↓ */
    if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); }
    else if (e.key === 'ArrowDown' && v[0]) { e.preventDefault(); v[0].querySelector('a').focus(); }
  });
  document.getElementById('secList').addEventListener('keydown', function (e) {
    var a = document.activeElement.closest && document.activeElement.closest('a'); if (!a) return;
    var v = vis().map(function (r) { return r.querySelector('a'); }), i = v.indexOf(a);
    if (e.key === 'ArrowDown') { e.preventDefault(); if (v[i + 1]) v[i + 1].focus(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (i > 0) v[i - 1].focus(); else q.focus(); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement !== q && !/input|textarea|select/i.test((document.activeElement || {}).tagName || '')) { e.preventDefault(); q.focus(); q.select(); }
  });
  /* نجمة المفضلة: نفس مخزن المضيف (v2.fav.<workspace>) */
  var H = (window.parent && window.parent !== window && window.parent.V2) ? window.parent.V2 : null;
  var KEY = 'v2.fav.' + (document.body.dataset.v2Ws || (H && H.ws) || '0');
  function favs() { try { var f = JSON.parse(localStorage.getItem(KEY) || '[]'); return Array.isArray(f) ? f : []; } catch (e) { return []; } }
  var stars = [].slice.call(document.querySelectorAll('.cmp-sh__fav'));
  function paint() { var l = favs(); stars.forEach(function (b) { b.setAttribute('aria-pressed', String(l.some(function (f) { return f.url === b.dataset.favUrl; }))); }); }
  stars.forEach(function (b) { b.addEventListener('click', function (e) {
    e.preventDefault(); e.stopPropagation();
    var l = favs(), i = l.findIndex(function (f) { return f.url === b.dataset.favUrl; });
    if (i >= 0) l.splice(i, 1); else l.push({ url: b.dataset.favUrl, title: b.dataset.favTitle });
    try { localStorage.setItem(KEY, JSON.stringify(l)); } catch (x) { /* no-op */ }
    paint(); if (window.appToast) window.appToast(i >= 0 ? 'أُزيلت من المفضلة' : 'أُضيفت إلى المفضلة');
  }); });
  paint();
  if (!(window.GkUi && GkUi.dialogOpen && GkUi.dialogOpen())) q.focus();
});
</script>
@endpush

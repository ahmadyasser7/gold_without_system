{{-- ترويسة سند نقل القطع (تتكرر بكل صفحة) + شريط البيانات. الحقول contenteditable ومتزامنة عبر data-hdr-field (انظر سكربت transfer-voucher-layout). --}}
@php
    $hf = fn (string $key) => ($hdr[$key] ?? '') === '' ? ' is-blank' : '';
    $rowEmpty = fn (string $key) => ($hdr[$key] ?? '') === '' ? ' is-empty' : '';
    // $editable يُمرَّر صراحة من المستدعي (transfer-voucher-pages.blade.php) — 3 سياقات:
    // طباعة مفردة حية عادية (true)، نسخة معتمدة frozen (false)، طباعة مجمّعة/حزمة (false).
    // الاعتماد على $frozen وحده هنا كان يترك حقول الحزمة contenteditable="true" خطأً
    // (الحزمة غير مجمَّدة لكنها أيضًا غير تفاعلية-فردية). fallback دفاعي فقط لو استُدعي
    // هذا الـpartial مستقبلًا بدون تمرير $editable صراحة.
    $editable = $editable ?? ! ($frozen ?? false);
    $ce = $editable ? ' contenteditable="true"' : '';
@endphp
<header class="lh">
    <div class="co ar" dir="rtl">
        <div class="co-name hf{{ $hf('name_ar') }}{{ $rowEmpty('name_ar') }}" data-hdr-row="name_ar" data-hdr-field="name_ar" data-ph="اسم الشركة"{!! $ce !!} spellcheck="false" dir="auto">{{ $hdr['name_ar'] }}</div>
        <div class="ln{{ $rowEmpty('cr') }}" data-hdr-row="cr">السجل التجاري: <b class="num hf{{ $hf('cr') }}" data-hdr-field="cr" data-ph="اكتب السجل التجاري"{!! $ce !!} spellcheck="false" dir="ltr">{{ $hdr['cr'] }}</b></div>
        <div class="ln{{ $rowEmpty('vat') }}" data-hdr-row="vat">الرقم الضريبي: <b class="num hf{{ $hf('vat') }}" data-hdr-field="vat" data-ph="اكتب الرقم الضريبي"{!! $ce !!} spellcheck="false" dir="ltr">{{ $hdr['vat'] }}</b></div>
        <div class="ln{{ $rowEmpty('addr_ar') }}" data-hdr-row="addr_ar">العنوان: <b class="hf{{ $hf('addr_ar') }}" data-hdr-field="addr_ar" data-ph="اكتب العنوان"{!! $ce !!} spellcheck="false" dir="auto">{{ $hdr['addr_ar'] }}</b></div>
        <div class="ln{{ $rowEmpty('mobile') }}" data-hdr-row="mobile">الجوال: <b class="num hf{{ $hf('mobile') }}" data-hdr-field="mobile" data-ph="اكتب رقم الجوال"{!! $ce !!} spellcheck="false" dir="ltr">{{ $hdr['mobile'] }}</b></div>
    </div>
    <div class="logo-cell" data-hdr-row="logo">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="" class="logo-img" style="max-height: {{ $logoSize }}px; max-width: {{ $logoSize }}px;">
        @endif
    </div>
    <div class="co en" lang="en" dir="ltr">
        <div class="co-name hf{{ $hf('name_en') }}{{ $rowEmpty('name_en') }}" data-hdr-row="name_en" data-hdr-field="name_en" data-ph="Company name"{!! $ce !!} spellcheck="false" dir="auto">{{ $hdr['name_en'] }}</div>
        <div class="ln{{ $rowEmpty('cr') }}" data-hdr-row="cr">C.R. No.: <b class="num hf{{ $hf('cr') }}" data-hdr-field="cr" data-ph="Enter C.R. No."{!! $ce !!} spellcheck="false" dir="ltr">{{ $hdr['cr'] }}</b></div>
        <div class="ln{{ $rowEmpty('vat') }}" data-hdr-row="vat">VAT No.: <b class="num hf{{ $hf('vat') }}" data-hdr-field="vat" data-ph="Enter VAT No."{!! $ce !!} spellcheck="false" dir="ltr">{{ $hdr['vat'] }}</b></div>
        <div class="ln{{ $rowEmpty('addr_en') }}" data-hdr-row="addr_en">Address: <b class="hf{{ $hf('addr_en') }}" data-hdr-field="addr_en" data-ph="Enter address"{!! $ce !!} spellcheck="false" dir="auto">{{ $hdr['addr_en'] }}</b></div>
        <div class="ln{{ $rowEmpty('mobile') }}" data-hdr-row="mobile">Mobile: <b class="num hf{{ $hf('mobile') }}" data-hdr-field="mobile" data-ph="Enter mobile"{!! $ce !!} spellcheck="false" dir="ltr">{{ $hdr['mobile'] }}</b></div>
    </div>
</header>

<dl class="meta3">
    <div><dt>رقم السند</dt><dd class="mono">{{ $voucher->voucher_no }}</dd></div>
    <div><dt>المعرض</dt><dd>{{ $exhibition->name }}</dd></div>
    <div><dt>التاريخ</dt><dd class="num"><bdi dir="ltr">{{ $voucher->voucher_date?->format('Y/m/d') }}</bdi></dd></div>
</dl>

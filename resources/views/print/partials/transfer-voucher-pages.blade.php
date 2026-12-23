{{--
    صفحات (.sheet) سند نقل/جرد/مرتجع واحد — مستخرجة من transfer-voucher-layout.blade.php
    (المرحلة 4: الطباعة المجمّعة) لتصلح للاستدعاء عدة مرات بنفس المستند (سند واحد لكل
    استدعاء). **لا تحتوي على حاوية `.stage`/`.pages` نفسها** — المستدعي (الطباعة المفردة
    أو الطباعة المجمّعة) هو من يوفر حاوية `.pages` واحدة تلف كل الاستدعاءات، وإلا تنكسر
    فواصل الصفحات (break-after: page بكل .sheet ما عدا الأخير بكل المستند).

    المدخلات المطلوبة: $voucher, $lines, $title, $config, $setting, $exhibition, $illustrated.
    اختياري: $frozen (افتراضي false — نسخة معتمدة مجمَّدة، راجع ExhibitionPrintSnapshotController)،
    $originCountry (افتراضي null — لو مُمرَّر [وضع الطباعة المجمّعة] يُعرض بلد المنشأ كنص بسيط
    بقيمته بدل قائمة الاختيار التفاعلية الفردية، ويُحدَّث لاحقًا بجافاسكربت من القائمة
    المشتركة بأعلى صفحة الحزمة).
    بوضع frozen تُقرأ أيضًا (عبر مشاركة نطاق المتغيرات التلقائية بـ@include) المتغيرات
    $isTransfer, $frozenHeader, $frozenLogoUrl من القالب المستدعي — نفس ما كان يحدث قبل
    الاستخراج.
--}}
@php
    $frozen = $frozen ?? false;
    $originCountry = $originCountry ?? null;
    $bundleOrigin = ! $frozen && $originCountry !== null;

    // ثلاث سياقات فقط قابلة للتحرير بالترويسة: الطباعة المفردة الحية العادية.
    // frozen (نسخة معتمدة) وbundle (طباعة مجمّعة) كلاهما قراءة فقط — يُمرَّر صراحة
    // لـtransfer-voucher-header.blade.php بدل الاعتماد على $frozen وحده هناك (كان
    // يترك حقول الحزمة contenteditable="true" فعليًا رغم عدم وجود أي واجهة تحرير).
    $editable = ! $frozen && ! $bundleOrigin;

    $isTransfer = $frozen ? (bool) ($isTransfer ?? false) : $voucher->isTransfer();
    $qtyOf = fn ($product) => $isTransfer ? max(1, (int) ($product->quantity ?? 1)) : 1;

    // ---- الإجماليات (الأوزان × الكمية) ----
    $totalCount = $lines->sum(fn ($l) => $qtyOf($l->exhibitionProduct));
    $totalGold = $lines->sum(fn ($l) => (float) $l->exhibitionProduct->weight_g * $qtyOf($l->exhibitionProduct));
    $totalDiamond = $lines->sum(fn ($l) => (float) $l->exhibitionProduct->diamond_weight * $qtyOf($l->exhibitionProduct));
    $karats = $lines->map(fn ($l) => trim((string) $l->exhibitionProduct->karat))->filter(fn ($k) => $k !== '')->unique()->values();
    $karatTotal = $karats->count() === 1 ? $karats->first() : ($karats->count() > 1 ? 'متعدد' : '—');

    // ---- التقسيم لصفحات ----
    $cap = $illustrated ? 24 : 35;
    $footMax = $illustrated ? 18 : 27;
    $pages = $lines->values()->chunk($cap)->values();
    if ($pages->isEmpty()) {
        $pages = collect([collect()]);
    }
    if ($pages->last()->count() > $footMax) {
        $pages->push(collect()); // صفحة أخيرة إضافية للملاحظات والإجماليات فقط
    }
    $totalPages = $pages->count();

    // ---- الترويسة: نص ثابت مجمَّد من لحظة الاعتماد (frozen)، أو افتراضات من إعدادات الشركة (حي) ----
    if ($frozen) {
        $hdr = [
            'name_ar' => trim((string) ($frozenHeader['name_ar'] ?? '')),
            'name_en' => trim((string) ($frozenHeader['name_en'] ?? '')),
            'cr' => trim((string) ($frozenHeader['cr'] ?? '')),
            'vat' => trim((string) ($frozenHeader['vat'] ?? '')),
            'addr_ar' => trim((string) ($frozenHeader['addr_ar'] ?? '')),
            'addr_en' => trim((string) ($frozenHeader['addr_en'] ?? '')),
            'mobile' => trim((string) ($frozenHeader['mobile'] ?? '')),
        ];
        $logoUrl = $frozenLogoUrl ?? null;
    } else {
        $hdr = [
            'name_ar' => ($config['show_company_name'] ?? true) ? trim((string) $setting->company_name) : '',
            'name_en' => ($config['show_company_name'] ?? true) ? trim((string) $setting->company_name_en) : '',
            'cr' => '',
            'vat' => ($config['show_tax_number'] ?? true) ? trim((string) $setting->tax_number) : '',
            'addr_ar' => ($config['show_company_address'] ?? true) ? trim((string) $setting->company_address) : '',
            'addr_en' => ($config['show_company_address'] ?? true) ? trim((string) $setting->company_address_en) : '',
            'mobile' => '',
        ];
        $logoUrl = (($config['show_logo'] ?? true) && $setting->company_logo) ? \Illuminate\Support\Facades\Storage::url($setting->company_logo) : null;
    }
    $logoSize = min(max((float) ($config['logo_size'] ?? 56), 24), 64);

    $origins = ['الهند', 'إيطاليا', 'تركيا', 'الإمارات', 'السعودية', 'تايلاند', 'الصين', 'هونغ كونغ'];
    $frozenOriginText = $frozen ? trim((string) ($frozenHeader['origin'] ?? '')) : '';
    $originRowClasses = 'row'
        .($frozen && $frozenOriginText === '' ? ' is-empty' : '')
        .($bundleOrigin && trim((string) $originCountry) === '' ? ' is-empty' : '')
        .($bundleOrigin ? ' js-origin-row' : '');

    // ---- مساعدات العرض ----
    $dash = '<span class="na">—</span>';
    $w3 = fn ($v) => $v === null ? $dash : '<bdi class="l">'.number_format((float) $v, 3).'</bdi>';
    $w3z = fn ($v) => ($v === null || (float) $v == 0.0) ? $dash : '<bdi class="l">'.number_format((float) $v, 3).'</bdi>';
    // بوضع frozen وزن الذهب الصافي محسوب سلفًا ومخزَّن كخاصية (net_gold_weight) على
    // كائن stdClass المجمَّد؛ بالوضع الحي $p موديل Eloquent فعلي فنستدعي netGoldWeight().
    $netOf = fn ($p) => $p->weight_g === null ? null : (isset($p->net_gold_weight) ? (float) $p->net_gold_weight : $p->netGoldWeight());
    $productImage = function ($product) {
        $image = $product->images->first();

        return $image ? ($image->preview_url ?? \Illuminate\Support\Facades\Storage::url($image->path)) : null;
    };
    $modelOf = fn ($p) => trim((string) ($p->model_number ?: $p->extra_number));
    $showNotes = ($config['show_notes'] ?? true);
@endphp
@php $rowNo = 0; @endphp
@foreach ($pages as $pageIndex => $pageLines)
    @php $isLast = $loop->last; @endphp
    <section class="sheet" aria-label="صفحة {{ $pageIndex + 1 }}">
        @if ($config['show_watermark'] ?? false)
            <div class="watermark"><span>{{ $config['watermark_text'] ?: ($setting->company_name ?: 'مجوهرات ERP') }}</span></div>
        @endif

        @include('print.partials.transfer-voucher-header', ['editable' => $editable])

        @if ($pageLines->isNotEmpty())
            @if ($illustrated)
                <div class="cards">
                    @foreach ($pageLines as $line)
                        @php
                            $p = $line->exhibitionProduct;
                            $img = $productImage($p);
                            $rowNo++;
                            $model = $modelOf($p);
                        @endphp
                        <article class="card">
                            <div class="ph">
                                <span class="no num">{{ $rowNo }}</span>
                                @if ($img)
                                    <img src="{{ $img }}" alt="">
                                @else
                                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="#8a969f" stroke-width="1.4" stroke-linejoin="round"><path d="M6 3h12l4 6-10 12L2 9z"/><path d="M2 9h20M9 3 7 9l5 12 5-12-2-6"/></svg>
                                    <i>لا توجد صورة</i>
                                @endif
                                <span class="pcode mono">{{ $p->item_code }}</span>
                            </div>
                            <div class="ci">
                                <div class="ct">
                                    <div class="t"><b>{{ $p->name }}</b>@if ($p->category)<span class="cat"> — {{ $p->category->name }}</span>@endif</div>
                                    <dl class="sp">
                                        <div><dt>العيار</dt><dd class="num">{!! trim((string) $p->karat) !== '' ? e($p->karat).' K' : $dash !!}</dd></div>
                                        <div><dt>الكمية</dt><dd class="num">{{ $qtyOf($p) }}</dd></div>
                                        <div><dt>ذهب جم</dt><dd class="num">{!! $w3($p->weight_g) !!}</dd></div>
                                        <div><dt>صافي جم</dt><dd class="num">{!! $w3($netOf($p)) !!}</dd></div>
                                        <div><dt>ألماس ق</dt><dd class="num">{!! $w3z($p->diamond_weight) !!}</dd></div>
                                        <div><dt>ملون ق</dt><dd class="num">{!! $w3z($p->colored_stone_weight) !!}</dd></div>
                                    </dl>
                                </div>
                                <div class="cb">
                                    <span class="pr num"><bdi class="l">{{ number_format((float) $line->exhibition_price, 2) }}</bdi> <u>ريال</u></span>
                                    @if ($model !== '')<span class="md">موديل <bdi dir="ltr"><b>{{ $model }}</b></bdi></span>@endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <table class="tv">
                    <thead>
                        <tr>
                            <th class="c" style="width:8mm">#</th>
                            <th style="width:27mm">الكود</th>
                            <th>البيان</th>
                            <th class="c" style="width:10mm">العيار</th>
                            <th class="r" style="width:16mm">وزن الذهب (جم)</th>
                            <th class="r" style="width:16mm">الذهب الصافي (جم)</th>
                            <th class="r" style="width:15mm">وزن الألماس (قيراط)</th>
                            <th class="r" style="width:16mm">وزن الحجر الملون (قيراط)</th>
                            <th class="c" style="width:11mm">الكمية</th>
                            <th class="r" style="width:22mm">سعر البيع (ريال)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pageLines as $line)
                            @php $p = $line->exhibitionProduct; $rowNo++; @endphp
                            <tr>
                                <td class="c num muted">{{ $rowNo }}</td>
                                <td><span class="mono">{{ $p->item_code }}</span></td>
                                <td><b>{{ $p->name }}</b>@if ($p->category) <span class="cat">— {{ $p->category->name }}</span>@endif</td>
                                <td class="c num">{!! trim((string) $p->karat) !== '' ? e($p->karat) : $dash !!}</td>
                                <td class="r num">{!! $w3($p->weight_g) !!}</td>
                                <td class="r num">{!! $w3($netOf($p)) !!}</td>
                                <td class="r num">{!! $w3z($p->diamond_weight) !!}</td>
                                <td class="r num">{!! $w3z($p->colored_stone_weight) !!}</td>
                                <td class="c num">{{ $qtyOf($p) }}</td>
                                <td class="r num price"><bdi class="l">{{ number_format((float) $line->exhibition_price, 2) }}</bdi></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endif

        @if ($isLast)
            <div class="foot">
                <div class="notes">
                    @if ($showNotes)
                        <h3>ملاحظات</h3>
                        @if (filled($voucher->notes))
                            <p>{{ $voucher->notes }}</p>
                            <div class="lines"><i></i><i></i></div>
                        @else
                            <div class="lines"><i></i><i></i><i></i><i></i></div>
                        @endif
                    @endif
                </div>
                <div class="tot">
                    <dl>
                        <div class="row"><dt>وزن الذهب</dt><dd class="num"><bdi class="l">{{ number_format($totalGold, 2) }}</bdi></dd><u>جرام</u></div>
                        <div class="row"><dt>الألماس</dt><dd class="num"><bdi class="l">{{ number_format($totalDiamond, 2) }}</bdi></dd><u>قيراط</u></div>
                        <div class="row"><dt>العيار</dt><dd class="num">{{ $karatTotal }}</dd><u>{{ $karats->count() === 1 ? 'K' : '' }}</u></div>
                        <div class="row"><dt>العدد</dt><dd class="num">{{ number_format($totalCount) }}</dd><u>قطعة</u></div>
                        <div class="{{ $originRowClasses }}" @unless($bundleOrigin) id="originRow" @endunless data-hdr-row="origin">
                            <dt>بلد المنشأ</dt>
                            <dd>
                                @if ($frozen)
                                    <span id="originPrint">{{ $frozenOriginText !== '' ? $frozenOriginText : '—' }}</span>
                                @elseif ($bundleOrigin)
                                    <span class="js-origin-print">{{ trim((string) $originCountry) !== '' ? trim((string) $originCountry) : '—' }}</span>
                                @else
                                    <span class="edit-ctl no-print">
                                        <select id="originSel" class="edit" aria-label="بلد المنشأ">
                                            <option value="">— بدون —</option>
                                            @foreach ($origins as $o)
                                                <option value="{{ $o }}" @selected($o === 'الهند')>{{ $o }}</option>
                                            @endforeach
                                            <option value="__other">أخرى…</option>
                                        </select>
                                        <input id="originTxt" class="edit" type="text" placeholder="اكتب البلد" maxlength="60" hidden>
                                    </span>
                                    <span class="origin-print" id="originPrint">الهند</span>
                                @endif
                            </dd>
                            <u></u>
                        </div>
                    </dl>
                </div>
            </div>
        @endif

        <footer class="pf"><span class="num">صفحة {{ $pageIndex + 1 }} من {{ $totalPages }}</span></footer>
    </section>
@endforeach

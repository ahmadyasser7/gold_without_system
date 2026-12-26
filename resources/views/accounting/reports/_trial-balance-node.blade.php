@php
    // baseLevel اختياري: يسمح لصفحات ثانية (تقرير الموقف اليومي) تستخدم نفس الشجرة بادئة
    // من حساب "مصدر" مو بالضرورة جذر شجرة الحسابات الحقيقية (level=1) — بدون هذا الاحتساب
    // النسبي، حساب بعمق حقيقي 3 (مثال: 1201 المخزون) كان يطلع بإزاحة كبيرة حتى لو معروض
    // كأول عنصر بقسمه. القيمة الافتراضية (1) تحافظ على سلوك ميزان المراجعة الأصلي بلا تغيير.
    $baseLevel = $baseLevel ?? 1;
    $indent = ($account->level - $baseLevel) * 24;
    // حسابات مخزن حيازة الأمانات مُستبعدة أصلاً من $childrenByParent بواسطة
    // FinancialReportService::trialBalance() — راجع توثيقها هناك.
    // الحسابات الصفرية مُستبعدة من العرض حسب معيار $hasActivity الممرَّر من الصفحة المستدعية
    // (نشاط مدين/دائن لميزان المراجعة، أو رصيد غير صفري لتقرير الموقف اليومي). حساب المجموعة
    // قيمته rollup لأبنائه، فلو استُبعد يعني كل أبنائه استُبعدوا بنفس المعيار أيضًا، فاستبعاده
    // هنا يستبعد الفرع كامل بأمان.
    $children = $childrenByParent->get($account->id, collect())->filter($hasActivity);
    $hasChildren = $children->isNotEmpty();
    $balance = $balances[$account->id] ?? ['debit' => 0, 'credit' => 0, 'closing_balance' => 0];
    // splitClosing: ميزان المراجعة يعرض الرصيد الختامي بعمودين (الفرق في جهة الأكبر)؛ الموقف اليومي يبقى بعمود واحد.
    $splitClosing = $splitClosing ?? false;
    $net = round($balance['debit'] - $balance['credit'], 2);
@endphp
<div data-node>
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 transition hover:bg-[#A8B0BB]/[0.035]" style="padding-right: {{ $indent + 20 }}px">
        <div class="flex min-w-0 flex-1 items-center gap-2.5">
            @if ($hasChildren)
                <button type="button" data-branch-toggle aria-expanded="true" aria-label="طي أو فتح فروع حساب {{ $account->name_ar }}"
                    class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 print:hidden">
                    <i data-lucide="chevron-down" class="h-4 w-4"></i>
                </button>
            @else
                <span class="inline-block h-6 w-6 shrink-0 print:hidden"></span>
            @endif
            <span class="inline-flex shrink-0 rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-500">{{ $account->code }}</span>
            <span class="truncate text-sm {{ $account->is_group ? 'font-extrabold text-slate-800' : 'font-medium text-slate-700' }}">{{ $account->name_ar }}</span>
            @if (! $account->is_active)
                <span class="inline-flex shrink-0 rounded-lg bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600">معطّل</span>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-6 text-sm">
            <span class="w-28 text-left {{ $account->is_group ? 'font-extrabold text-slate-800' : 'text-slate-700' }}">{{ $balance['debit'] > 0 ? number_format($balance['debit'], 2) : '—' }}</span>
            <span class="w-28 text-left {{ $account->is_group ? 'font-extrabold text-slate-800' : 'text-slate-700' }}">{{ $balance['credit'] > 0 ? number_format($balance['credit'], 2) : '—' }}</span>
            @if ($splitClosing)
                <span class="w-28 text-left font-extrabold {{ $account->is_group ? 'text-[#7F1D2D]' : 'text-slate-800' }}">{{ $net > 0 ? number_format($net, 2) : '—' }}</span>
                <span class="w-28 text-left font-extrabold {{ $account->is_group ? 'text-[#7F1D2D]' : 'text-slate-800' }}">{{ $net < 0 ? number_format(-$net, 2) : '—' }}</span>
            @else
                <span class="w-32 text-left font-extrabold {{ $account->is_group ? 'text-[#7F1D2D]' : 'text-slate-800' }}">{{ number_format($balance['closing_balance'], 2) }}</span>
            @endif
        </div>
    </div>
    @if ($hasChildren)
        <div data-children>
            @foreach ($children as $child)
                <div class="border-t border-slate-100">
                    @include('accounting.reports._trial-balance-node', ['account' => $child, 'childrenByParent' => $childrenByParent, 'balances' => $balances, 'hasActivity' => $hasActivity, 'baseLevel' => $baseLevel, 'splitClosing' => $splitClosing])
                </div>
            @endforeach
        </div>
    @endif
</div>

@extends('layouts.app')

@section('title', 'المميزات')

@section('content')
@php
    $editFeatures = collect($featureDefs)->reject(fn ($d) => in_array($d[0], ['display', 'cash', 'posting'], true));
    $postingFeatures = collect($featureDefs)->filter(fn ($d) => $d[0] === 'posting');
    $displayFeatures = collect($featureDefs)->filter(fn ($d) => in_array($d[0], ['display', 'cash'], true));
    $switchTrack = "h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-[#1E3A5F] peer-focus-visible:ring-4 peer-focus-visible:ring-[#1E3A5F]/20 after:absolute after:start-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:translate-x-[-1.25rem]";
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] px-5 py-6 text-white shadow-[0_14px_35px_rgba(22,42,68,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">المميزات</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">تحكّم في تعديل مستندات الشراء والعرض وفي الحقول الظاهرة. هذه الصفحة للمالك والأدمن فقط، وتسري على مساحة العمل الحالية.</p>
        </div>
    </section>

    <form method="POST" action="{{ route('settings.features.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i></span>
                تعديل مستندات الشراء والعرض
            </h2>
            <p class="mb-4 text-xs leading-6 text-slate-500">
                المفتاح يعني «السماح بالتعديل» في هذه الحالة. تعطيل مفتاح المسودة يمنع تعديل المسودات أيضًا.
                تعديل المستند المُرحَّل يعكس قيده ومخزونه ثم يعيد ترحيله بعد الحفظ. المستند الملغى لا يُعدَّل أبدًا.
                الصلاحيات الفردية للمستخدمين (صلاحية «تعديل» على الصفحة) تبقى مطلوبة فوق هذه المفاتيح.
            </p>
            <ul class="divide-y divide-slate-100">
                @foreach ($editFeatures as $key => $def)
                    <li class="flex items-center justify-between gap-4 py-3.5">
                        <label for="feature-{{ $key }}" class="min-w-0 flex-1 cursor-pointer">
                            <span class="block text-sm font-bold text-slate-800">{{ $def[3] }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">الافتراضي: {{ $def[2] ? 'مفعّل' : 'معطّل' }}{{ $def[1] === 'posted' ? ' — يعكس القيد والمخزون ثم يعيد الترحيل' : '' }}</span>
                        </label>
                        <input type="hidden" name="{{ $key }}" value="0">
                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" id="feature-{{ $key }}" name="{{ $key }}" value="1" class="peer sr-only" @checked($features[$key] ?? $def[2])>
                            <span class="{{ $switchTrack }}"></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($postingFeatures->isNotEmpty())
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-testid="skip-draft-features">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i></span>
                تخطي المسودة
            </h2>
            <p class="mb-4 text-xs leading-6 text-slate-500">
                عند تفعيل نوع، زر «حفظ» يحفظ المستند ويرحّله مباشرة بدل حفظه مسودة. يحتاج الموظف صلاحية الترحيل على هذا النوع؛ بدونها يُحفظ مسودة كالمعتاد.
                إن تعذّر الترحيل (نقص رصيد أو صندوق غير مُعدّ…) يبقى المستند مسودة ويظهر السبب. كل المفاتيح معطّلة افتراضيًا.
            </p>
            <ul class="divide-y divide-slate-100">
                @foreach ($postingFeatures as $key => $def)
                    <li class="flex items-center justify-between gap-4 py-3.5">
                        <label for="feature-{{ $key }}" class="min-w-0 flex-1 cursor-pointer">
                            <span class="block text-sm font-bold text-slate-800">{{ $def[3] }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">الافتراضي: {{ $def[2] ? 'مفعّل' : 'معطّل' }}</span>
                        </label>
                        <input type="hidden" name="{{ $key }}" value="0">
                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" id="feature-{{ $key }}" name="{{ $key }}" value="1" class="peer sr-only" @checked($features[$key] ?? $def[2])>
                            <span class="{{ $switchTrack }}"></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>
        @endif

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="eye" class="h-4 w-4"></i></span>
                إظهار وإخفاء الحقول وتعديل التكلفة
            </h2>
            <p class="mb-4 text-xs leading-6 text-slate-500">التحكم بالحقول الظاهرة في نماذج الإدخال. إخفاء الحقل لا يحذف قيمه المحفوظة سابقًا في المستندات. تعديل التكلفة من شاشة القطعة لا يُنشئ قيدًا محاسبيًا.</p>
            <ul class="divide-y divide-slate-100">
                @foreach ($displayFeatures as $key => $def)
                    <li class="flex items-center justify-between gap-4 py-3.5">
                        <label for="feature-{{ $key }}" class="min-w-0 flex-1 cursor-pointer">
                            <span class="block text-sm font-bold text-slate-800">{{ $def[3] }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">الافتراضي: {{ $def[2] ? 'مفعّل' : 'معطّل' }}</span>
                        </label>
                        <input type="hidden" name="{{ $key }}" value="0">
                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="checkbox" id="feature-{{ $key }}" name="{{ $key }}" value="1" class="peer sr-only" @checked($features[$key] ?? $def[2])>
                            <span class="{{ $switchTrack }}"></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-testid="default-weight-warehouse">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="warehouse" class="h-4 w-4"></i></span>
                مستودع الذهب الافتراضي
            </h2>
            <p class="mb-4 text-xs leading-6 text-slate-500">يُختار مسبقًا في حقل «المستودع» لأسطر الذهب بالوزن في فاتورة البيع وسند العرض وفاتورة الشراء، ويمكن تغييره من السطر. اتركه فارغًا لإلغاء الافتراضي.</p>
            <input type="hidden" name="default_weight_warehouse_present" value="1">
            <select name="default_weight_warehouse_id" class="w-full max-w-sm rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                <option value="">— بدون افتراضي —</option>
                @foreach ($inventoryWarehouses as $wh)
                    <option value="{{ $wh->id }}" @selected((int) old('default_weight_warehouse_id', $defaultWeightWarehouseId) === (int) $wh->id)>{{ $wh->name }}</option>
                @endforeach
            </select>
            @error('default_weight_warehouse_id')
                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="tag" class="h-4 w-4"></i></span>
                تثبيت المتغيرات الديناميكية
            </h2>
            <p class="mb-4 text-xs leading-6 text-slate-500">المتغيرات المحددة هنا تظهر تلقائيًا في كل بند جديد من فاتورة الشراء وسند العرض، فتكتب القيمة فقط دون «إضافة متغير». الصف الفارغ لا يُحفظ.</p>
            <input type="hidden" name="pinned_variants_present" value="1">
            @if ($variantDefinitions->isEmpty())
                <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">لا توجد متغيرات ديناميكية معرّفة بعد.</p>
            @else
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($variantDefinitions as $vd)
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 has-[:checked]:border-[#1E3A5F]/40 has-[:checked]:bg-[#1E3A5F]/[0.04]">
                            <input type="checkbox" name="pinned_variant_ids[]" value="{{ $vd->id }}" class="h-4 w-4 accent-[#1E3A5F]" @checked(in_array($vd->id, $pinnedVariantIds, true))>
                            {{ $vd->name }}
                        </label>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#1E3A5F] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#19304E] focus:outline-none focus:ring-4 focus:ring-[#1E3A5F]/15">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ المميزات
            </button>
        </div>
    </form>
</div>
@endsection

@extends('layouts.app')

@section('title', 'توليد الصور بالذكاء الاصطناعي')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="sparkles" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">توليد الصور بالذكاء الاصطناعي</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">إدارة مفاتيح الربط مع Claude وOpenAI، وصور "الموديل" الأساسية لكل صنف تُستخدم كقالب ثابت عند توليد صور القطع.</p>
        </div>
    </section>

    @if (! $setting->anthropic_api_key || ! $setting->openai_api_key)
        <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
            <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span>لازم تعبّي مفتاحي Claude وOpenAI أدناه قبل ما تقدر تستخدم ميزة توليد صور القطع.</span>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.ai-image-generation.keys') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')
        <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="key-round" class="h-4 w-4"></i></span>
            مفاتيح الربط
        </h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                    مفتاح Anthropic (Claude) — للتحليل وكتابة البرومبت ومراجعة الجودة
                </label>
                <input type="password" name="anthropic_api_key" autocomplete="off" placeholder="{{ $setting->anthropic_api_key ? 'مُعدّ حاليًا — اكتب مفتاح جديد لاستبداله فقط' : 'sk-ant-...' }}" class="{{ $field }}">
                @error('anthropic_api_key')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                    مفتاح OpenAI — لتوليد الصورة الفعلي
                </label>
                <input type="password" name="openai_api_key" autocomplete="off" placeholder="{{ $setting->openai_api_key ? 'مُعدّ حاليًا — اكتب مفتاح جديد لاستبداله فقط' : 'sk-proj-...' }}" class="{{ $field }}">
                @error('openai_api_key')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <p class="mt-3 text-[11px] text-slate-400">
            <i data-lucide="info" class="inline h-3.5 w-3.5 align-text-bottom"></i>
            لأسباب أمنية، المفاتيح المحفوظة لا تُعرض هنا كاملة — اترك الحقل فاضي إذا ما تبي تغيّر المفتاح الحالي.
        </p>
        <div class="mt-4 flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ المفاتيح
            </button>
        </div>
    </form>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="coins" class="h-4 w-4"></i></span>
            استهلاك API التقديري
        </h2>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200/80 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">إجمالي المحاولات</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($usage['total_generations']) }}</p>
                <p class="text-[10px] text-slate-400">{{ number_format($usage['completed']) }} ناجحة</p>
            </div>
            <div class="rounded-xl border border-slate-200/80 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">التكلفة التقديرية الكلية</p>
                <p class="mt-1 text-lg font-extrabold text-[#16856B]">${{ number_format($usage['total_cost'], 3) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200/80 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">تكلفة هذا الشهر</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">${{ number_format($usage['month_cost'], 3) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200/80 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">إجمالي التوكن (Claude + OpenAI)</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($usage['claude_input_tokens'] + $usage['claude_output_tokens'] + $usage['openai_input_tokens'] + $usage['openai_output_tokens']) }}</p>
            </div>
        </div>

        <p class="mt-3 text-[11px] text-slate-400">
            <i data-lucide="info" class="inline h-3.5 w-3.5 align-text-bottom"></i>
            تقدير مبني على أسعار المزوّدين وقت بناء الميزة ({{ now()->format('Y') }}) — راجع فوترة حسابيك على Anthropic وOpenAI مباشرة للرقم الدقيق الفعلي.
        </p>

        @if ($recentGenerations->isNotEmpty())
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200/80">
                <table class="w-full min-w-[600px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-3.5 py-2.5">القطعة</th>
                            <th class="px-3.5 py-2.5">الحالة</th>
                            <th class="px-3.5 py-2.5">التكلفة</th>
                            <th class="px-3.5 py-2.5">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentGenerations as $gen)
                            <tr>
                                <td class="px-3.5 py-2.5 font-semibold text-slate-700">{{ $gen->item->item_code ?? '#'.$gen->jewelry_item_id }}</td>
                                <td class="px-3.5 py-2.5 text-xs text-slate-500">{{ $gen->statusLabel() }}</td>
                                <td class="px-3.5 py-2.5 font-bold text-slate-700">${{ number_format((float) $gen->estimated_cost_usd, 4) }}</td>
                                <td class="px-3.5 py-2.5 text-xs text-slate-400">{{ $gen->created_at->format('Y/m/d h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="image" class="h-4 w-4"></i></span>
            صور الموديل حسب الصنف
        </h2>
        <p class="mb-4 text-xs text-slate-400">صورة "قالب" ثابتة لكل صنف (مثلًا: يد للخواتم، أذن للحلقان) — تُستخدم كمرجع أساسي (اليد/الخلفية/الإضاءة) عند توليد أي صورة لقطعة من هذا الصنف. أي صنف جديد يُنشأ لاحقًا يظهر هنا تلقائيًا.</p>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <div class="overflow-hidden rounded-2xl border border-slate-200/80">
                    <div class="flex h-40 items-center justify-center bg-slate-50">
                        @if ($category->model_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($category->model_image) }}" class="h-full w-full object-cover">
                        @else
                            <span class="flex flex-col items-center gap-1.5 text-slate-300">
                                <i data-lucide="image-off" class="h-8 w-8"></i>
                                <span class="text-[11px] font-semibold">لا توجد صورة موديل</span>
                            </span>
                        @endif
                    </div>
                    <div class="p-3.5">
                        <p class="mb-2 text-sm font-bold text-slate-800">{{ $category->name }}</p>
                        <form method="POST" action="{{ route('settings.ai-image-generation.category-model-image', $category) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                            @csrf
                            <input type="file" name="model_image" accept="image/*" required class="flex-1 text-xs">
                            <button type="submit" class="shrink-0 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#681825]">
                                {{ $category->model_image ? 'استبدال' : 'رفع' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection

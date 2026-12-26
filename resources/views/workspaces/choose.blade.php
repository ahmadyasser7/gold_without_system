@extends('layouts.guest')

@section('title', 'اختيار مساحة العمل | '.config('app.name'))

@section('content')
@php
    // شجرة الحسابات مفهوم يخص المساحات الفرعية فقط — المساحة الرئيسية تُستثنى من كل منطق
    // النسخ/الاستنساخ هنا.
    $ownedWorkspaces = $subWorkspaces->filter(fn ($item) => (bool) $item->pivot->is_owner)->values();
    // هذا المشروع: مساحة عمل واحدة فقط (config/workspaces.php) — يختفي زر الإنشاء متى وصلنا الحد.
    $canAddWorkspace = can_create_workspaces() && $subWorkspaces->count() < (int) config('workspaces.max_active_branches', 1);
    $hasClonePair = $subWorkspaces->contains(fn ($source) => $ownedWorkspaces->contains(fn ($target) => $target->id !== $source->id));
@endphp
<div class="w-full max-w-5xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
                <i data-lucide="gem" class="h-5 w-5 text-[#A8B0BB]"></i>
            </span>
            <div class="min-w-0">
                <h1 class="text-xl font-extrabold leading-relaxed text-[#7F1D2D]">اختر مساحة العمل</h1>
                <p class="break-words text-xs text-slate-500">مسجّل دخول كـ {{ auth()->user()->email }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if (auth()->user()->isWorkspaceOwner())
            {{-- ثيم المالك الشخصي: مفتاح «الثيم الكلاسيكي» (التصميم الجديد) — هنا مطفأ لأن هذه الصفحة بالثيم العصري --}}
            <form method="POST" action="{{ route('account.theme') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="theme" value="classic">
                <button type="submit" role="switch" aria-checked="false" title="تفعيل الثيم الكلاسيكي"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    الثيم الكلاسيكي
                    <span class="relative inline-block h-4 w-7 rounded-full bg-slate-300 transition" aria-hidden="true"><span class="absolute right-0.5 top-0.5 h-3 w-3 rounded-full bg-white shadow"></span></span>
                </button>
            </form>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-50 hover:text-slate-700">تسجيل الخروج</button>
            </form>
        </div>
    </div>

    @if (session('status'))
        <p class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="mb-3 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700">{{ session('error') }}</p>
    @endif

    @if ($workspaces->isNotEmpty())
        @foreach ($workspaces->filter(fn ($item) => $item->isMain()) as $workspace)
            <form method="POST" action="{{ route('workspaces.switch') }}" class="mb-5">
                @csrf
                <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                <button type="submit" class="flex w-full flex-wrap items-center gap-4 rounded-2xl px-5 py-4 text-right text-white transition hover:opacity-95"
                    style="background: linear-gradient(120deg, #7F1D2D, #5B1520);">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-[#D1D6DD]">
                        <i data-lucide="layout-grid" class="h-6 w-6"></i>
                    </span>
                    <span class="min-w-0 flex-1 basis-48">
                        <span class="block break-words text-base font-extrabold">{{ $workspace->name }}</span>
                        <span class="block text-xs text-white/75">لوحة رئيسية — إحصائيات وتقارير كل الفروع في مكان واحد</span>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-xl bg-white/15 px-4 py-2 text-sm font-bold">
                        دخول
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    </span>
                </button>
            </form>
        @endforeach

        <div class="mb-3 flex flex-wrap items-center gap-2.5">
            <label class="relative min-w-[14rem] flex-1">
                <i data-lucide="search" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input type="search" data-workspace-search placeholder="ابحث عن مساحة عمل…" aria-label="بحث عن مساحة عمل"
                    class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pe-3 ps-3 pr-10 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]">
            </label>
            <div class="flex flex-wrap gap-1.5" data-workspace-filters>
                @foreach (['all' => 'الكل', 'pieces' => 'قطع', 'weight' => 'وزن', 'nostock' => 'وزن بدون مخزون'] as $key => $label)
                    <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}"
                        class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-500 transition hover:border-[#7F1D2D] aria-pressed:border-[#7F1D2D] aria-pressed:bg-[#7F1D2D] aria-pressed:text-white">{{ $label }}</button>
                @endforeach
            </div>
            @if ($canAddWorkspace)
                <button type="button" data-toggle-create
                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2.5 text-sm font-extrabold text-[#D1D6DD] transition hover:opacity-90"
                    style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    مساحة جديدة
                </button>
            @endif
        </div>
    @endif

    @if ($canAddWorkspace)
        @php
            $createOpen = old('name') !== null || $errors->has('name') || $errors->has('workspace') || $errors->has('source_workspace_id');
        @endphp
        <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm @unless ($createOpen) hidden @endunless" data-create-panel>
            <form method="POST" action="{{ route('workspaces.store') }}" class="space-y-3" data-workspace-create-form>
                @csrf
                @error('workspace')
                    <div class="rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-bold leading-5 text-red-700">
                        {{ $message }}
                    </div>
                @enderror
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div class="flex-1">
                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="150" placeholder="اسم مساحة العمل"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]">
                        @error('name')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:w-52">
                        <select name="sub_kind" aria-label="نوع مساحة العمل" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]">
                            <option value="pieces" @selected(old('sub_kind', 'pieces') === 'pieces')>ألماس (قطع مفردة)</option>
                            <option value="weight" @selected(old('sub_kind') === 'weight')>وزن</option>
                            <option value="weight_no_stock" @selected(old('sub_kind') === 'weight_no_stock')>وزن بدون مخزون</option>
                        </select>
                        <p class="mt-1 text-[11px] leading-4 text-slate-400">النوع يُحدَّد الآن ولا يتغير بعد الإنشاء.</p>
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-[#A8B0BB] transition hover:opacity-90 disabled:cursor-wait disabled:opacity-60"
                        style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        <span>إنشاء</span>
                    </button>
                </div>

                @if ($subWorkspaces->isNotEmpty())
                    <input type="hidden" name="chart_setup" value="{{ old('chart_setup') }}" data-create-chart-setup>
                    <input type="hidden" name="source_workspace_id" value="{{ old('source_workspace_id') }}" data-create-source-value>
                    <div class="rounded-xl border border-[#A8B0BB]/35 bg-[#A8B0BB]/[0.06] px-3 py-2.5 text-[11px] leading-5 text-slate-600">
                        بعد الضغط على «إنشاء» ستختار بين الشجرة الافتراضية أو استنساخ شجرة مساحة عمل أخرى.
                        @error('source_workspace_id')
                            <p class="mt-1 font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </form>
        </div>
    @endif

    @if ($workspaces->isNotEmpty())
        <p class="mb-2.5 px-0.5 text-xs font-bold text-slate-500" data-workspace-count></p>
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($workspaces as $workspace)
                @continue($workspace->isMain())
                @php
                    $kind = $workspace->isNoStockKind() ? 'nostock' : ($workspace->isWeightKind() ? 'weight' : 'pieces');
                    $kindLabel = ['pieces' => 'قطع', 'weight' => 'وزن', 'nostock' => 'وزن بدون مخزون'][$kind];
                    $canClone = $ownedWorkspaces->contains(fn ($target) => $target->id !== $workspace->id);
                    $isOwner = (bool) $workspace->pivot->is_owner;
                @endphp
                <div class="relative flex items-center gap-1 rounded-2xl border border-slate-200 bg-white py-3 ps-2 pe-2 transition hover:border-[#7F1D2D]"
                    data-workspace-card data-kind="{{ $kind }}" data-name="{{ $workspace->name }}">
                    <form method="POST" action="{{ route('workspaces.switch') }}" class="min-w-0 flex-1">
                        @csrf
                        <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                        <button type="submit" class="flex w-full items-center gap-3 px-1 text-right">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold text-[#D1D6DD] {{ $kind === 'pieces' ? 'bg-gradient-to-br from-[#7F1D2D] to-[#400F17]' : 'bg-gradient-to-br from-[#92400E] to-[#78350F]' }}">
                                {{ mb_substr($workspace->name, 0, 1) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block break-words text-[13.5px] font-extrabold leading-snug text-slate-800">{{ $workspace->name }}</span>
                                <span class="mt-1 flex flex-wrap gap-1.5">
                                    <span class="rounded-md px-1.5 text-[10.5px] font-bold {{ $kind === 'pieces' ? 'bg-emerald-50 text-[#7F1D2D]' : 'bg-amber-50 text-amber-700' }}">{{ $kindLabel }}</span>
                                    @if ($isOwner)
                                        <span class="rounded-md bg-emerald-50 px-1.5 text-[10.5px] font-bold text-[#7F1D2D]">مالك</span>
                                    @endif
                                </span>
                            </span>
                        </button>
                    </form>

                    @if ($isOwner || $canClone)
                        <div class="relative shrink-0" data-menu-root>
                            <button type="button" data-menu-toggle aria-label="خيارات {{ $workspace->name }}" aria-haspopup="true" aria-expanded="false"
                                class="flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-[#7F1D2D]">
                                <i data-lucide="ellipsis-vertical" class="h-4 w-4"></i>
                            </button>
                            <div class="absolute left-0 top-full z-20 mt-1 hidden min-w-[11rem] rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl" data-menu>
                                @if ($isOwner)
                                    <button type="button" data-open-workspace-rename
                                        data-workspace-id="{{ $workspace->id }}"
                                        data-workspace-name="{{ $workspace->name }}"
                                        data-workspace-action="{{ route('workspaces.update', $workspace) }}"
                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-right text-[12.5px] font-bold text-slate-700 hover:bg-slate-50">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        تعديل اسم المساحة
                                    </button>
                                @endif
                                @if ($canClone)
                                    <button type="button" data-open-chart-clone
                                        data-source-id="{{ $workspace->id }}"
                                        data-source-name="{{ $workspace->name }}"
                                        data-clone-action="{{ route('workspaces.clone-chart', $workspace) }}"
                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-right text-[12.5px] font-bold text-slate-700 hover:bg-slate-50">
                                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                                        نسخ الشجرة
                                    </button>
                                @endif
                                @if ($isOwner)
                                    <button type="button" data-open-workspace-archive
                                        data-workspace-name="{{ $workspace->name }}"
                                        data-workspace-action="{{ route('workspaces.destroy', $workspace) }}"
                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-right text-[12.5px] font-bold text-red-600 hover:bg-red-50">
                                        <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                                        حذف
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="hidden py-8 text-center text-sm text-slate-500" data-workspace-empty>لا توجد مساحة بهذا الاسم</p>
    @else
        <p class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">ما عندك أي مساحة عمل بعد — أنشئ أول مساحة للبدء.</p>
    @endif
</div>

{{-- نافذة تعديل الاسم (بدل النموذج المضمَّن بكل بطاقة). تُعاد فتحها تلقائيًا لو فشل التحقق. --}}
@php
    $renameFailedId = $errors->rename->any() ? (int) old('rename_workspace_id') : 0;
@endphp
<dialog id="workspaceRenameModal" class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-950/55">
    <div class="border-b border-[#A8B0BB]/30 bg-[#A8B0BB]/[0.08] px-5 py-4">
        <h2 class="text-base font-extrabold text-slate-900">تعديل اسم المساحة</h2>
    </div>
    <form method="POST" data-workspace-rename-form class="space-y-3 px-5 py-5">
        @csrf
        @method('PATCH')
        <input type="hidden" name="rename_workspace_id" value="{{ old('rename_workspace_id') }}" data-rename-id>
        <input type="text" name="workspace_name" required maxlength="150" aria-label="اسم مساحة العمل الجديد" data-rename-input
            value="{{ $renameFailedId ? old('workspace_name') : '' }}"
            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-[#A8B0BB] focus:ring-2 focus:ring-[#A8B0BB]/20">
        @if ($renameFailedId)
            <p class="text-xs font-semibold text-red-600">{{ $errors->rename->first('workspace_name') }}</p>
        @endif
        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <button type="button" data-close-workspace-rename class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 hover:bg-slate-50">إلغاء</button>
            <button type="submit" class="rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-extrabold text-[#D1D6DD] hover:bg-[#681825]">حفظ</button>
        </div>
    </form>
</dialog>

<dialog id="workspaceArchiveModal" class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-950/55">
    <div class="border-b border-red-100 bg-red-50 px-5 py-4">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700">
                <i data-lucide="triangle-alert" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-red-900">أرشفة مساحة العمل</h2>
                <p class="mt-1 text-xs leading-5 text-red-700">ستختفي المساحة فورًا، ثم تُحذف هي وجميع بياناتها نهائيًا بعد 90 يومًا.</p>
            </div>
        </div>
    </div>

    <form method="POST" data-workspace-archive-form class="space-y-4 px-5 py-5">
        @csrf
        @method('DELETE')
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-6 text-slate-600">
            للتأكيد اكتب اسم المساحة التالي كما هو:<br>
            <strong class="text-slate-900" data-workspace-confirmation-name></strong>
        </div>
        <input type="text" name="confirmation" required autocomplete="off" data-workspace-confirmation-input
            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-red-400 focus:ring-2 focus:ring-red-100"
            placeholder="اسم مساحة العمل">
        <p class="hidden text-xs font-semibold text-red-600" data-workspace-confirmation-error>اسم المساحة غير مطابق.</p>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
            <button type="button" data-close-workspace-archive class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 hover:bg-slate-50">إلغاء</button>
            <button type="submit" disabled data-confirm-workspace-archive class="rounded-xl bg-red-700 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-40">
                أرشفة وحذف بعد 90 يومًا
            </button>
        </div>
    </form>
</dialog>

@if ($subWorkspaces->isNotEmpty())
    <dialog id="workspaceCreationChartModal" class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-950/55">
        <div class="border-b border-[#A8B0BB]/30 bg-[#A8B0BB]/[0.08] px-5 py-4">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                    <i data-lucide="git-branch" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">كيف تريد إعداد شجرة الحسابات؟</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-600">اختر إعداد الشجرة لمساحة <strong data-create-workspace-name></strong> قبل إنشائها.</p>
                </div>
            </div>
        </div>

        <div class="space-y-3 px-5 py-5">
            <div class="rounded-xl border border-slate-200 p-4">
                <label for="creationCloneSource" class="mb-2 block text-xs font-extrabold text-slate-800">استنساخ من مساحة عمل موجودة</label>
                <select id="creationCloneSource" data-creation-clone-source
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]">
                    @foreach ($subWorkspaces as $sourceWorkspace)
                        <option value="{{ $sourceWorkspace->id }}">{{ $sourceWorkspace->name }}</option>
                    @endforeach
                </select>
                <button type="button" data-create-with-clone
                    class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#7F1D2D] px-4 py-2.5 text-sm font-extrabold text-[#D1D6DD] hover:bg-[#681825]">
                    <i data-lucide="copy" class="h-4 w-4"></i>
                    استنساخ الشجرة ثم إنشاء المساحة
                </button>
            </div>

            <button type="button" data-create-with-default
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">
                <i data-lucide="network" class="h-4 w-4"></i>
                إنشاء بالشجرة الافتراضية
            </button>
            <button type="button" data-close-creation-chart class="w-full py-1 text-xs font-bold text-slate-400 hover:text-slate-600">رجوع</button>
        </div>
    </dialog>
@endif

@if ($hasClonePair)
    <dialog id="chartCloneModal" class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-950/55">
        <div class="border-b border-[#A8B0BB]/30 bg-[#A8B0BB]/[0.08] px-5 py-4">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                    <i data-lucide="copy" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">استنساخ شجرة الحسابات</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-600">سيتم نسخ شجرة <strong data-clone-source-name></strong> واستبدال الشجرة الحالية في مساحة الهدف.</p>
                </div>
            </div>
        </div>

        <form method="POST" data-chart-clone-form class="space-y-4 px-5 py-5">
            @csrf
            <div>
                <label for="cloneTargetWorkspace" class="mb-1.5 block text-xs font-bold text-slate-700">مساحة العمل المستهدفة</label>
                <select id="cloneTargetWorkspace" name="target_workspace_id" required data-clone-target
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-[#A8B0BB] focus:ring-2 focus:ring-[#A8B0BB]/20">
                    @foreach ($ownedWorkspaces as $targetWorkspace)
                        <option value="{{ $targetWorkspace->id }}" data-target-name="{{ $targetWorkspace->name }}">{{ $targetWorkspace->name }}</option>
                    @endforeach
                </select>
                @error('target_workspace_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-900">
                يجب أن تكون مساحة الهدف فارغة من العمليات. تُنسخ الشجرة كاملة نسخة طبق الأصل بنفس الأكواد والأسماء والترتيب (بما فيها حسابات العملاء والموردين).
                للتأكيد اكتب اسم مساحة الهدف كما هو:<br>
                <strong data-clone-confirmation-name></strong>
            </div>            <input type="text" name="confirmation" required autocomplete="off" data-clone-confirmation-input
                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-[#A8B0BB] focus:ring-2 focus:ring-[#A8B0BB]/20"
                placeholder="اسم مساحة العمل المستهدفة">
            <p class="hidden text-xs font-semibold text-red-600" data-clone-confirmation-error>اسم مساحة الهدف غير مطابق.</p>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                <button type="button" data-close-chart-clone class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 hover:bg-slate-50">إلغاء</button>
                <button type="submit" disabled data-confirm-chart-clone class="rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-extrabold text-[#D1D6DD] transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40">
                    استنساخ الشجرة
                </button>
            </div>
        </form>
    </dialog>
@endif

<script>
    (function () {
        var form = document.querySelector('[data-workspace-create-form]');
        if (!form) return;

        var modal = document.getElementById('workspaceCreationChartModal');
        var nameInput = form.querySelector('input[name="name"]');
        var submit = form.querySelector('button[type="submit"]');
        var chartSetup = form.querySelector('[data-create-chart-setup]');
        var sourceValue = form.querySelector('[data-create-source-value]');
        var confirmed = false;

        function submitCreation(clone, sourceId) {
            chartSetup.value = clone ? 'clone' : 'default';
            sourceValue.value = clone ? sourceId : '';
            confirmed = true;
            modal.close();
            form.requestSubmit();
        }

        form.addEventListener('submit', function (event) {
            if (modal && !confirmed) {
                event.preventDefault();
                modal.querySelector('[data-create-workspace-name]').textContent = nameInput.value;
                modal.showModal();
                return;
            }

            submit.disabled = true;
            submit.querySelector('span').textContent = 'جارٍ الإنشاء...';
        });

        if (!modal) return;

        modal.querySelector('[data-create-with-clone]').addEventListener('click', function () {
            submitCreation(true, modal.querySelector('[data-creation-clone-source]').value);
        });
        modal.querySelector('[data-create-with-default]').addEventListener('click', function () {
            submitCreation(false, '');
        });
        modal.querySelector('[data-close-creation-chart]').addEventListener('click', function () {
            modal.close();
        });
    })();

    (function () {
        var modal = document.getElementById('workspaceArchiveModal');
        if (!modal) return;

        var form = modal.querySelector('[data-workspace-archive-form]');
        var nameLabel = modal.querySelector('[data-workspace-confirmation-name]');
        var input = modal.querySelector('[data-workspace-confirmation-input]');
        var error = modal.querySelector('[data-workspace-confirmation-error]');
        var submit = modal.querySelector('[data-confirm-workspace-archive]');
        var expectedName = '';

        document.querySelectorAll('[data-open-workspace-archive]').forEach(function (button) {
            button.addEventListener('click', function () {
                expectedName = button.dataset.workspaceName;
                form.action = button.dataset.workspaceAction;
                nameLabel.textContent = expectedName;
                input.value = '';
                error.classList.add('hidden');
                submit.disabled = true;
                modal.showModal();
                window.setTimeout(function () { input.focus(); }, 50);
            });
        });

        input.addEventListener('input', function () {
            var matches = input.value === expectedName;
            submit.disabled = !matches;
            error.classList.toggle('hidden', matches || input.value === '');
        });

        modal.querySelector('[data-close-workspace-archive]').addEventListener('click', function () {
            modal.close();
        });

        form.addEventListener('submit', function (event) {
            if (input.value !== expectedName) {
                event.preventDefault();
                error.classList.remove('hidden');
                return;
            }
            submit.disabled = true;
            submit.textContent = 'جارٍ الأرشفة...';
        });
    })();

    (function () {
        var modal = document.getElementById('chartCloneModal');
        if (!modal) return;

        var form = modal.querySelector('[data-chart-clone-form]');
        var sourceLabel = modal.querySelector('[data-clone-source-name]');
        var target = modal.querySelector('[data-clone-target]');
        var nameLabel = modal.querySelector('[data-clone-confirmation-name]');
        var input = modal.querySelector('[data-clone-confirmation-input]');
        var error = modal.querySelector('[data-clone-confirmation-error]');
        var submit = modal.querySelector('[data-confirm-chart-clone]');
        var sourceId = '';
        var expectedName = '';

        function updateTarget() {
            var selected = target.options[target.selectedIndex];
            expectedName = selected?.dataset.targetName || '';
            nameLabel.textContent = expectedName;
            input.value = '';
            error.classList.add('hidden');
            submit.disabled = true;
        }

        document.querySelectorAll('[data-open-chart-clone]').forEach(function (button) {
            button.addEventListener('click', function () {
                sourceId = button.dataset.sourceId;
                sourceLabel.textContent = button.dataset.sourceName;
                form.action = button.dataset.cloneAction;

                Array.from(target.options).forEach(function (option) {
                    option.disabled = option.value === sourceId;
                    option.hidden = option.value === sourceId;
                });
                target.value = Array.from(target.options).find(function (option) { return !option.disabled; })?.value || '';
                updateTarget();
                modal.showModal();
            });
        });

        target.addEventListener('change', updateTarget);
        input.addEventListener('input', function () {
            var matches = input.value === expectedName;
            submit.disabled = !matches;
            error.classList.toggle('hidden', matches || input.value === '');
        });
        modal.querySelector('[data-close-chart-clone]').addEventListener('click', function () {
            modal.close();
        });
        form.addEventListener('submit', function (event) {
            if (input.value !== expectedName) {
                event.preventDefault();
                error.classList.remove('hidden');
                return;
            }
            submit.disabled = true;
            submit.textContent = 'جارٍ الاستنساخ...';
        });
    })();
</script>
<script>
    // قوائم «⋯» + البحث والتصفية + نافذة تعديل الاسم + لوحة الإنشاء
    (function () {
        function closeMenus(except) {
            document.querySelectorAll('[data-menu]').forEach(function (menu) {
                if (menu === except) return;
                menu.classList.add('hidden');
                var toggle = menu.parentElement.querySelector('[data-menu-toggle]');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            });
        }

        document.querySelectorAll('[data-menu-toggle]').forEach(function (toggle) {
            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                var menu = toggle.parentElement.querySelector('[data-menu]');
                var willOpen = menu.classList.contains('hidden');
                closeMenus(menu);
                menu.classList.toggle('hidden', !willOpen);
                toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });
        document.addEventListener('click', function () { closeMenus(null); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeMenus(null); });

        // البحث + التصفية بالنوع
        var cards = Array.from(document.querySelectorAll('[data-workspace-card]'));
        var search = document.querySelector('[data-workspace-search]');
        var count = document.querySelector('[data-workspace-count]');
        var empty = document.querySelector('[data-workspace-empty]');
        var filters = Array.from(document.querySelectorAll('[data-filter]'));
        var kind = 'all';

        function applyFilters() {
            var q = search ? search.value.trim().toLowerCase() : '';
            var shown = 0;
            cards.forEach(function (card) {
                var ok = (kind === 'all' || card.dataset.kind === kind) && (!q || card.dataset.name.toLowerCase().indexOf(q) !== -1);
                card.classList.toggle('hidden', !ok);
                if (ok) shown++;
            });
            if (count) count.textContent = shown + ' مساحة عمل';
            if (empty) empty.classList.toggle('hidden', shown > 0);
        }

        if (search) search.addEventListener('input', applyFilters);
        filters.forEach(function (button) {
            button.addEventListener('click', function () {
                kind = button.dataset.filter;
                filters.forEach(function (other) { other.setAttribute('aria-pressed', other === button ? 'true' : 'false'); });
                applyFilters();
            });
        });
        applyFilters();

        // لوحة إنشاء مساحة جديدة
        var createToggle = document.querySelector('[data-toggle-create]');
        var createPanel = document.querySelector('[data-create-panel]');
        if (createToggle && createPanel) {
            createToggle.addEventListener('click', function () {
                createPanel.classList.toggle('hidden');
                if (!createPanel.classList.contains('hidden')) {
                    var field = createPanel.querySelector('input[name="name"]');
                    if (field) field.focus();
                }
            });
        }

        // نافذة تعديل الاسم
        var renameModal = document.getElementById('workspaceRenameModal');
        if (renameModal) {
            var renameForm = renameModal.querySelector('[data-workspace-rename-form]');
            var renameInput = renameModal.querySelector('[data-rename-input]');
            var renameId = renameModal.querySelector('[data-rename-id]');

            document.querySelectorAll('[data-open-workspace-rename]').forEach(function (button) {
                button.addEventListener('click', function () {
                    closeMenus(null);
                    renameForm.action = button.dataset.workspaceAction;
                    renameId.value = button.dataset.workspaceId;
                    renameInput.value = button.dataset.workspaceName;
                    renameModal.showModal();
                    window.setTimeout(function () { renameInput.focus(); renameInput.select(); }, 50);
                });
            });
            renameModal.querySelector('[data-close-workspace-rename]').addEventListener('click', function () {
                renameModal.close();
            });

            @if ($renameFailedId)
                var failedButton = document.querySelector('[data-open-workspace-rename][data-workspace-id="{{ $renameFailedId }}"]');
                if (failedButton) {
                    renameForm.action = failedButton.dataset.workspaceAction;
                    renameModal.showModal();
                }
            @endif
        }

        // أرشفة/استنساخ: أغلق القائمة عند فتح النافذة
        document.querySelectorAll('[data-open-workspace-archive], [data-open-chart-clone]').forEach(function (button) {
            button.addEventListener('click', function () { closeMenus(null); });
        });
    })();
</script>
@endsection

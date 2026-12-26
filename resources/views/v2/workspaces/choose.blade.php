@extends('layouts.guest')

@section('title', 'اختيار مساحة العمل | '.config('app.name'))

@push('head')
    @vite(['resources/css/v2/workspaces.css', 'resources/js/v2/workspaces.js'])
@endpush

@section('content')
@php
    // شجرة الحسابات مفهوم يخص المساحات الفرعية فقط — المساحة الرئيسية تُستثنى من كل منطق
    // النسخ/الاستنساخ هنا.
    $ownedWorkspaces = $subWorkspaces->filter(fn ($item) => (bool) $item->pivot->is_owner)->values();
    $hasClonePair = $subWorkspaces->contains(fn ($source) => $ownedWorkspaces->contains(fn ($target) => $target->id !== $source->id));
    // هذا المشروع: مساحة عمل واحدة فقط (config/workspaces.php) — يختفي زر الإنشاء متى وصلنا الحد.
    $canAddWorkspace = can_create_workspaces() && $subWorkspaces->count() < (int) config('workspaces.max_active_branches', 1);
    $listedWorkspaces = $workspaces->reject(fn ($item) => $item->isMain())->values();
    $kindOf = fn ($item) => $item->isNoStockKind() ? 'nostock' : ($item->isWeightKind() ? 'weight' : 'pieces');
    $filterLabels = ['all' => 'الكل', 'pieces' => 'قطع', 'weight' => 'وزن', 'nostock' => 'وزن بدون مخزون'];
    $filterCounts = [
        'all' => $listedWorkspaces->count(),
        'pieces' => $listedWorkspaces->filter(fn ($i) => $kindOf($i) === 'pieces')->count(),
        'weight' => $listedWorkspaces->filter(fn ($i) => $kindOf($i) === 'weight')->count(),
        'nostock' => $listedWorkspaces->filter(fn ($i) => $kindOf($i) === 'nostock')->count(),
    ];
    $renameFailedId = $errors->rename->any() ? (int) old('rename_workspace_id') : 0;
    $createOpen = old('name') !== null || $errors->has('name') || $errors->has('workspace') || $errors->has('source_workspace_id');
@endphp
<div class="ws-page">
    <header class="ws-hd">
        <span class="ws-hd__logo" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M6 3h12l4 6-10 12L2 9z"/><path d="M11 3 8 9l4 12 4-12-3-6M2 9h20"/></svg></span>
        <div class="ws-hd__t">
            <h1>اختر مساحة العمل</h1>
            <p>مسجّل دخول كـ {{ auth()->user()->email }}</p>
        </div>
        @if (auth()->user()->isWorkspaceOwner())
        {{-- ثيم المالك الشخصي: مفتاح «الثيم الكلاسيكي» — هنا مفعّل؛ إطفاؤه يرجع للثيم العصري (التصميم القديم) --}}
        <form method="POST" action="{{ route('account.theme') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="theme" value="modern">
            <button type="submit" class="ws-btn ws-theme" role="switch" aria-checked="true" tabindex="-1" title="إطفاء الثيم الكلاسيكي والرجوع للعصري">الثيم الكلاسيكي <span class="ws-sw on" aria-hidden="true"></span></button>
        </form>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ws-btn" tabindex="-1">تسجيل الخروج</button>
        </form>
    </header>

    @if ($workspaces->isNotEmpty())
        @foreach ($workspaces->filter(fn ($item) => $item->isMain()) as $workspace)
            <form method="POST" action="{{ route('workspaces.switch') }}">
                @csrf
                <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                <button type="submit" class="ws-main" data-ws-main>
                    <span class="ws-main__ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span>
                    <span class="ws-main__t"><b>{{ $workspace->name }}</b><span>لوحة رئيسية — إحصائيات وتقارير كل الفروع في مكان واحد</span></span>
                    <span class="ws-main__go">دخول <kbd class="ws-kbd">Ctrl+Enter</kbd></span>
                </button>
            </form>
        @endforeach

        <section class="ws-bar" aria-label="بحث وتصفية">
            <label class="ws-search">
                <span class="sr-only">ابحث عن مساحة عمل</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" data-workspace-search placeholder="ابحث عن مساحة عمل…" autocomplete="off">
                <kbd class="ws-kbd">/</kbd>
            </label>
            <div class="ws-tabs" data-ws-tabs role="group" aria-label="نوع المساحة">
                @foreach ($filterLabels as $key => $label)
                    <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $label }}<b dir="ltr">{{ $filterCounts[$key] }}</b></button>
                @endforeach
            </div>
            @if ($canAddWorkspace)
                <button type="button" data-toggle-create class="ws-btn ws-btn--brand">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                    مساحة جديدة <kbd class="ws-kbd">Ins</kbd>
                </button>
            @endif
        </section>

        <p class="ws-count" data-workspace-count aria-live="polite"></p>
        <section class="ws-grid" data-ws-grid aria-label="مساحات العمل">
            @foreach ($listedWorkspaces as $workspace)
                @php
                    $kind = $kindOf($workspace);
                    $kindLabel = $filterLabels[$kind];
                    $canClone = $ownedWorkspaces->contains(fn ($target) => $target->id !== $workspace->id);
                    $isOwner = (bool) $workspace->pivot->is_owner;
                @endphp
                <div class="ws-card" tabindex="-1" data-workspace-card data-kind="{{ $kind }}" data-name="{{ $workspace->name }}">
                    <form method="POST" action="{{ route('workspaces.switch') }}" class="ws-card__form">
                        @csrf
                        <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                        <button type="submit" class="ws-card__go" tabindex="-1">
                            <span class="ws-ini {{ $kind === 'pieces' ? '' : 'ws-ini--w' }}">{{ mb_substr($workspace->name, 0, 1) }}</span>
                            <span class="ws-card__n">
                                <h3>{{ $workspace->name }}</h3>
                                <span class="ws-chips">
                                    <span class="ws-chip {{ $kind === 'pieces' ? '' : 'ws-chip--w' }}">{{ $kindLabel }}</span>
                                    @if ($isOwner)
                                        <span class="ws-chip">مالك</span>
                                    @endif
                                </span>
                            </span>
                        </button>
                    </form>
                    <span class="ws-card__hint"><kbd class="ws-kbd">Ctrl+Enter</kbd> دخول</span>

                    @if ($isOwner || $canClone)
                        <button type="button" class="ws-kebab" data-menu-toggle tabindex="-1" aria-label="خيارات {{ $workspace->name }}" aria-haspopup="true" aria-expanded="false">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                        </button>
                        <div class="ws-menu" data-menu role="menu">
                            @if ($isOwner)
                                <button type="button" role="menuitem" data-open-workspace-rename
                                    data-workspace-id="{{ $workspace->id }}"
                                    data-workspace-name="{{ $workspace->name }}"
                                    data-workspace-action="{{ route('workspaces.update', $workspace) }}">
                                    تعديل اسم المساحة <kbd class="ws-kbd">F2</kbd>
                                </button>
                            @endif
                            @if ($canClone)
                                <button type="button" role="menuitem" data-open-chart-clone
                                    data-source-id="{{ $workspace->id }}"
                                    data-source-name="{{ $workspace->name }}"
                                    data-clone-action="{{ route('workspaces.clone-chart', $workspace) }}">
                                    نسخ الشجرة
                                </button>
                            @endif
                            @if ($isOwner)
                                <hr>
                                <button type="button" role="menuitem" class="is-danger" data-open-workspace-archive
                                    data-workspace-name="{{ $workspace->name }}"
                                    data-workspace-action="{{ route('workspaces.destroy', $workspace) }}">
                                    حذف (أرشفة) <kbd class="ws-kbd">Del</kbd>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </section>
        <p class="ws-empty" data-workspace-empty hidden>لا توجد مساحة بهذا الاسم</p>
    @else
        <p class="ws-empty">ما عندك أي مساحة عمل بعد — أنشئ أول مساحة للبدء.</p>
        @if ($canAddWorkspace)
            <div><button type="button" data-toggle-create class="ws-btn ws-btn--brand">مساحة جديدة <kbd class="ws-kbd">Ins</kbd></button></div>
        @endif
    @endif
</div>

<footer class="ws-keys" aria-label="اختصارات الصفحة">
    <span><kbd class="ws-kbd">Enter</kbd> الحقل التالي</span>
    <span><kbd class="ws-kbd">↑</kbd><kbd class="ws-kbd">↓</kbd><kbd class="ws-kbd">←</kbd><kbd class="ws-kbd">→</kbd> تنقل</span>
    <span><kbd class="ws-kbd">Ctrl+Enter</kbd> دخول المساحة</span>
    <span><kbd class="ws-kbd">/</kbd> بحث</span>
    <span><kbd class="ws-kbd">Ins</kbd> مساحة جديدة</span>
    <span><kbd class="ws-kbd">F2</kbd> تعديل الاسم</span>
    <span><kbd class="ws-kbd">Del</kbd> أرشفة</span>
    <span><kbd class="ws-kbd">Esc</kbd> إغلاق</span>
    <span class="ws-keys__user">المستخدم: {{ auth()->user()->email }} · {{ $listedWorkspaces->count() }} مساحة عمل</span>
</footer>

{{-- نافذة اختيار إعداد الشجرة عند الإنشاء (قبل نافذة الإنشاء في الترتيب ليأخذ Ctrl+Enter النافذة العلوية) --}}
@if ($subWorkspaces->isNotEmpty())
    <dialog id="workspaceCreationChartModal" class="ws-dlg">
        <h2>كيف تريد إعداد شجرة الحسابات؟</h2>
        <div class="ws-dlg__b">
            <p style="margin:0">اختر إعداد الشجرة لمساحة <strong data-create-workspace-name></strong> قبل إنشائها.</p>
            <div class="ws-note">
                <label for="creationCloneSource" style="display:block;margin-bottom:4px;font-weight:700">استنساخ من مساحة عمل موجودة</label>
                <div class="ws-fld">
                    <select id="creationCloneSource" data-creation-clone-source>
                        @foreach ($subWorkspaces as $sourceWorkspace)
                            <option value="{{ $sourceWorkspace->id }}">{{ $sourceWorkspace->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" data-create-with-clone class="ws-btn" style="margin-top:8px;width:100%">استنساخ الشجرة ثم إنشاء المساحة</button>
            </div>
        </div>
        <div class="ws-dlg__f">
            <button type="button" data-close-creation-chart class="ws-btn">رجوع <kbd class="ws-kbd">Esc</kbd></button>
            <button type="button" data-create-with-default class="ws-btn ws-btn--brand">إنشاء بالشجرة الافتراضية <kbd class="ws-kbd">Ctrl+Enter</kbd></button>
        </div>
    </dialog>
@endif

@if ($canAddWorkspace)
    <dialog id="workspaceCreateModal" class="ws-dlg" @if ($createOpen) data-open="1" @endif>
        <h2>مساحة عمل جديدة</h2>
        <form method="POST" action="{{ route('workspaces.store') }}" data-workspace-create-form>
            @csrf
            <div class="ws-dlg__b">
                @error('workspace')
                    <div class="ws-alert">{{ $message }}</div>
                @enderror
                <div class="ws-fld">
                    <label for="wsCreateName">اسم مساحة العمل</label>
                    <input id="wsCreateName" type="text" name="name" value="{{ old('name') }}" required maxlength="150" placeholder="مثال: {{ config('app.short_name') }} فرع 5 قسم الذهب">
                    @error('name')
                        <p class="ws-err">{{ $message }}</p>
                    @enderror
                </div>
                <div class="ws-fld">
                    <label for="wsCreateKind">نوع مساحة العمل</label>
                    <select id="wsCreateKind" name="sub_kind">
                        <option value="pieces" @selected(old('sub_kind', 'pieces') === 'pieces')>ألماس (قطع مفردة)</option>
                        <option value="weight" @selected(old('sub_kind') === 'weight')>وزن</option>
                        <option value="weight_no_stock" @selected(old('sub_kind') === 'weight_no_stock')>وزن بدون مخزون</option>
                    </select>
                    <small>النوع يُحدَّد الآن ولا يتغير بعد الإنشاء.</small>
                </div>
                @if ($subWorkspaces->isNotEmpty())
                    <input type="hidden" name="chart_setup" value="{{ old('chart_setup') }}" data-create-chart-setup>
                    <input type="hidden" name="source_workspace_id" value="{{ old('source_workspace_id') }}" data-create-source-value>
                    <div class="ws-note">
                        بعد الضغط على «إنشاء» ستختار بين الشجرة الافتراضية أو استنساخ شجرة مساحة عمل أخرى.
                        @error('source_workspace_id')
                            <p class="ws-err">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
            <div class="ws-dlg__f">
                <button type="button" data-close-dialog class="ws-btn">إلغاء <kbd class="ws-kbd">Esc</kbd></button>
                <button type="submit" class="ws-btn ws-btn--brand"><span>إنشاء</span> <kbd class="ws-kbd">Ctrl+Enter</kbd></button>
            </div>
        </form>
    </dialog>
@endif

{{-- نافذة تعديل الاسم. تُعاد فتحها تلقائيًا لو فشل التحقق (data-failed-id). --}}
<dialog id="workspaceRenameModal" class="ws-dlg" data-failed-id="{{ $renameFailedId ?: '' }}">
    <h2>تعديل اسم المساحة</h2>
    <form method="POST" data-workspace-rename-form>
        @csrf
        @method('PATCH')
        <input type="hidden" name="rename_workspace_id" value="{{ old('rename_workspace_id') }}" data-rename-id>
        <div class="ws-dlg__b">
            <div class="ws-fld">
                <label for="wsRenameInput">اسم مساحة العمل الجديد</label>
                <input id="wsRenameInput" type="text" name="workspace_name" required maxlength="150" data-rename-input
                    value="{{ $renameFailedId ? old('workspace_name') : '' }}">
                @if ($renameFailedId)
                    <p class="ws-err">{{ $errors->rename->first('workspace_name') }}</p>
                @endif
            </div>
        </div>
        <div class="ws-dlg__f">
            <button type="button" data-close-workspace-rename data-close-dialog class="ws-btn">إلغاء <kbd class="ws-kbd">Esc</kbd></button>
            <button type="submit" class="ws-btn ws-btn--brand">حفظ <kbd class="ws-kbd">Ctrl+Enter</kbd></button>
        </div>
    </form>
</dialog>

<dialog id="workspaceArchiveModal" class="ws-dlg is-red">
    <h2>أرشفة مساحة العمل</h2>
    <form method="POST" data-workspace-archive-form>
        @csrf
        @method('DELETE')
        <div class="ws-dlg__b">
            <div class="ws-note ws-note--warn">ستختفي المساحة فورًا، ثم تُحذف هي وجميع بياناتها نهائيًا بعد 90 يومًا.</div>
            <div class="ws-note">للتأكيد اكتب اسم المساحة التالي كما هو:<br><strong data-workspace-confirmation-name></strong></div>
            <div class="ws-fld">
                <input type="text" name="confirmation" required autocomplete="off" data-workspace-confirmation-input placeholder="اسم مساحة العمل" aria-label="تأكيد الاسم">
                <p class="ws-err hidden" data-workspace-confirmation-error>اسم المساحة غير مطابق.</p>
            </div>
        </div>
        <div class="ws-dlg__f">
            <button type="button" data-close-workspace-archive class="ws-btn">إلغاء <kbd class="ws-kbd">Esc</kbd></button>
            <button type="submit" disabled data-confirm-workspace-archive class="ws-btn ws-btn--red">أرشفة وحذف بعد 90 يومًا</button>
        </div>
    </form>
</dialog>

@if ($hasClonePair)
    <dialog id="chartCloneModal" class="ws-dlg">
        <h2>استنساخ شجرة الحسابات</h2>
        <form method="POST" data-chart-clone-form>
            @csrf
            <div class="ws-dlg__b">
                <p style="margin:0">سيتم نسخ شجرة <strong data-clone-source-name></strong> واستبدال الشجرة الحالية في مساحة الهدف.</p>
                <div class="ws-fld">
                    <label for="cloneTargetWorkspace">مساحة العمل المستهدفة</label>
                    <select id="cloneTargetWorkspace" name="target_workspace_id" required data-clone-target>
                        @foreach ($ownedWorkspaces as $targetWorkspace)
                            <option value="{{ $targetWorkspace->id }}" data-target-name="{{ $targetWorkspace->name }}">{{ $targetWorkspace->name }}</option>
                        @endforeach
                    </select>
                    @error('target_workspace_id')
                        <p class="ws-err">{{ $message }}</p>
                    @enderror
                </div>
                <div class="ws-note ws-note--amber">
                    يجب أن تكون مساحة الهدف فارغة من العمليات. تُنسخ الشجرة كاملة نسخة طبق الأصل بنفس الأكواد والأسماء والترتيب (بما فيها حسابات العملاء والموردين).
                    للتأكيد اكتب اسم مساحة الهدف كما هو:<br>
                    <strong data-clone-confirmation-name></strong>
                </div>
                <div class="ws-fld">
                    <input type="text" name="confirmation" required autocomplete="off" data-clone-confirmation-input placeholder="اسم مساحة العمل المستهدفة" aria-label="تأكيد اسم الهدف">
                    <p class="ws-err hidden" data-clone-confirmation-error>اسم مساحة الهدف غير مطابق.</p>
                </div>
            </div>
            <div class="ws-dlg__f">
                <button type="button" data-close-chart-clone class="ws-btn">إلغاء <kbd class="ws-kbd">Esc</kbd></button>
                <button type="submit" disabled data-confirm-chart-clone class="ws-btn ws-btn--brand">استنساخ الشجرة</button>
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
@endsection

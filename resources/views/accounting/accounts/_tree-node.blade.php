@php
    $indent = ($account->level - 1) * 24;
    $children = $childrenByParent->get($account->id, collect())->filter(fn ($c) => isset($visibleIds[$c->id]));
    $hasChildren = $children->isNotEmpty();
    $allChildren = $childrenByParent->get($account->id, collect());
    $balanceBadge = $account->normal_balance === 'debit' ? 'bg-sky-50 text-sky-700' : 'bg-purple-50 text-purple-700';
    $netBalance = $accountNetBalances[$account->id] ?? 0.0;
    $isZeroBalance = abs($netBalance) < 0.01;
    $canDelete = ! $account->is_system && $allChildren->isEmpty();
    $deleteConfirmMessage = $isZeroBalance
        ? 'هل تريد حذف الحساب "'.$account->name_ar.'"؟'
        : 'تنبيه: رصيد الحساب "'.$account->name_ar.'" غير صفري! حذفه بيحذف كل سطوره من القيود المرتبطة فيه (مو القيود كاملة)، وهذا يكسر توازنها. متأكد تبي تكمل؟';
@endphp
<div data-node>
    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 transition hover:bg-[#A8B0BB]/[0.035]" style="padding-right: {{ $indent + 20 }}px">
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2.5">
            @if ($hasChildren)
                <button type="button" data-branch-toggle aria-expanded="true" aria-label="طي أو فتح فروع حساب {{ $account->name_ar }}"
                    class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="chevron-down" class="h-4 w-4"></i>
                </button>
            @else
                <span class="inline-block h-6 w-6 shrink-0"></span>
            @endif
            <span class="inline-flex shrink-0 rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-500">{{ $account->code }}</span>
            <span class="truncate text-sm {{ $account->is_group ? 'font-extrabold text-slate-800' : 'font-medium text-slate-700' }}">{{ $account->name_ar }}</span>
            <span class="inline-flex shrink-0 rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">{{ $account->typeLabel() }}</span>
            <span class="inline-flex shrink-0 rounded-lg px-2 py-0.5 text-[10px] font-bold {{ $balanceBadge }}">{{ $account->normal_balance === 'debit' ? 'مدين' : 'دائن' }}</span>
            @if ($account->is_system)
                <span class="inline-flex shrink-0 rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">نظامي</span>
            @endif
            @if (! $account->is_active)
                <span class="inline-flex shrink-0 rounded-lg bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600">معطّل</span>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-1">
            <button type="button" class="edit-account-btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-[#A8B0BB]/10 hover:text-[#14532D]"
                title="تعديل الحساب"
                data-id="{{ $account->id }}" data-name="{{ $account->name_ar }}"
                data-active="{{ $account->is_active ? '1' : '0' }}" data-manual="{{ $account->allow_manual_entries ? '1' : '0' }}"
                data-group="{{ $account->is_group ? '1' : '0' }}" data-system="{{ $account->is_system ? '1' : '0' }}">
                <i data-lucide="pencil" class="h-4 w-4"></i>
            </button>
            @if ($canDelete)
                <form method="POST" action="{{ route('accounting.accounts.destroy', $account) }}"
                    data-confirm="{{ $deleteConfirmMessage }}" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" title="حذف الحساب"
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                    </button>
                </form>
            @endif
        </div>
    </div>
    @if ($hasChildren)
        <div data-children>
            @foreach ($children as $child)
                <div class="border-t border-slate-100">
                    @include('accounting.accounts._tree-node', ['account' => $child, 'visibleIds' => $visibleIds, 'childrenByParent' => $childrenByParent, 'accountNetBalances' => $accountNetBalances])
                </div>
            @endforeach
        </div>
    @endif
</div>

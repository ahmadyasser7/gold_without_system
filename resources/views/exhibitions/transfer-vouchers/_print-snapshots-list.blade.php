@if ($snapshots->isEmpty())
    <div class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
        <p class="text-xs text-slate-400">ما فيه نسخ معتمدة لهذا السند بعد.</p>
    </div>
@else
    <div class="space-y-2.5">
        @foreach ($snapshots as $snapshot)
            <a href="{{ route('exhibitions.vouchers.print-snapshots.show', [$exhibition, $voucher, $snapshot]) }}" target="_blank"
                class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:bg-slate-50">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $snapshot->type === 'illustrated' ? 'bg-violet-50 text-violet-700 ring-violet-100' : 'bg-sky-50 text-sky-700 ring-sky-100' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $snapshot->type === 'illustrated' ? 'bg-violet-500' : 'bg-sky-500' }}"></span>
                            {{ $snapshot->type === 'illustrated' ? 'مصوّر' : 'عادي' }}
                        </span>
                        <span class="text-[11px] text-slate-400">{{ $snapshot->created_at->format('Y/m/d h:i A') }}</span>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500">اعتمدها {{ $snapshot->approvedBy?->name ?? 'غير معروف' }}</p>
                </div>
                <i data-lucide="external-link" class="h-4 w-4 shrink-0 text-slate-400"></i>
            </a>
        @endforeach
    </div>
@endif

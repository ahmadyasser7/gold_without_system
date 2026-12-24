@if ($snapshots->isEmpty())
  <p class="xf-h">لا توجد نسخ معتمدة لهذا السند بعد.</p>
@else
  @foreach ($snapshots as $snapshot)
    <a class="ex-row" href="{{ route('exhibitions.vouchers.print-snapshots.show', [$exhibition, $voucher, $snapshot]) }}" target="_blank"><span><b>{{ $snapshot->type === 'illustrated' ? 'مصوّر' : 'عادي' }}</b> — اعتمدها {{ $snapshot->approvedBy?->name ?? 'غير معروف' }}</span><span class="mono">{{ $snapshot->created_at->format('Y/m/d h:i A') }}</span></a>
  @endforeach
@endif

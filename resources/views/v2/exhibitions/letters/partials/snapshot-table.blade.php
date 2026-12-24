@php $s = $letter->snapshot; $cur = $letter->data['currency_label'] ?? ''; $f = fn ($n) => number_format((float) $n, 2); @endphp
<section class="xf-card"><h2>جدول القطع (مجمّد وقت الإنشاء)</h2>
@if ($letter->stage === 'departure')
  <table class="xf-t"><thead><tr><th>العيار</th><th class="e">العدد</th><th class="e">ذهب (جم)</th><th class="e">ذهب الصافي (جم)</th><th class="e">الألماس (جم)</th><th class="e">الحجر الملون (جم)</th><th class="e">القيمة</th></tr></thead><tbody>
    @foreach ($s['rows'] ?? [] as $r)<tr><td>{{ $r['karat'] }}</td><td class="e mono">{{ $r['count'] }}</td><td class="e mono">{{ $f($r['gold_weight']) }}</td><td class="e mono">{{ $f($r['net_gold_weight']) }}</td><td class="e mono">{{ $f($r['diamond_weight']) }}</td><td class="e mono">{{ $f($r['colored_stone_weight']) }}</td><td class="e mono">{{ $f($r['value']) }}</td></tr>@endforeach
  </tbody><tfoot><tr style="font-weight:600"><td>الإجمالي</td><td class="e mono">{{ $s['total_count'] ?? 0 }}</td><td class="e mono">{{ $f($s['total_gold_weight'] ?? 0) }}</td><td colspan="3"></td><td class="e mono">{{ $f($s['total_value'] ?? 0) }} {{ $cur }}</td></tr></tfoot></table>
@else
  <div class="xf-g">
    @foreach ([['الإجمالي المصدَّر', 'total'], ['رجعت للمملكة', 'remaining'], ['بيعت بالخارج', 'sold']] as [$l, $p])
      <div class="xf-f" style="border:1px solid var(--c-line);border-radius:4px;padding:8px 12px"><small style="color:#667">{{ $l }}</small><div><b class="mono" style="font-size:16px">{{ $s[$p.'_count'] ?? 0 }}</b> قطعة</div><small>{{ $f($s[$p.'_gold_weight'] ?? 0) }} جم ذهب — {{ $f($s[$p.'_value'] ?? 0) }} {{ $cur }}</small></div>
    @endforeach
  </div>
@endif
</section>

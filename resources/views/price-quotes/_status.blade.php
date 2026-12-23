@php
    $tone = ['open' => 'bg-amber-50 text-amber-700 ring-amber-100', 'partial' => 'bg-sky-50 text-sky-700 ring-sky-100', 'closed' => 'bg-slate-100 text-slate-500 ring-slate-200'][$status];
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $tone }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ \App\Models\PriceQuote::STATUSES[$status] }}
</span>

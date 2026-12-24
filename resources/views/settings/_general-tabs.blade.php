{{-- تبويبات الإعدادات العامة: البيانات العامة | الربط مع زاتكا --}}
@php $isMainWs = current_workspace()?->isMain(); @endphp
@if (! $isMainWs && current_employee()?->is_admin && zatca_settings_allowed())
    <nav class="flex flex-wrap gap-1.5 rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-sm" aria-label="تبويبات الإعدادات العامة">
        <a href="{{ route('settings.general') }}" class="flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition {{ request()->routeIs('settings.general*') ? 'bg-[#14532D] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
            <i data-lucide="building-2" class="h-4 w-4"></i> البيانات العامة
        </a>
        <a href="{{ route('settings.zatca') }}" class="flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition {{ request()->routeIs('settings.zatca*') ? 'bg-[#14532D] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
            <i data-lucide="shield-check" class="h-4 w-4"></i> الربط مع زاتكا
        </a>
    </nav>
@endif

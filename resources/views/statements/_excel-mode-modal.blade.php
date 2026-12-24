{{-- نافذة اختيار نوع تصدير Excel: إجماليات فقط أو تفصيل كامل. المتغير: $exportRoute --}}
<div id="excelModeModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" onclick="if(event.target===this)this.classList.add('hidden'),this.classList.remove('flex')">
    <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
        <h3 class="text-base font-bold text-slate-800">تنزيل Excel</h3>
        <p class="mt-1 text-xs text-slate-500">اختر نوع الكشف المطلوب:</p>
        <div class="mt-4 grid gap-2">
            <button type="submit" form="statementFiltersForm" formaction="{{ $exportRoute }}" name="mode" value="totals"
                onclick="setTimeout(function(){var m=document.getElementById('excelModeModal');m.classList.add('hidden');m.classList.remove('flex')},300)"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-[#16856B] hover:bg-emerald-100">إجماليات فقط</button>
            <button type="submit" form="statementFiltersForm" formaction="{{ $exportRoute }}" name="mode" value="detailed"
                onclick="setTimeout(function(){var m=document.getElementById('excelModeModal');m.classList.add('hidden');m.classList.remove('flex')},300)"
                class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">بالتفصيل</button>
            <button type="button" onclick="var m=document.getElementById('excelModeModal');m.classList.add('hidden');m.classList.remove('flex')"
                class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-slate-600">إلغاء</button>
        </div>
    </div>
</div>

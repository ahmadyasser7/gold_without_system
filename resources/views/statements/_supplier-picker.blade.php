{{-- منتقي الموردين (بحث حي + اختيار متعدد + «الكل») — يتطلب نموذجًا بمعرّف statementFiltersForm والمتغير \$pickedSuppliers --}}
            <div class="relative" id="supplierPickerWrap" data-onboarding-id="statements-supplier-picker">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="supplier_search" class="block text-xs font-semibold text-slate-600">الموردين</label>
                    <label class="flex cursor-pointer items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                        <input type="checkbox" id="all_suppliers" name="all" value="1" data-all-toggle {{ $all ? 'checked' : '' }}
                            class="h-3.5 w-3.5 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                        كشف كامل لجميع الموردين
                    </label>
                </div>
                <div id="supplierPickerBody">
                    <div class="relative">
                        <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input id="supplier_search" type="search" autocomplete="off"
                            data-supplier-search-url="{{ route('suppliers.search') }}"
                            placeholder="اكتب رقم ID، رقم مورد أو اسم مورد..."
                            aria-autocomplete="list" aria-controls="supplierSearchResults" aria-expanded="false"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-9 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    </div>

                    <div id="supplierSearchResults" role="listbox"
                        class="absolute inset-x-0 top-[calc(100%+6px)] z-50 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                        <div data-supplier-results class="max-h-72 overflow-y-auto p-1.5"></div>
                        <div class="border-t border-slate-100 bg-slate-50 px-3 py-2 text-[10px] text-slate-400">
                            يمكنك اختيار أكثر من مورد، وسيظهر كشف حساب مستقل لكل واحد.
                        </div>
                    </div>

                    <div id="selectedSupplierInputs">
                        @foreach ($pickedSuppliers as $pickedSupplier)
                            <input type="hidden" name="supplier_id[]" value="{{ $pickedSupplier->id }}">
                        @endforeach
                    </div>

                    @if ($pickedSuppliers->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($pickedSuppliers as $pickedSupplier)
                                <button type="button" data-remove-supplier="{{ $pickedSupplier->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.06] px-2.5 py-1.5 text-xs font-semibold text-[#7F1D2D] transition hover:bg-red-50">
                                    <span>{{ $pickedSupplier->name }}</span>
                                    <span class="font-mono text-[10px] text-[#7F1D2D]/55">#{{ $pickedSupplier->number }}</span>
                                    <i data-lucide="x" class="h-3.5 w-3.5"></i>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>


@php
    // المرحلة 6 (مرتجع الشراء/الأمانة) من ميزة "الذهب بالوزن": يُضمَّن فقط من
    // _return-item-picker.blade.php لمّا $supportsWeightPool = true عبر
    // $weightPoolPartial = 'partials._purchase-return-weight-pool-lines' (مرتجع الشراء
    // حصرًا — راجع purchase-returns/create|edit.blade.php). نسخة مطابقة لـ
    // _sales-return-weight-pool-lines.blade.php مع فرق واحد فقط: اسم حقل السطر الأصلي
    // المُرسَل بالحقول المخفية هو purchase_invoice_line_id بدل sales_invoice_line_id
    // (راجع PurchaseReturnController::store()/update()). يعرض أسطر فاتورة الشراء
    // الأصلية المعلّمة weight_pool القابلة للإرجاع (جزئيًا أو كليًا)، بعد ما يُبَث حدث
    // return-picker:weight-lines من نفس النموذج (يحمل قائمة weight_lines من استجابة
    // returnableItems JSON). التحقق النهائي القاطع على عدم تجاوز الوزن المتاح يبقى
    // بالسيرفر وقت الحفظ والترحيل — هذا فقط تقييد واجهة (max) + تنبيه فوري.
    $initialWeightLines = $initialWeightLines ?? [];
@endphp

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm mt-5" data-weight-return-picker data-initial-lines="{{ json_encode($initialWeightLines) }}">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#14532D]/[0.08] text-[#14532D]"><i data-lucide="scale" class="h-4 w-4"></i></span>
            إرجاع ذهب بالوزن
        </h2>
    </div>

    <div class="px-5 py-8 text-center" data-weight-return-empty>
        <p class="text-xs text-slate-400">لا توجد أسطر ذهب بالوزن قابلة للإرجاع لهذا الطرف حاليًا.</p>
    </div>

    <div class="hidden overflow-x-auto" data-weight-return-wrap>
        <table class="w-full min-w-[820px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-3 py-3">التصنيف</th>
                    <th class="px-3 py-3">الفاتورة</th>
                    <th class="px-3 py-3">المستودع</th>
                    <th class="px-3 py-3">وزن مُشترى / متاح للإرجاع</th>
                    <th class="px-3 py-3">الوزن المرتجع (جم)</th>
                    <th class="px-3 py-3">سبب الإرجاع</th>
                </tr>
            </thead>
            <tbody data-weight-return-rows class="divide-y divide-slate-100"></tbody>
        </table>
    </div>

    <div class="hidden" data-weight-return-hidden></div>
</section>

<script>
(function () {
    document.querySelectorAll('[data-weight-return-picker]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        var form = root.closest('form');
        if (!form) return;

        var emptyBox = root.querySelector('[data-weight-return-empty]');
        var wrap = root.querySelector('[data-weight-return-wrap]');
        var rowsBox = root.querySelector('[data-weight-return-rows]');
        var hiddenBox = root.querySelector('[data-weight-return-hidden]');

        var pendingInitialLines = [];
        try { pendingInitialLines = JSON.parse(root.dataset.initialLines || '[]'); } catch (e) { pendingInitialLines = []; }

        var availableByLineId = {};
        var addedByLineId = {};

        function formatNumber(n, decimals) {
            decimals = decimals || 3;
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        }

        function escapeHtml(str) {
            var div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        function notifyChanged() {
            form.dispatchEvent(new CustomEvent('weight-return-lines:changed', { bubbles: true }));
        }

        function syncHiddenInputs() {
            hiddenBox.innerHTML = '';
            Object.keys(addedByLineId).forEach(function (lineId) {
                var entry = addedByLineId[lineId];
                hiddenBox.innerHTML +=
                    '<input type="hidden" name="weight_lines[' + lineId + '][purchase_invoice_line_id]" value="' + lineId + '">' +
                    '<input type="hidden" name="weight_lines[' + lineId + '][weight_g_returned]" value="' + entry.weight_g_returned + '">' +
                    '<input type="hidden" name="weight_lines[' + lineId + '][reason]" value="' + escapeHtml(entry.reason || '') + '">';
            });
        }

        function render() {
            rowsBox.innerHTML = '';
            var ids = Object.keys(availableByLineId);

            if (!ids.length) {
                emptyBox.classList.remove('hidden');
                wrap.classList.add('hidden');
                return;
            }
            emptyBox.classList.add('hidden');
            wrap.classList.remove('hidden');

            ids.forEach(function (lineId) {
                var item = availableByLineId[lineId];
                var added = addedByLineId[lineId];
                var remaining = Number(item.weight_g_remaining) || 0;

                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td class="px-3 py-3 text-xs font-bold text-slate-700">' + escapeHtml(item.category_name || '—') + (item.karat ? ' <span class="text-slate-400">(عيار ' + escapeHtml(item.karat) + ')</span>' : '') + '</td>' +
                    '<td class="px-3 py-3"><span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">' + escapeHtml(item.invoice_no) + '</span></td>' +
                    '<td class="px-3 py-3 text-xs text-slate-600">' + escapeHtml(item.warehouse_name || '—') + '</td>' +
                    '<td class="px-3 py-3 text-xs text-slate-600" data-weight-return-remaining>' + formatNumber(item.weight_g) + ' / ' + formatNumber(remaining) + ' جم</td>' +
                    '<td class="px-3 py-3">' +
                        '<input type="number" step="0.001" min="0" max="' + remaining + '" lang="en" dir="ltr" inputmode="decimal" ' +
                        'data-weight-return-amount value="' + (added ? added.weight_g_returned : '') + '" placeholder="0.000" ' +
                        'class="w-28 rounded-xl border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs outline-none transition text-left tabular-nums focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">' +
                        '<p class="mt-1 hidden text-[10px] font-semibold text-red-600" data-weight-return-warning>الوزن أكبر من المتاح.</p>' +
                    '</td>' +
                    '<td class="px-3 py-3"><input type="text" data-weight-return-reason value="' + escapeHtml(added ? added.reason : '') + '" placeholder="اختياري" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10"></td>';

                rowsBox.appendChild(tr);

                var amountInput = tr.querySelector('[data-weight-return-amount]');
                var reasonInput = tr.querySelector('[data-weight-return-reason]');
                var warningEl = tr.querySelector('[data-weight-return-warning]');

                function sync() {
                    var weight = parseFloat(amountInput.value) || 0;
                    var overLimit = weight > remaining + 0.0005;
                    warningEl.classList.toggle('hidden', !overLimit);
                    amountInput.classList.toggle('border-red-400', overLimit);

                    if (weight > 0) {
                        // القيمة المالية المرتجعة بنسبة الوزن المرتجع — لعرض الإجمالي بالبطاقة
                        // الجانبية فقط (data-weight-return-cost)، نفس معادلة الخادم
                        // (تكلفة السطر الأصلي بنسبة الوزن)، لا تُرسل هي نفسها للسيرفر.
                        var unitPrice = Number(item.unit_price) || 0;
                        var weightG = Number(item.weight_g) || 0;
                        var cost = weightG > 0 ? (weight / weightG) * unitPrice : 0;
                        amountInput.dataset.cost = cost;

                        addedByLineId[lineId] = { weight_g_returned: weight, reason: reasonInput.value };
                    } else {
                        amountInput.dataset.cost = '0';
                        delete addedByLineId[lineId];
                    }

                    syncHiddenInputs();
                    notifyChanged();
                }

                amountInput.addEventListener('input', sync);
                reasonInput.addEventListener('input', sync);
                if (added) sync();
            });
        }

        form.addEventListener('return-picker:weight-lines', function (e) {
            var list = (e.detail && e.detail.weightLines) || [];
            availableByLineId = {};
            list.forEach(function (item) { availableByLineId[item.line_id] = item; });

            if (pendingInitialLines.length) {
                pendingInitialLines.forEach(function (line) {
                    if (availableByLineId[line.line_id]) {
                        addedByLineId[line.line_id] = { weight_g_returned: line.weight_g_returned, reason: line.reason || '' };
                    }
                });
                pendingInitialLines = [];
            }

            render();
            syncHiddenInputs();
            notifyChanged();
            if (window.lucide) window.lucide.createIcons();
        });
    });
})();
</script>

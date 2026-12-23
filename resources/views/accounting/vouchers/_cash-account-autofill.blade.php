{{--
    يملأ «الصندوق» تلقائيًا حسب طريقة الدفع (نقدي/تحويل/شبكة) من الافتراضيات المحفوظة لمساحة العمل
    (إعدادات → افتراضيات البيع والدفع). يظل بالإمكان تغييره يدويًا، وإن غيّره المستخدم لا يُستبدل عند تغيير الطريقة
    إلا إن غيّر الطريقة نفسها. لا يعمل مع الصندوق المقفل (سند من صفحة معرض).

    المتغيرات: $formId (id النموذج)، $cashAccounts (الصناديق المسموحة للمستخدم)، $lockedCashAccountId اختياري
--}}
@unless (isset($lockedCashAccountId))
    @php($cashDefaults = \App\Models\Setting::paymentDefaults(collect($cashAccounts ?? [])->pluck('id')))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById(@json($formId));
            if (!form) return;

            var defaults = @json($cashDefaults);
            var cashField = form.querySelector('[name="cash_account_id"]');
            var methodField = form.querySelector('[name="method"]');
            if (!cashField || !methodField) return;
            var cashWrap = cashField.closest('[data-search-select]');

            function apply(onlyIfEmpty) {
                var accountId = defaults[methodField.value];
                if (!accountId || !cashWrap || typeof cashWrap._setSearchSelectValue !== 'function') return;
                if (onlyIfEmpty && cashField.value) return;
                cashWrap._setSearchSelectValue(accountId);
            }

            form.addEventListener('change', function (event) {
                if (event.target === methodField) apply(false);
            });
            window.addEventListener('load', function () { apply(true); });
        });
    </script>
@endunless

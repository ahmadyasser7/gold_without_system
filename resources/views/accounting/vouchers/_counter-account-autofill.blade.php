{{--
    يملأ «الحساب المقابل» تلقائيًا عند اختيار العميل/المورد في نموذج السند: حساب الذمة الخاص به من شجرة الحسابات.
    يظل بالإمكان تغييره يدويًا. حساب ذمة العميل يُنشأ عند أول استخدام، فإن لم يكن موجودًا بعد يُترك الحقل فارغًا
    ويحدده الخادم تلقائيًا عند الحفظ (ويظهر تلميح بذلك). أي قيمة ملأناها لطرف سابق تُمسح عند تغيير الطرف.

    المتغيرات: $formId (id النموذج)، $typeName (payer_type | payee_type)،
               $accountMap ['customer' => [id => accountId], 'supplier' => [id => accountId]]
--}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById(@json($formId));
        if (!form) return;

        var typeName = @json($typeName);
        var accountMap = @json($accountMap);
        var autoSet = false;
        var programmatic = false;
        var hint = null;

        function counterWrap() {
            var field = form.querySelector('[name="counter_account_id"]');
            return field ? field.closest('[data-search-select]') : null;
        }

        function showHint(text) {
            var wrap = counterWrap();
            if (!wrap) return;
            if (!hint) {
                hint = document.createElement('p');
                hint.className = 'mt-1.5 text-xs font-semibold text-slate-500 sm:col-span-2';
                wrap.insertAdjacentElement('afterend', hint);
            }
            hint.textContent = text || '';
            hint.classList.toggle('hidden', !text);
        }

        function setCounter(value) {
            var wrap = counterWrap();
            if (!wrap || typeof wrap._setSearchSelectValue !== 'function') return;
            programmatic = true;
            wrap._setSearchSelectValue(value);
            programmatic = false;
        }

        function clearAuto() {
            if (autoSet) {
                setCounter('');
                autoSet = false;
            }
            showHint('');
        }

        function apply() {
            var typeField = form.querySelector('[name="' + typeName + '"]');
            if (!typeField) return;

            var type = typeField.value;
            if (type !== 'customer' && type !== 'supplier') {
                clearAuto();
                return;
            }

            var partyField = form.querySelector('[name="' + type + '_id"]');
            var partyId = partyField ? partyField.value : '';
            if (!partyId) {
                clearAuto();
                return;
            }

            var accountId = (accountMap[type] || {})[partyId] || '';
            if (accountId) {
                setCounter(accountId);
                autoSet = true;
                showHint('تم تحديد الحساب المقابل تلقائيًا من حساب الطرف المختار.');
            } else {
                if (autoSet) {
                    setCounter('');
                    autoSet = false;
                }
                showHint('سيُحدَّد الحساب المقابل تلقائيًا من حساب الطرف عند الحفظ، ولا حاجة لاختياره.');
            }
        }

        form.addEventListener('change', function (event) {
            var name = event.target && event.target.name;
            if (name === 'counter_account_id') {
                if (!programmatic) {
                    autoSet = false;
                    showHint('');
                }
                return;
            }
            if (name === 'customer_id' || name === 'supplier_id' || name === typeName) apply();
        });
    });
</script>

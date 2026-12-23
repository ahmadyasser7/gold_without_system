{{-- قفل الإرسال المزدوج: بعد أول إرسال صالح للنموذج يُعطَّل زر الإرسال ويُمنع أي إرسال ثانٍ لنفس النموذج
         حتى ينتقل المتصفح (أو يمر 10 ثوانٍ لتنزيل ملف مثلًا). يغطي كل النماذج بما فيها form.submit() البرمجي
         (مودال التأكيد data-confirm). النماذج GET أو target=_blank أو data-allow-resubmit مستثناة.
         inline عمدًا حتى لا يتطلب npm run build عند النشر. الحماية الأساسية بالخادم: PreventDuplicateSubmit. --}}
    <script>
    (function () {
        if (window.__dsGuard) return;
        window.__dsGuard = true;
        var UNLOCK_MS = 10000;

        function controls(form) {
            var list = Array.prototype.slice.call(form.querySelectorAll('button, input[type="submit"], input[type="image"]'));
            if (form.id) list = list.concat(Array.prototype.slice.call(document.querySelectorAll('[form="' + form.id + '"]')));
            return list.filter(function (el) {
                var type = (el.getAttribute('type') || (el.tagName === 'BUTTON' ? 'submit' : '')).toLowerCase();
                return type === 'submit' || type === 'image';
            });
        }

        function eligible(form, submitter) {
            if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-resubmit')) return false;
            var method = ((submitter && submitter.getAttribute && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'get' || method === 'dialog') return false;
            var target = (submitter && submitter.getAttribute && submitter.getAttribute('formtarget')) || form.getAttribute('target') || '';
            return !target || target === '_self';
        }

        function unlock(form) {
            delete form.dataset.submitting;
            delete form.dataset.dsPending;
            controls(form).forEach(function (el) {
                if (el.dataset.dsLocked !== '1') return;
                el.disabled = false;
                el.style.opacity = '';
                el.style.cursor = '';
                delete el.dataset.dsLocked;
            });
        }

        function lock(form) {
            if (form.dataset.submitting === '1') return;
            form.dataset.submitting = '1';
            controls(form).forEach(function (el) {
                if (el.disabled) return;
                el.dataset.dsLocked = '1';
                el.disabled = true;
                el.style.opacity = '0.6';
                el.style.cursor = 'wait';
            });
            window.setTimeout(function () { unlock(form); }, UNLOCK_MS);
        }

        // يمنع الإرسال الثاني قبل أي مستمع آخر (مرحلة capture)، ويقفل بعد انتهاء بقية المستمعين لو لم يُلغَ الإرسال
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!eligible(form, e.submitter)) return;
            if (form.dataset.submitting === '1' || form.dataset.dsPending === '1') {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }
            // علامة فورية: ضغطات متلاحقة بنفس اللحظة تُمنع حتى يُحسم هذا الإرسال بنهاية الدورة
            form.dataset.dsPending = '1';
            window.setTimeout(function () {
                delete form.dataset.dsPending;
                if (!e.defaultPrevented) lock(form);
            }, 0);
        }, true);

        // form.submit() البرمجي (مودال التأكيد وغيره) لا يطلق حدث submit — نقفل قبل الإرسال الأصلي
        var nativeSubmit = HTMLFormElement.prototype.submit;
        HTMLFormElement.prototype.submit = function () {
            if (eligible(this, null)) {
                if (this.dataset.submitting === '1' || this.dataset.dsPending === '1') return;
                lock(this);
            }
            return nativeSubmit.apply(this, arguments);
        };

        // رجوع للصفحة من ذاكرة المتصفح (bfcache): نفتح كل النماذج المقفلة
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;
            document.querySelectorAll('form[data-submitting]').forEach(unlock);
        });
    })();
    </script>

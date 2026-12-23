{{-- V2 · حوار «تسجيل عميل سريع» (فاتورة المبيعات). الحفظ عبر customers.store (JSON) واختيار العميل يتم بجافاسكربت الصفحة.
     المعرّفات ثابتة: dlgCust, fCust, nc-name, nc-phone, nc-tax, nc-err, nc-save, nc-close. --}}
<div id="dlgCust" class="sv-dlg" role="dialog" aria-modal="true" aria-label="تسجيل عميل سريع" hidden>
    <form id="fCust" class="qp" style="--dw:440px" novalidate>
        <div class="qp__h">
            <h2>تسجيل عميل سريع</h2><span class="sp"></span>
            <button type="submit" id="nc-save" class="ui-btn ui-btn--primary">حفظ واختيار العميل <kbd dir="ltr">Ctrl+Enter</kbd></button>
            <button type="button" class="ui-btn ui-btn--plain" id="nc-close">إلغاء <kbd dir="ltr">Esc</kbd></button>
        </div>
        <div class="qp__b">
            <div class="qp__f full"><label for="nc-name">اسم العميل <b>*</b></label><input id="nc-name" maxlength="150" autocomplete="off"></div>
            <div class="qp__f"><label for="nc-phone">رقم الجوال <b>*</b></label><input id="nc-phone" class="mono" inputmode="tel" dir="ltr" maxlength="30" autocomplete="off" placeholder="05XXXXXXXX"></div>
            <div class="qp__f"><label for="nc-tax">الرقم الضريبي (اختياري)</label><input id="nc-tax" class="mono" inputmode="numeric" dir="ltr" maxlength="50" autocomplete="off" placeholder="3XXXXXXXXXXXXX3"></div>
        </div>
        <div id="nc-err" class="qp__err" role="alert" hidden></div>
    </form>
</div>

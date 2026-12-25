{{-- V2 · حوار «تسجيل عميل سريع» (فاتورة المبيعات). الحفظ عبر customers.store (JSON) واختيار العميل يتم بجافاسكربت الصفحة.
     المعرّفات ثابتة: dlgCust, fCust, nc-name, nc-phone, nc-tax, nc-err, nc-save, nc-close. --}}
<div id="dlgCust" class="sv-dlg" role="dialog" aria-modal="true" aria-label="تسجيل عميل سريع" hidden>
    <form id="fCust" class="qp" style="--dw:540px" novalidate @if (current_employee_can_route('suppliers.store')) data-sup-url="{{ route('suppliers.store') }}" @endif>
        <div class="qp__h">
            <h2 id="nc-title">تسجيل عميل سريع</h2><span class="sp"></span>
            <button type="submit" id="nc-save" class="ui-btn ui-btn--primary"><span id="nc-save-l">حفظ واختيار العميل</span> <kbd dir="ltr">Ctrl+S</kbd></button>
            <button type="button" class="ui-btn ui-btn--plain" id="nc-close">إلغاء <kbd dir="ltr">Esc</kbd></button>
        </div>
        <div class="qp__b">
            <div class="qp__f full" style="display:flex;align-items:center;gap:16px"><span style="font-weight:500">النوع:</span>
                <label style="display:flex;align-items:center;gap:5px;margin:0;cursor:pointer"><input type="radio" name="nc-type" id="nc-iscust" checked style="width:auto;height:auto;margin:0"> عميل</label>
                @if (current_employee_can_route('suppliers.store'))<label style="display:flex;align-items:center;gap:5px;margin:0;cursor:pointer"><input type="radio" name="nc-type" id="nc-issup" style="width:auto;height:auto;margin:0"> مورد</label>@endif</div>
            <div class="qp__f full"><label for="nc-name" id="nc-name-l">اسم العميل <b>*</b></label><input id="nc-name" maxlength="150" autocomplete="off"></div>
            <div class="qp__f"><label for="nc-phone" id="nc-phone-l">رقم الجوال <b>*</b></label><input id="nc-phone" class="mono" inputmode="tel" dir="ltr" maxlength="30" autocomplete="off" placeholder="05XXXXXXXX"></div>
            <div class="qp__f full"><label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="checkbox" id="nc-hastax" style="width:auto;height:auto;margin:0"> يوجد له رقم ضريبي</label></div>
            <div id="nc-taxbox" class="full" style="grid-column:1/-1;display:none;grid-template-columns:1fr 1fr;gap:8px 12px">
                <div class="qp__f"><label for="nc-tax">الرقم الضريبي <b>*</b></label><input id="nc-tax" class="mono" inputmode="numeric" dir="ltr" maxlength="50" autocomplete="off" placeholder="3XXXXXXXXXXXXX3"></div>
                <div class="qp__f"><label for="nc-cr">رقم السجل التجاري</label><input id="nc-cr" class="mono" inputmode="numeric" dir="ltr" maxlength="50" autocomplete="off" placeholder="1010XXXXXX"></div>
                <div class="qp__f full" style="grid-column:1/-1;font-weight:600;font-size:12px;color:#16233b;margin-top:2px">العنوان الوطني</div>
                <div class="qp__f"><label for="nc-bno">رقم المبنى</label><input id="nc-bno" class="mono" inputmode="numeric" dir="ltr" maxlength="20" autocomplete="off" placeholder="1234"></div>
                <div class="qp__f"><label for="nc-street">اسم الشارع</label><input id="nc-street" maxlength="120" autocomplete="off"></div>
                <div class="qp__f"><label for="nc-dist">اسم الحي</label><input id="nc-dist" maxlength="120" autocomplete="off"></div>
                <div class="qp__f"><label for="nc-addno">الرقم الفرعي</label><input id="nc-addno" class="mono" inputmode="numeric" dir="ltr" maxlength="20" autocomplete="off" placeholder="6789"></div>
                <div class="qp__f"><label for="nc-post">الرمز البريدي</label><input id="nc-post" class="mono" inputmode="numeric" dir="ltr" maxlength="20" autocomplete="off" placeholder="12345"></div>
                <div class="qp__f"><label for="nc-short">رمز اختصار العنوان الوطني</label><input id="nc-short" class="mono" dir="ltr" maxlength="20" autocomplete="off" placeholder="RRRD2929"></div>
            </div>
        </div>
        <div id="nc-err" class="qp__err" role="alert" hidden></div>
    </form>
</div>
@include('v2.partials._quick-dialog-nav', ['dlg' => 'dlgCust', 'save' => 'nc-save', 'close' => 'nc-close'])

<script>
(function(){var e=document.querySelector("#nc-short");if(!e)return;e.setAttribute("dir","ltr");e.style.textTransform="uppercase";
e.addEventListener("input",function(){var p=e.selectionStart;var v=e.value.replace(/[٠-٩]/g,function(d){return d.charCodeAt(0)-1632}).replace(/[۰-۹]/g,function(d){return d.charCodeAt(0)-1776}).toUpperCase().replace(/[^A-Z0-9]/g,"");if(v!==e.value){e.value=v;try{e.setSelectionRange(p,p)}catch(x){}}});})();
</script>
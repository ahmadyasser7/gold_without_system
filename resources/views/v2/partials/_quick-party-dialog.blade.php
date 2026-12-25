{{-- V2 · حوار «إضافة طرف» السريع (عميل/مورد) لسندات العروض وفواتير الشراء. المعرّفات وdata-qa ثابتة لأن جافاسكربت الصفحة يعتمد عليها
     (dlgQA, qaT, qaS, qaNL, qaPR, qaErr, qa-n/p/e/c/t/a/o, qaOk, qaOkL, qaNo). --}}
<div id="dlgQA" class="sv-dlg" role="dialog" aria-modal="true" aria-label="إضافة طرف" hidden>
    <div class="qp" style="--dw:560px">
        <div class="qp__h">
            <h2 id="qaT">مورد جديد</h2><span class="sp"></span>
            <button type="button" class="ui-btn ui-btn--primary" id="qaOk"><span id="qaOkL">حفظ المورد</span> <kbd dir="ltr">Ctrl+S</kbd></button>
            <button type="button" class="ui-btn ui-btn--plain" id="qaNo">إلغاء <kbd dir="ltr">Esc</kbd></button>
        </div>
        <p id="qaS" class="qp__s">أضف بيانات المورد وسيتم اختياره تلقائيًا بعد الحفظ</p>
        <div id="qaErr" class="qp__err" hidden role="alert"></div>
        <div class="qp__b">
            <div class="qp__f full"><label for="qa-n" id="qaNL">اسم المورد *</label><input id="qa-n" data-qa="name" placeholder="مثال: مؤسسة الرؤية للذهب" autocomplete="off"></div>
            <div class="qp__f"><label for="qa-p">رقم الجوال <span id="qaPR" hidden>*</span></label><input id="qa-p" class="mono" data-qa="phone" dir="ltr" placeholder="05xxxxxxxx" autocomplete="off"></div>
            <div class="qp__f"><label for="qa-e">البريد الإلكتروني</label><input id="qa-e" data-qa="email" dir="ltr" placeholder="name@example.com" autocomplete="off"></div>
            <div class="qp__f"><label for="qa-c">السجل التجاري</label><input id="qa-c" class="mono" data-qa="commercial_register" dir="ltr" placeholder="رقم السجل التجاري" autocomplete="off"></div>
            <div class="qp__f"><label for="qa-t">الرقم الضريبي</label><input id="qa-t" class="mono" data-qa="tax_number" dir="ltr" placeholder="الرقم الضريبي" autocomplete="off"></div>
            <div class="qp__f full"><label for="qa-a">العنوان</label><input id="qa-a" data-qa="address" placeholder="المدينة، الحي، الشارع" autocomplete="off"></div>
            <div class="qp__f full"><label for="qa-o">ملاحظات</label><textarea id="qa-o" data-qa="notes" rows="2" placeholder="أي معلومات إضافية عن الطرف..."></textarea></div>
        </div>
    </div>
</div>
@include('v2.partials._quick-dialog-nav', ['dlg' => 'dlgQA', 'save' => 'qaOk', 'close' => 'qaNo'])

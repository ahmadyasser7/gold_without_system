<?php

return [
    // نافذة (بالثواني) يُتجاهل فيها الطلب المتطابق المكرر عند الضغط المتكرر على زر الإرسال. 0 = معطّل.
    'duplicate_window' => (int) env('DUPLICATE_SUBMIT_WINDOW', 8),
];

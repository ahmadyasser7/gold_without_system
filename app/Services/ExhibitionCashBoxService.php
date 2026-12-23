<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Models\Exhibition;
use App\Models\ExhibitionExpense;
use App\Models\ExhibitionExpensePayment;
use App\Models\ExhibitionReturn;
use App\Models\ExhibitionSale;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * صندوق نقدية معرض — يُنشأ اختياريًا لكل معرض (CashAccount::forExhibition) ويشتغل تلقائيًا
 * مع كل خدمات الترحيل الموجودة، لكن رصيده أثناء ما المعرض نشط لا يُقرأ من دفتر الأستاذ
 * (GL) لأن مبيعات/مصاريف المعرض تُرحَّل بفلسفة "ترحيل مؤجل" — القيود الفعلية لها تُنشأ فقط
 * وقت إقفال المعرض (ExhibitionTransferService::postAllAccounting). الرصيد "التشغيلي" هنا
 * محسوب مباشرة من المستندات، وهو المصدر الوحيد الموثوق لمعرفة النقدية الفعلية بالصندوق
 * الآن؛ يطابق رصيد GL فقط بعد الإقفال والترحيل المحاسبي الكامل.
 */
class ExhibitionCashBoxService
{
    /**
     * تحقق صارم من جهة الخادم قبل أي إجراء "قبض/صرف سريع يُرحّل فورًا" من تبويب صندوق
     * معرض (ReceiptVoucherController/PaymentVoucherController). ضروري لأن قفل حقل
     * الصندوق بالواجهة (x-search-select disabled) بصري فقط — القيمة الفعلية المُرسلة
     * تأتي من input مخفي يقدر أي مستخدم يعدّله يدويًا بأدوات المتصفح قبل الإرسال. يرفض
     * الطلب كليًا (403) لو cash_account_id المُرسل ما يطابق صندوق هذا المعرض بالضبط،
     * أو الصندوق معطّل، أو المعرض مُقفل/مؤرشف.
     */
    public function assertCashAccountBelongsToExhibition(Exhibition $exhibition, int $cashAccountId): void
    {
        $cashBox = $exhibition->cashAccount;

        abort_if(
            ! $cashBox
                || ! $cashBox->is_active
                || (int) $cashBox->id !== $cashAccountId
                || in_array($exhibition->status, ['closed', 'archived'], true),
            403,
            'الصندوق المُرسل لا يطابق صندوق نقدية هذا المعرض تحديدًا، أو المعرض/الصندوق غير نشط.'
        );
    }

    public function operationalBalance(CashAccount $cashAccount): float
    {
        $salesTotal = (float) ExhibitionSale::where('cash_account_id', $cashAccount->id)
            ->where('status', 'posted')
            ->sum('total');

        $returnsTotal = (float) ExhibitionReturn::whereHas('exhibitionSale', fn ($q) => $q->where('cash_account_id', $cashAccount->id))
            ->with('lines.exhibitionSaleItem')
            ->get()
            ->sum(fn ($return) => $return->lines->sum(fn ($line) => $line->qty * (float) $line->exhibitionSaleItem->unit_price));

        // paid_now يُحسب بغض النظر عن حالة ترحيل المصروف (draft/posted) — المبلغ خرج فعليًا
        // من الصندوق وقت التسجيل، والترحيل المحاسبي مسألة مؤجلة منفصلة تمامًا.
        $expensesPaidNow = (float) ExhibitionExpense::where('cash_account_id', $cashAccount->id)
            ->where('status', '!=', 'canceled')
            ->sum('paid_now');

        $expensePayments = (float) ExhibitionExpensePayment::where('cash_account_id', $cashAccount->id)->sum('amount');

        $receiptsTotal = (float) ReceiptVoucher::where('cash_account_id', $cashAccount->id)
            ->where('status', 'posted')
            ->sum('amount');

        $paymentsTotal = (float) PaymentVoucher::where('cash_account_id', $cashAccount->id)
            ->where('status', 'posted')
            ->sum('amount');

        return round(
            (float) $cashAccount->opening_balance
            + $salesTotal
            - $returnsTotal
            - $expensesPaidNow
            - $expensePayments
            + $receiptsTotal
            - $paymentsTotal,
            2
        );
    }

    /**
     * تسوية إقفال: تحويل فعلي مُرحّل فورًا من صندوق المعرض لصندوق شركة حقيقي، ثم تعطيل
     * صندوق المعرض. يعيد استخدام موديول "تحويل بين صناديق" الموجود (CashTransfer +
     * CashDocumentPostingService::postTransfer) بدل بناء منطق ترحيل جديد — فحص السيولة
     * بداخله يتعامل مع صندوق المعرض بالرصيد التشغيلي تلقائيًا (راجع CashDocumentPostingService).
     *
     * ملاحظة: $posting تُمرَّر كوسيط لا تُحقن بالـconstructor عمدًا — CashDocumentPostingService
     * نفسها تحقن هذي الخدمة (ExhibitionCashBoxService) لحساب الرصيد التشغيلي بفحوصات السيولة،
     * فحقن الاتجاه المعاكس هنا كان يسبب تبعية دائرية (circular dependency) بحاوية الخدمات.
     */
    public function settle(Exhibition $exhibition, CashAccount $cashAccount, int $toCashAccountId, float $amount, CashDocumentPostingService $posting): CashTransfer
    {
        if ((int) $cashAccount->exhibition_id !== (int) $exhibition->id) {
            throw ValidationException::withMessages(['cash_account' => 'الصندوق لا ينتمي لهذا المعرض.']);
        }

        $destination = CashAccount::findOrFail($toCashAccountId);
        if ($destination->exhibition_id) {
            throw ValidationException::withMessages(['settle_cash_account_id' => 'اختر صندوق شركة حقيقي (غير مرتبط بمعرض) لاستلام الرصيد.']);
        }

        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['settle_amount' => 'مبلغ التسوية يجب أن يكون أكبر من صفر.']);
        }

        return DB::transaction(function () use ($cashAccount, $destination, $amount, $exhibition, $posting) {
            $transfer = CashTransfer::create([
                'from_cash_account_id' => $cashAccount->id,
                'to_cash_account_id' => $destination->id,
                'transfer_date' => now()->toDateString(),
                'amount' => $amount,
                'reference' => $exhibition->code,
                'notes' => 'تسوية إقفال صندوق معرض '.$exhibition->name,
                'transfer_no' => CashTransfer::nextNumber(),
                'status' => 'draft',
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $transfer = $posting->postTransfer($transfer);

            $cashAccount->update(['is_active' => false]);

            return $transfer;
        });
    }
}

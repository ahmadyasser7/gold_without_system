<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Services\CashDocumentPostingService;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CashTransferController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true)
            ? $request->query('status')
            : 'all';

        $transfers = CashTransfer::with(['fromAccount', 'toAccount'])
            ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('transfer_no', 'like', "%{$search}%")
                    ->orWhereHas('fromAccount', fn ($fq) => $fq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('toAccount', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            }))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => CashTransfer::count(),
            'draft' => CashTransfer::where('status', 'draft')->count(),
            'posted_amount' => (float) CashTransfer::where('status', 'posted')->sum('amount'),
        ];

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();

        return view('accounting.cash-transfers.index', compact('transfers', 'search', 'status', 'summary', 'cashAccounts'));
    }

    public function store(Request $request, CashDocumentPostingService $posting)
    {
        $validated = $request->validate([
            'from_cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'to_cash_account_id' => ['required', 'different:from_cash_account_id', TenantRule::exists('cash_accounts')],
            'transfer_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        app(DailyClosingService::class)->assertDateOpen($validated['transfer_date'], 'transfer_date');

        try {
            $posting->assertSufficientCash(
                CashAccount::findOrFail($validated['from_cash_account_id']),
                (float) $validated['amount'],
                $validated['transfer_date'],
            );
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        $transfer = CashTransfer::create($validated + [
            'transfer_no' => CashTransfer::nextNumber(),
            'status' => 'draft',
            'created_by_employee_id' => current_employee()?->id,
        ]);

        return redirect()->route('accounting.cash-transfers.index')->with('status', 'تم حفظ التحويل '.$transfer->transfer_no.' كمسودة.');
    }

    public function post(CashTransfer $cashTransfer, CashDocumentPostingService $posting)
    {
        try {
            $posting->postTransfer($cashTransfer);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', 'تم ترحيل التحويل.');
    }

    public function cancel(CashTransfer $cashTransfer)
    {
        if ($cashTransfer->status === 'posted') {
            return back()->with('error', 'لا يمكن إلغاء تحويل مُرحّل من هنا مباشرة.');
        }

        $cashTransfer->update(['status' => 'canceled']);

        return back()->with('status', 'تم إلغاء التحويل.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\WorkspaceZatcaSetting;
use App\Services\Zatca\ZatcaSubmissionService;
use Illuminate\Http\Request;

/** تقرير حالات زاتكا (pending/cleared/reported/rejected) للمساحة الحالية مع إعادة المحاولة. */
class ZatcaReportController extends Controller
{
    private const STATUSES = ['pending', 'cleared', 'reported', 'rejected'];

    public function index(Request $request)
    {
        abort_if(current_workspace()?->isMain(), 404);

        $status = in_array($request->input('status'), self::STATUSES, true) ? $request->input('status') : null;
        $tab = $request->input('tab') === 'returns' ? 'returns' : 'invoices';

        $count = fn (string $model) => $model::query()->whereNotNull('zatca_status')
            ->selectRaw('zatca_status, count(*) as total')->groupBy('zatca_status')->pluck('total', 'zatca_status');
        $invoiceStats = $count(SalesInvoice::class);
        $returnStats = $count(SalesReturn::class);

        $stats = [];
        foreach (self::STATUSES as $s) {
            $stats[$s] = (int) ($invoiceStats[$s] ?? 0) + (int) ($returnStats[$s] ?? 0);
        }

        $invoices = SalesInvoice::with('customer')->whereNotNull('zatca_status')
            ->when($status, fn ($q) => $q->where('zatca_status', $status))
            ->orderByDesc('posted_at')->orderByDesc('id')->paginate(20, ['*'], 'inv_page')->withQueryString();

        $returns = SalesReturn::with('salesInvoice.customer')->whereNotNull('zatca_status')
            ->when($status, fn ($q) => $q->where('zatca_status', $status))
            ->orderByDesc('posted_at')->orderByDesc('id')->paginate(20, ['*'], 'ret_page')->withQueryString();

        $zatca = WorkspaceZatcaSetting::forWorkspace((int) current_workspace()->id);

        return view('reports.zatca', compact('stats', 'invoices', 'returns', 'status', 'tab', 'zatca'));
    }

    /** إعادة محاولة مستند واحد (type=invoice|return, id). */
    public function retry(Request $request, ZatcaSubmissionService $service)
    {
        abort_if(current_workspace()?->isMain(), 404);

        $data = $request->validate(['type' => ['required', 'in:invoice,return'], 'id' => ['required', 'integer']]);

        // الموديل مقيّد بمساحة العمل الحالية؛ مستند مساحة أخرى = 404.
        $doc = $data['type'] === 'return' ? SalesReturn::findOrFail($data['id']) : SalesInvoice::findOrFail($data['id']);

        $result = $this->submit($service, $data['type'], $doc->id);

        return back()->with(...$this->flash([$result]));
    }

    /** إعادة محاولة المعلقة والمرفوضة (حتى 20) من التبويب الحالي، بترتيب الترحيل لتسلسل ICV. */
    public function bulkRetry(Request $request, ZatcaSubmissionService $service)
    {
        abort_if(current_workspace()?->isMain(), 404);

        $type = $request->input('type') === 'returns' ? 'return' : 'invoice';
        $model = $type === 'return' ? SalesReturn::class : SalesInvoice::class;

        $ids = $model::query()->where('status', 'posted')->whereIn('zatca_status', ['pending', 'rejected'])
            ->orderBy('posted_at')->orderBy('id')->limit(20)->pluck('id');

        if ($ids->isEmpty()) {
            return back()->with('status', 'لا توجد مستندات معلقة أو مرفوضة.');
        }

        return back()->with(...$this->flash($ids->map(fn ($id) => $this->submit($service, $type, $id))->all()));
    }

    private function submit(ZatcaSubmissionService $service, string $type, int $id): array
    {
        $workspaceId = (int) current_workspace()->id;

        return $type === 'return' ? $service->submitReturn($id, $workspaceId) : $service->submitInvoice($id, $workspaceId);
    }

    /** @return array{0: string, 1: string} */
    private function flash(array $results): array
    {
        $accepted = collect($results)->filter(fn ($r) => in_array($r['status'] ?? null, ['reported', 'cleared'], true))->count();
        $skipped = collect($results)->filter(fn ($r) => $r['skipped'] ?? false);
        $failed = count($results) - $accepted - $skipped->count();

        if ($accepted === 0 && $failed === 0 && $skipped->isNotEmpty()) {
            return ['error', $skipped->pluck('message')->filter()->first() ?? 'لا يمكن إرسال هذا المستند.'];
        }

        $message = "تمت معالجة ".count($results)." مستند — {$accepted} مقبول";
        if ($failed > 0) {
            $message .= "، {$failed} لم يُقبل (راجع الحالة)";
        }

        return [$failed > 0 ? 'error' : 'status', $message];
    }
}

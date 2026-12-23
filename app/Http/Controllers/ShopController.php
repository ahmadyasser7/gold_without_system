<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\ShopBranch;
use App\Models\ShopLease;
use App\Models\ShopLeasePayment;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * المحلات والأفرع المؤجَّرة — خاصة بمساحة العمل الرئيسية، ولمالك الحساب فقط.
 * تسجيل فقط (مخطط، عقود، دفعات): لا قيود محاسبية ولا سندات.
 */
class ShopController extends Controller
{
    private function guard(): void
    {
        $workspace = current_workspace();
        abort_unless($workspace?->isMain(), 404);
        // مساحة الإدارة العامة لا تضم موظفين: الوصول لمالك المساحة فقط (يفرضه ResolveWorkspace أيضًا)
        abort_unless((bool) $workspace->pivot?->is_owner, 403, 'هذه الصفحة لمالك الحساب فقط.');
    }

    public function index()
    {
        $this->guard();

        $shops = Shop::with(['branches.leases.payments'])->orderBy('name')->get();

        $owned = 0;
        $rented = 0;
        $monthlyRent = 0.0;
        $dueCount = 0;
        foreach ($shops as $shop) {
            foreach ($shop->branches as $branch) {
                if ($branch->isRented()) {
                    $rented++;
                    $lease = $branch->currentLease();
                    if ($lease?->isActive()) {
                        $monthlyRent += (float) $lease->monthly_rent;
                    }
                    $dueCount += $lease ? $lease->payments->filter(fn ($p) => $p->status() === 'due')->count() : 0;
                } else {
                    $owned++;
                }
            }
        }

        return view('shops.index', compact('shops', 'owned', 'rented', 'monthlyRent', 'dueCount'));
    }

    public function create()
    {
        $this->guard();

        return view('shops.form', ['shop' => new Shop]);
    }

    public function store(Request $request)
    {
        $this->guard();

        $shop = Shop::create($this->validated($request));

        return redirect()->route('main.shops.show', $shop)->with('success', 'تم إنشاء المحل، ارسم مخططه وحدّد أفرعه.');
    }

    public function edit(Shop $shop)
    {
        $this->guard();

        return view('shops.form', compact('shop'));
    }

    public function update(Request $request, Shop $shop)
    {
        $this->guard();

        $shop->update($this->validated($request));

        return redirect()->route('main.shops.show', $shop)->with('success', 'تم تحديث بيانات المحل.');
    }

    public function destroy(Shop $shop)
    {
        $this->guard();

        DB::transaction(function () use ($shop) {
            foreach ($shop->branches()->get() as $branch) {
                $branch->leases()->delete();
                $branch->delete();
            }
            $shop->delete();
        });

        return redirect()->route('main.shops.index')->with('success', 'تم حذف المحل.');
    }

    /** محرر المخطط + العرض ثلاثي الأبعاد. */
    public function show(Shop $shop)
    {
        $this->guard();

        $shop->load('branches.leases');

        $branches = $shop->branches->map(fn (ShopBranch $b) => [
            'id' => $b->id,
            'name' => $b->name,
            'type' => $b->type,
            'x' => $b->x, 'y' => $b->y, 'w' => $b->w, 'h' => $b->h,
            'area' => $b->area,
            'linked_workspace_id' => $b->linked_workspace_id,
            'tenant' => $b->isRented() ? $b->currentLease()?->tenant_name : null,
            'url' => route('main.shops.branches.show', [$shop, $b]),
        ])->values();

        $workspaces = $this->linkableWorkspaces();

        return view('shops.show', compact('shop', 'branches', 'workspaces'));
    }

    /** يحفظ مستطيلات الأفرع كاملة: يحدّث الموجود بالمعرّف، ينشئ الجديد، ويحذف ما أُزيل من الرسم. */
    public function savePlan(Request $request, Shop $shop): JsonResponse
    {
        $this->guard();

        $workspaceIds = $this->linkableWorkspaces()->pluck('id')->all();

        $data = $request->validate([
            'branches' => ['present', 'array', 'max:60'],
            'branches.*.id' => ['nullable', 'integer'],
            'branches.*.name' => ['required', 'string', 'max:120'],
            'branches.*.type' => ['required', Rule::in([ShopBranch::TYPE_OWNED, ShopBranch::TYPE_RENTED])],
            'branches.*.x' => ['required', 'integer', 'min:0', 'max:5000'],
            'branches.*.y' => ['required', 'integer', 'min:0', 'max:5000'],
            'branches.*.w' => ['required', 'integer', 'min:10', 'max:5000'],
            'branches.*.h' => ['required', 'integer', 'min:10', 'max:5000'],
            'branches.*.area' => ['nullable', 'numeric', 'min:0'],
            'branches.*.linked_workspace_id' => ['nullable', Rule::in($workspaceIds)],
        ]);

        $existing = $shop->branches()->get()->keyBy('id');
        $keep = [];

        DB::transaction(function () use ($data, $shop, $existing, &$keep) {
            foreach ($data['branches'] as $row) {
                $payload = [
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'x' => $row['x'], 'y' => $row['y'], 'w' => $row['w'], 'h' => $row['h'],
                    'area' => $row['area'] ?? null,
                    // الربط بمساحة عمل للمملوك فقط
                    'linked_workspace_id' => $row['type'] === ShopBranch::TYPE_OWNED ? ($row['linked_workspace_id'] ?? null) : null,
                ];

                $branch = isset($row['id']) ? $existing->get($row['id']) : null;
                if ($branch) {
                    $branch->update($payload);
                } else {
                    $branch = $shop->branches()->create($payload);
                }
                $keep[] = $branch->id;
            }

            foreach ($existing as $id => $branch) {
                if (! in_array($id, $keep, true)) {
                    $branch->leases()->delete();
                    $branch->delete();
                }
            }
        });

        return response()->json(['ok' => true, 'branches' => $shop->branches()->get(['id', 'name'])]);
    }

    public function branch(Shop $shop, ShopBranch $branch)
    {
        $this->guard();
        abort_unless($branch->shop_id === $shop->id, 404);

        $branch->load('leases.payments');
        $lease = $branch->isRented() ? $branch->currentLease() : null;

        return view('shops.branch', compact('shop', 'branch', 'lease'));
    }

    public function saveLease(Request $request, Shop $shop, ShopBranch $branch)
    {
        $this->guard();
        abort_unless($branch->shop_id === $shop->id && $branch->isRented(), 404);

        $data = $request->validate([
            'tenant_name' => ['required', 'string', 'max:150'],
            'tenant_phone' => ['nullable', 'string', 'max:40'],
            'monthly_rent' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($branch, $data) {
            $lease = $branch->currentLease();
            if ($lease) {
                $lease->update($data);
            } else {
                $lease = $branch->leases()->create($data);
            }
            $lease->syncPayments();
        });

        return redirect()->route('main.shops.branches.show', [$shop, $branch])->with('success', 'تم حفظ العقد وجدول الدفعات.');
    }

    public function destroyLease(Shop $shop, ShopBranch $branch, ShopLease $lease)
    {
        $this->guard();
        abort_unless($branch->shop_id === $shop->id && $lease->shop_branch_id === $branch->id, 404);

        $lease->delete();

        return redirect()->route('main.shops.branches.show', [$shop, $branch])->with('success', 'تم حذف العقد.');
    }

    public function pay(Request $request, Shop $shop, ShopBranch $branch, ShopLeasePayment $payment)
    {
        $this->guard();
        $this->assertPaymentOf($shop, $branch, $payment);

        $data = $request->validate(['paid_at' => ['nullable', 'date']]);
        $payment->update(['paid_at' => $data['paid_at'] ?? today()->toDateString()]);

        return back()->with('success', 'تم تسجيل الدفعة.');
    }

    public function unpay(Shop $shop, ShopBranch $branch, ShopLeasePayment $payment)
    {
        $this->guard();
        $this->assertPaymentOf($shop, $branch, $payment);

        $payment->update(['paid_at' => null]);

        return back()->with('success', 'تم إلغاء تسجيل الدفعة.');
    }

    private function assertPaymentOf(Shop $shop, ShopBranch $branch, ShopLeasePayment $payment): void
    {
        $lease = $payment->lease;
        abort_unless($branch->shop_id === $shop->id && $lease && $lease->shop_branch_id === $branch->id, 404);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /** مساحات العمل الفرعية النشطة المتاحة للحساب الحالي للربط. */
    private function linkableWorkspaces()
    {
        $account = auth()->user();

        $query = $account && method_exists($account, 'workspaces')
            ? $account->workspaces()->where('workspaces.is_active', true)
            : Workspace::query()->where('is_active', true);

        return $query->where('workspaces.type', 'sub')->whereNull('workspaces.archived_at')->orderBy('workspaces.name')->get(['workspaces.id', 'workspaces.name']);
    }
}

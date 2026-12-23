<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionPrintSnapshot;
use App\Models\ExhibitionTransferVoucher;
use App\Models\Setting;
use App\Support\PrintDocumentTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * نسخ طباعة معتمدة "مجمَّدة" لسندات نقل/جرد/مرتجع المعرض — المرحلة 3. append-only
 * بالكامل: store() فقط تُنشئ صفًا جديدًا (لا update/destroy)، وshow() تعرض الصف
 * كما هو من عمود snapshot المجمَّد، بدون أي استعلام حي على القطع/الأسعار الحالية.
 * راجع تعليق migration الجدول ودرس lessons-learned.md #38/#39 قبل أي تعديل هنا —
 * فحص IDOR متداخل إلزامي بكل دالة (exhibition→voucher، وshow تضيف voucher→snapshot)،
 * ولا فحص "معرض مُقفل" إطلاقًا (هذي ميزة أرشفة/تدقيق بحتة تبقى متاحة دائمًا).
 */
class ExhibitionPrintSnapshotController extends Controller
{
    public function index(Exhibition $exhibition, ExhibitionTransferVoucher $voucher)
    {
        abort_unless($voucher->exhibition_id === $exhibition->id, 404);

        $snapshots = $voucher->printSnapshots()->with('approvedBy')->latest('id')->get();

        return view('exhibitions.transfer-vouchers._print-snapshots-list', compact('exhibition', 'voucher', 'snapshots'));
    }

    public function store(Request $request, Exhibition $exhibition, ExhibitionTransferVoucher $voucher)
    {
        abort_unless($voucher->exhibition_id === $exhibition->id, 404);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['plain', 'illustrated'])],
            'header' => ['nullable', 'array'],
            'header.name_ar' => ['nullable', 'string', 'max:150'],
            'header.name_en' => ['nullable', 'string', 'max:150'],
            'header.cr' => ['nullable', 'string', 'max:60'],
            'header.vat' => ['nullable', 'string', 'max:60'],
            'header.addr_ar' => ['nullable', 'string', 'max:200'],
            'header.addr_en' => ['nullable', 'string', 'max:200'],
            'header.mobile' => ['nullable', 'string', 'max:60'],
            'header.origin' => ['nullable', 'string', 'max:60'],
            'header.logo_hidden' => ['nullable', 'boolean'],
        ]);

        $illustrated = $validated['type'] === 'illustrated';
        $printType = $illustrated ? 'exhibition_transfer_voucher_illustrated' : 'exhibition_transfer_voucher';

        // نفس منطق التحميل/الحساب المستخدم بـExhibitionTransferVoucherController::print()
        // حرفيًا — يُعاد تشغيله هنا وقت الاعتماد لضمان أرقام حية من قاعدة البيانات (لا يُوثَق
        // بأي رقم قادم من الطلب/المتصفح لقرار تجميد لا رجعة فيه).
        $voucher->load([
            'createdBy',
            'lines.exhibitionProduct.category',
            'lines.exhibitionProduct.images',
            'lines.exhibitionProduct.exhibitionSupplier',
            'lines.exhibitionProduct.variantValues.definition',
        ]);

        $config = PrintTemplateController::mergeConfigFor($printType, []);
        $setting = Setting::current();

        $defaultTitle = PrintDocumentTypes::defaultPrintTitle($printType);
        $customTitle = trim((string) ($config['document_title'] ?? ''));
        $title = ! $voucher->isTransfer() && ($customTitle === '' || $customTitle === $defaultTitle)
            ? $voucher->typeLabel()
            : ($customTitle ?: $defaultTitle);

        $lines = $voucher->lines;
        $qtyOf = fn ($product) => $voucher->isTransfer() ? max(1, (int) ($product->quantity ?? 1)) : 1;

        $header = $validated['header'] ?? [];
        $logoHidden = (bool) ($header['logo_hidden'] ?? false);
        $logoUrl = (! $logoHidden && ($config['show_logo'] ?? true) && $setting->company_logo)
            ? Storage::url($setting->company_logo)
            : null;

        $linesSnapshot = $lines->map(function ($line) use ($qtyOf) {
            $p = $line->exhibitionProduct;
            $image = $p->images->first();

            return [
                'exhibition_price' => (float) $line->exhibition_price,
                'declared_value' => $line->declared_value !== null ? (float) $line->declared_value : null,
                'product' => [
                    'item_code' => $p->item_code,
                    'name' => $p->name,
                    'category_name' => $p->category?->name,
                    'karat' => $p->karat,
                    'weight_g' => $p->weight_g !== null ? (float) $p->weight_g : null,
                    'net_gold_weight' => $p->weight_g !== null ? $p->netGoldWeight() : null,
                    'diamond_weight' => (float) $p->diamond_weight,
                    'colored_stone_weight' => (float) $p->colored_stone_weight,
                    'model_number' => $p->model_number,
                    'extra_number' => $p->extra_number,
                    'quantity' => (int) ($p->quantity ?? 1),
                    'cost_price' => (float) $p->cost_price,
                    'image_url' => $image ? Storage::url($image->path) : null,
                ],
            ];
        })->values()->all();

        $totalCount = $lines->sum(fn ($l) => $qtyOf($l->exhibitionProduct));
        $totalGold = $lines->sum(fn ($l) => (float) $l->exhibitionProduct->weight_g * $qtyOf($l->exhibitionProduct));
        $totalDiamond = $lines->sum(fn ($l) => (float) $l->exhibitionProduct->diamond_weight * $qtyOf($l->exhibitionProduct));
        $karats = $lines->map(fn ($l) => trim((string) $l->exhibitionProduct->karat))->filter(fn ($k) => $k !== '')->unique()->values();
        $karatTotal = $karats->count() === 1 ? $karats->first() : ($karats->count() > 1 ? 'متعدد' : null);

        $snapshotPayload = [
            'title' => $title,
            'voucher' => [
                'voucher_no' => $voucher->voucher_no,
                'voucher_date' => optional($voucher->voucher_date)->format('Y-m-d'),
                'notes' => $voucher->notes,
                'is_transfer' => $voucher->isTransfer(),
                'type_label' => $voucher->typeLabel(),
            ],
            'exhibition' => ['name' => $exhibition->name],
            'config' => $config,
            'header' => [
                'name_ar' => trim((string) ($header['name_ar'] ?? '')),
                'name_en' => trim((string) ($header['name_en'] ?? '')),
                'cr' => trim((string) ($header['cr'] ?? '')),
                'vat' => trim((string) ($header['vat'] ?? '')),
                'addr_ar' => trim((string) ($header['addr_ar'] ?? '')),
                'addr_en' => trim((string) ($header['addr_en'] ?? '')),
                'mobile' => trim((string) ($header['mobile'] ?? '')),
                'origin' => trim((string) ($header['origin'] ?? '')),
                'logo_url' => $logoUrl,
            ],
            'lines' => $linesSnapshot,
            'totals' => [
                'total_count' => $totalCount,
                'total_gold' => $totalGold,
                'total_diamond' => $totalDiamond,
                'karat_total' => $karatTotal,
            ],
        ];

        $snapshot = ExhibitionPrintSnapshot::create([
            'exhibition_id' => $exhibition->id,
            'exhibition_transfer_voucher_id' => $voucher->id,
            'type' => $validated['type'],
            'snapshot' => $snapshotPayload,
            'employee_id' => current_employee()?->id,
            'ip_address' => $request->ip(),
        ]);

        $url = route('exhibitions.vouchers.print-snapshots.show', [$exhibition, $voucher, $snapshot]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['url' => $url]);
        }

        return redirect($url);
    }

    public function show(Exhibition $exhibition, ExhibitionTransferVoucher $voucher, ExhibitionPrintSnapshot $snapshot)
    {
        abort_unless($voucher->exhibition_id === $exhibition->id, 404);
        abort_unless($snapshot->exhibition_transfer_voucher_id === $voucher->id, 404);

        $data = $snapshot->snapshot;
        $illustrated = $snapshot->type === 'illustrated';

        // إعادة بناء نفس متغيرات print() الحية (voucher/exhibition/lines/config/setting/title)
        // لكن من JSON مجمَّد بدل استعلام حي — transfer-voucher-layout.blade.php تفرّق بين
        // الوضعين عبر $frozen فقط، والباقي بنفس أسماء المتغيرات والبنية.
        $voucher = (object) [
            'voucher_no' => $data['voucher']['voucher_no'] ?? '',
            'voucher_date' => ! empty($data['voucher']['voucher_date']) ? Carbon::parse($data['voucher']['voucher_date']) : null,
            'notes' => $data['voucher']['notes'] ?? null,
        ];
        $isTransfer = (bool) ($data['voucher']['is_transfer'] ?? false);

        $exhibition = (object) ['name' => $data['exhibition']['name'] ?? $exhibition->name];

        $frozenHeader = $data['header'] ?? [];
        $setting = (object) ['company_name' => $frozenHeader['name_ar'] ?? ''];

        $lines = collect($data['lines'] ?? [])->map(function ($line) {
            $p = $line['product'] ?? [];

            $product = (object) [
                'item_code' => $p['item_code'] ?? '',
                'name' => $p['name'] ?? '',
                'category' => ! empty($p['category_name']) ? (object) ['name' => $p['category_name']] : null,
                'karat' => $p['karat'] ?? null,
                'weight_g' => $p['weight_g'] ?? null,
                'net_gold_weight' => $p['net_gold_weight'] ?? null,
                'diamond_weight' => $p['diamond_weight'] ?? 0,
                'colored_stone_weight' => $p['colored_stone_weight'] ?? 0,
                'model_number' => $p['model_number'] ?? null,
                'extra_number' => $p['extra_number'] ?? null,
                'quantity' => $p['quantity'] ?? 1,
                'cost_price' => $p['cost_price'] ?? 0,
                'images' => collect(! empty($p['image_url']) ? [(object) ['preview_url' => $p['image_url']]] : []),
            ];

            return (object) [
                'exhibition_price' => $line['exhibition_price'] ?? 0,
                'declared_value' => $line['declared_value'] ?? null,
                'exhibitionProduct' => $product,
            ];
        });

        $config = $data['config'] ?? [];
        $title = $data['title'] ?? '';
        $frozenLogoUrl = $frozenHeader['logo_url'] ?? null;
        $frozen = true;
        $approvedAt = $snapshot->created_at;
        $approvedByName = $snapshot->approvedBy?->name ?? 'غير معروف';

        return view($illustrated ? 'print.exhibition-transfer-voucher-illustrated' : 'print.exhibition-transfer-voucher', compact(
            'voucher', 'exhibition', 'lines', 'config', 'setting', 'title',
            'frozen', 'isTransfer', 'frozenHeader', 'frozenLogoUrl', 'approvedAt', 'approvedByName'
        ));
    }
}

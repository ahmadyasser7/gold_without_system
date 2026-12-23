<?php

namespace App\Http\Controllers;

use App\Services\PartyExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * معالج استيراد العملاء/الموردين (V2): رفع ← مطابقة أعمدة ← معاينة ← اعتماد.
 * يبني على PartyExcelImportService نفسه (نفس قواعد التحقق)؛ الراوت القديم customers.import.upload يبقى كما هو.
 * الملف المرفوع يُحفظ مؤقتًا بالقرص الخاص تحت رمز عشوائي ويُحذف بعد الاعتماد.
 */
class PartyImportWizardController extends Controller
{
    private const DIR = 'party-imports';

    private function kind(Request $request): string
    {
        return $request->route('kind') === 'supplier' ? 'supplier' : 'customer';
    }

    public function page(Request $request)
    {
        abort_unless(ui_v2(), 404);
        $kind = $this->kind($request);

        return view('customers.import', [
            'partyType' => $kind,
            'fields' => PartyExcelImportService::fieldLabels(),
            'maxRows' => PartyExcelImportService::WIZARD_MAX_ROWS,
        ]);
    }

    public function analyze(Request $request, PartyExcelImportService $importer)
    {
        $v = Validator::make($request->all(), ['excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:2048']], [
            'excel_file.required' => 'اختر ملفًا للرفع.', 'excel_file.mimes' => 'الصيغ المدعومة: xlsx, xls, csv, txt.', 'excel_file.max' => 'حجم الملف أكبر من 2 ميجابايت.',
        ]);
        if ($v->fails()) {
            return response()->json(['message' => $v->errors()->first()], 422);
        }

        $file = $request->file('excel_file');
        $token = bin2hex(random_bytes(16));
        $name = $token.'.'.strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        Storage::disk('local')->putFileAs(self::DIR, $file, $name);

        try {
            $data = $importer->readForWizard(Storage::disk('local')->path(self::DIR.'/'.$name));
        } catch (Throwable $e) {
            Storage::disk('local')->delete(self::DIR.'/'.$name);
            report($e);

            return response()->json(['message' => 'تعذّرت قراءة الملف. تأكد من صيغته أو حمّل القالب.'], 422);
        }

        if ($data['rows'] === []) {
            Storage::disk('local')->delete(self::DIR.'/'.$name);

            return response()->json(['message' => 'لم يُعثر على أي صفوف بعد صف العناوين.'], 422);
        }
        if ($data['total'] > PartyExcelImportService::WIZARD_MAX_ROWS) {
            Storage::disk('local')->delete(self::DIR.'/'.$name);

            return response()->json(['message' => 'الملف يحتوي '.$data['total'].' صفًا؛ الحد الأقصى '.PartyExcelImportService::WIZARD_MAX_ROWS.' صف.'], 422);
        }

        $request->session()->put('party_import.'.$token, $name);

        return response()->json([
            'token' => $token, 'headers' => $data['headers'], 'suggested' => $data['suggested'], 'total' => count($data['rows']),
            'sample' => array_slice(array_values($data['rows']), 0, 3),
        ]);
    }

    public function preview(Request $request, PartyExcelImportService $importer)
    {
        [$analysis] = $this->run($request, $importer);
        if (! is_array($analysis)) {
            return $analysis;
        }

        return response()->json([
            'ready' => $analysis['ready'], 'duplicate' => $analysis['duplicate'], 'error' => $analysis['error'],
            'items' => array_map(fn ($i) => ['row' => $i['row'], 'status' => $i['status'], 'reason' => $i['reason'], 'name' => $i['data']['name'] ?? null, 'phone' => $i['data']['phone'] ?? null, 'tax_number' => $i['data']['tax_number'] ?? null, 'opening_balance' => $i['opening_balance']], $analysis['items']),
        ]);
    }

    public function commit(Request $request, PartyExcelImportService $importer)
    {
        [$analysis, $name] = $this->run($request, $importer);
        if (! is_array($analysis)) {
            return $analysis;
        }

        if ($analysis['ready'] === 0) {
            return response()->json(['message' => 'لا توجد صفوف جاهزة للاعتماد.'], 422);
        }

        $result = $importer->commitAnalyzed($analysis['items'], $this->kind($request));
        Storage::disk('local')->delete(self::DIR.'/'.$name);
        $request->session()->forget('party_import.'.$request->input('token'));

        $kind = $this->kind($request);
        $msg = 'تم استيراد '.$result['created'].($kind === 'supplier' ? ' مورد' : ' عميل').' بنجاح'.($result['skipped'] ? ' وتخطّي '.$result['skipped'].' مكرر' : '').'.';
        if ($result['opening_balances_created'] > 0) {
            $msg .= ' أُنشئت مسودة رصيد افتتاحي بـ'.$result['opening_balances_created'].' — راجعها ورحّلها من «الرصيد الافتتاحي».';
        }
        session()->flash('status', $msg);

        return response()->json($result + ['redirect' => route($kind === 'supplier' ? 'suppliers.index' : 'customers.index'), 'message' => $msg]);
    }

    /** @return array{0: array|\Illuminate\Http\JsonResponse, 1?: string} */
    private function run(Request $request, PartyExcelImportService $importer): array
    {
        $token = (string) $request->input('token');
        $name = $request->session()->get('party_import.'.$token);
        if (! $name || ! Storage::disk('local')->exists(self::DIR.'/'.$name)) {
            return [response()->json(['message' => 'انتهت جلسة الاستيراد؛ ارفع الملف من جديد.'], 410), null];
        }

        $mapping = $request->input('mapping', []);
        $mapping = is_array($mapping) ? $mapping : [];
        if (! in_array('name', $mapping, true)) {
            return [response()->json(['message' => 'يجب مطابقة عمود «الاسم».'], 422), null];
        }
        if ($this->kind($request) === 'customer' && ! in_array('phone', $mapping, true)) {
            return [response()->json(['message' => 'يجب مطابقة عمود «الجوال» للعملاء.'], 422), null];
        }

        $data = $importer->readForWizard(Storage::disk('local')->path(self::DIR.'/'.$name));

        return [$importer->analyze($data['rows'], $mapping, $this->kind($request)), $name];
    }
}

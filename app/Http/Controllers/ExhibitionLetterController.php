<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionLetter;
use App\Models\ExhibitionProduct;
use App\Services\ExhibitionLetterContentService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExhibitionLetterController extends Controller
{
    public function index(Exhibition $exhibition)
    {
        $letters = $exhibition->letters()->latest()->paginate(20);

        return view('exhibitions.letters.index', compact('exhibition', 'letters'));
    }

    public function create(Request $request, Exhibition $exhibition)
    {
        $stage = in_array($request->query('stage'), ['departure', 'return'], true) ? $request->query('stage') : 'departure';
        $letterType = in_array($request->query('letter_type'), ['customs', 'investigations'], true) ? $request->query('letter_type') : 'customs';

        $products = $exhibition->products()->where('origin', 'saudi')->orderBy('karat')->get();
        $lastLetter = $exhibition->letters()->latest()->first();

        return view('exhibitions.letters.create', compact('exhibition', 'stage', 'letterType', 'products', 'lastLetter'));
    }

    public function store(Request $request, Exhibition $exhibition, ExhibitionLetterContentService $service)
    {
        $validated = $request->validate([
            'stage' => ['required', 'in:departure,return'],
            'letter_type' => ['required', 'in:customs,investigations'],
            'port_name' => ['required', 'string', 'max:150'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', TenantRule::exists('exhibition_products')],
            'data' => ['required', 'array'],
        ]);

        $products = empty($validated['product_ids'])
            ? $exhibition->products()->where('origin', 'saudi')->get()
            : $exhibition->products()->where('origin', 'saudi')->whereIn('id', $validated['product_ids'])->get();

        if ($products->isEmpty()) {
            return back()->withInput()->with('error', 'ما فيه قطع لبناء الخطاب عليها.');
        }

        try {
            $snapshot = $validated['stage'] === 'departure'
                ? $service->buildDepartureSnapshot($products)
                : $service->buildReturnSnapshot($products);

            $content = $service->buildContent($exhibition, $validated['stage'], $validated['letter_type'], $validated['data'] + ['port_name' => $validated['port_name']], $snapshot);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        $letter = ExhibitionLetter::create([
            'exhibition_id' => $exhibition->id,
            'letter_no' => ExhibitionLetter::nextNumber($exhibition, $validated['stage'], $validated['letter_type']),
            'stage' => $validated['stage'],
            'letter_type' => $validated['letter_type'],
            'port_name' => $validated['port_name'],
            'status' => 'draft',
            'data' => $validated['data'],
            'snapshot' => $snapshot,
            'content' => $content,
            'created_by_employee_id' => current_employee()?->id,
        ]);

        return redirect()->route('exhibitions.letters.show', $letter)->with('status', 'تم إنشاء الخطاب — '.$letter->letter_no);
    }

    public function show(ExhibitionLetter $letter)
    {
        $letter->load('exhibition', 'createdBy');

        return view('exhibitions.letters.show', compact('letter'));
    }

    public function edit(ExhibitionLetter $letter)
    {
        abort_if($letter->status !== 'draft', 422, 'لا يمكن تعديل خطاب صادر.');

        $letter->load('exhibition');
        $products = $letter->exhibition->products()->where('origin', 'saudi')->orderBy('karat')->get();

        return view('exhibitions.letters.edit', compact('letter', 'products'));
    }

    public function update(Request $request, ExhibitionLetter $letter, ExhibitionLetterContentService $service)
    {
        abort_if($letter->status !== 'draft', 422, 'لا يمكن تعديل خطاب صادر.');

        $validated = $request->validate([
            'port_name' => ['required', 'string', 'max:150'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', TenantRule::exists('exhibition_products')],
            'data' => ['required', 'array'],
        ]);

        $exhibition = $letter->exhibition;
        $products = empty($validated['product_ids'])
            ? $exhibition->products()->where('origin', 'saudi')->get()
            : $exhibition->products()->where('origin', 'saudi')->whereIn('id', $validated['product_ids'])->get();

        if ($products->isEmpty()) {
            return back()->withInput()->with('error', 'ما فيه قطع لبناء الخطاب عليها.');
        }

        try {
            $snapshot = $letter->stage === 'departure'
                ? $service->buildDepartureSnapshot($products)
                : $service->buildReturnSnapshot($products);

            $content = $service->buildContent($exhibition, $letter->stage, $letter->letter_type, $validated['data'] + ['port_name' => $validated['port_name']], $snapshot);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        $letter->update([
            'port_name' => $validated['port_name'],
            'data' => $validated['data'],
            'snapshot' => $snapshot,
            'content' => $content,
        ]);

        return redirect()->route('exhibitions.letters.show', $letter)->with('status', 'تم تحديث الخطاب.');
    }

    public function issue(ExhibitionLetter $letter)
    {
        abort_if($letter->status !== 'draft', 422, 'هذا الخطاب صادر بالفعل.');

        $letter->update(['status' => 'issued', 'issued_at' => now()]);

        return back()->with('status', 'تم اعتماد الخطاب كصادر — ما يتغيّر بعدها.');
    }

    public function destroy(ExhibitionLetter $letter)
    {
        abort_if($letter->status !== 'draft', 422, 'لا يمكن حذف خطاب صادر.');

        $exhibition = $letter->exhibition;
        $letter->delete();

        return redirect()->route('exhibitions.letters.index', $exhibition)->with('status', 'تم حذف الخطاب.');
    }

    public function print(ExhibitionLetter $letter)
    {
        $letter->load('exhibition');

        return view('print.exhibition-letter', compact('letter'));
    }
}

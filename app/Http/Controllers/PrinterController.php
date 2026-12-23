<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use Illuminate\Http\Request;

class PrinterController extends Controller
{
    public function index()
    {
        $printers = Printer::orderBy('name')->get();

        return view('settings.printers', compact('printers'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $printer = Printer::create($validated);

        if ($validated['is_default']) {
            Printer::where('id', '!=', $printer->id)->update(['is_default' => false]);
        }

        return redirect()->route('settings.printers.index')->with('status', 'تمت إضافة الطابعة.');
    }

    public function update(Request $request, Printer $printer)
    {
        $validated = $this->validated($request);

        $printer->update($validated);

        if ($validated['is_default']) {
            Printer::where('id', '!=', $printer->id)->update(['is_default' => false]);
        }

        return redirect()->route('settings.printers.index')->with('status', 'تم تحديث بيانات الطابعة.');
    }

    public function destroy(Printer $printer)
    {
        $printer->delete();

        return back()->with('status', 'تم حذف الطابعة.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'dpi' => ['required', 'integer', 'min:100', 'max:1200'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }
}

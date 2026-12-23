<?php

namespace App\Http\Controllers;

use App\Models\CardDesign;
use App\Models\JewelryItem;
use App\Models\ProductVariantDefinition;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\CardDesignFields;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CardDesignController extends Controller
{
    public function index()
    {
        $cardDesigns = CardDesign::orderBy('name')->get();

        // تصاميم الفروع الأخرى اللي يقدر الحساب يوصلها — للاستدعاء (نسخ) للفرع الحالي.
        $otherBranches = $this->otherAccessibleWorkspaces()->map(function (Workspace $workspace) {
            $workspace->setRelation('designs', CardDesign::withoutGlobalScopes()
                ->where('workspace_id', $workspace->id)->orderBy('name')->get());

            return $workspace;
        })->filter(fn (Workspace $workspace) => $workspace->designs->isNotEmpty())->values();

        return view('settings.card-designs.index', compact('cardDesigns', 'otherBranches'));
    }

    public function import(Request $request)
    {
        $validated = $request->validate(['design_id' => ['required', 'integer']]);

        $source = CardDesign::withoutGlobalScopes()->findOrFail($validated['design_id']);
        abort_unless($this->otherAccessibleWorkspaces()->contains('id', $source->workspace_id), 403);

        // مفاتيح حقول المتغيرات (variant:ID) خاصة بكل فرع — نعيد ربطها بالاسم بتعريفات الفرع الحالي.
        $sourceNames = ProductVariantDefinition::withoutGlobalScopes()
            ->where('workspace_id', $source->workspace_id)->pluck('name', 'id');
        $targetIds = ProductVariantDefinition::pluck('id', 'name');
        $unmatched = 0;

        $layout = $source->layout_json ?? ['version' => 1, 'elements' => []];
        $layout['elements'] = collect($layout['elements'] ?? [])->map(function ($element) use ($sourceNames, $targetIds, &$unmatched) {
            $key = $element['props']['field_key'] ?? null;
            if (is_string($key) && str_starts_with($key, 'variant:')) {
                $newId = $targetIds[$sourceNames[(int) substr($key, 8)] ?? null] ?? null;
                $element['props']['field_key'] = $newId ? 'variant:'.$newId : '';
                $unmatched += $newId ? 0 : 1;
            }

            return $element;
        })->all();

        $name = $source->name;
        while (CardDesign::where('name', $name)->exists()) {
            $name .= ' (مستدعى)';
        }

        $design = CardDesign::create([
            'name' => $name,
            'width_mm' => $source->width_mm,
            'height_mm' => $source->height_mm,
            'background_color' => $source->background_color,
            'layout_json' => $layout,
            'is_default' => false,
            'is_active' => true,
            'created_by_employee_id' => current_employee()?->id,
        ]);

        $message = 'تم استدعاء التصميم إلى هذا الفرع.';
        if ($unmatched) {
            $message .= " تنبيه: {$unmatched} عنصر مرتبط بمتغير غير موجود بهذا الفرع — اربطه بحقل مناسب من المصمم.";
        }

        return redirect()->route('settings.card-designs.builder', $design)->with('status', $message);
    }

    private function otherAccessibleWorkspaces()
    {
        return Auth::user()->workspaces()
            ->where('type', 'sub')->where('is_active', true)
            ->where('workspaces.id', '!=', CurrentWorkspace::id())
            ->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $design = CardDesign::create($validated + [
            'layout_json' => ['version' => 1, 'elements' => []],
            'created_by_employee_id' => current_employee()?->id,
        ]);

        if ($validated['is_default'] ?? false) {
            CardDesign::where('id', '!=', $design->id)->update(['is_default' => false]);
        }

        return redirect()->route('settings.card-designs.builder', $design)->with('status', 'تم إنشاء التصميم — ابدأ ببناء البطاقة.');
    }

    public function builder(CardDesign $cardDesign)
    {
        $variantDefinitions = ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'unit']);
        $previewItem = JewelryItem::latest('id')->first();

        return view('settings.card-designs.builder', [
            'cardDesign' => $cardDesign,
            'fields' => CardDesignFields::all($variantDefinitions),
            'identifierFields' => CardDesignFields::IDENTIFIER_FIELDS,
            'previewItem' => $previewItem,
        ]);
    }

    public function updateSettings(Request $request, CardDesign $cardDesign)
    {
        $validated = $this->validated($request);

        $cardDesign->update($validated);

        if ($validated['is_default'] ?? false) {
            CardDesign::where('id', '!=', $cardDesign->id)->update(['is_default' => false]);
        }

        return redirect()->route('settings.card-designs.index')->with('status', 'تم تحديث بيانات التصميم.');
    }

    public function saveLayout(Request $request, CardDesign $cardDesign)
    {
        $validated = $request->validate([
            'layout_json' => ['required', 'array'],
            'layout_json.elements' => ['required', 'array'],
        ]);

        $cardDesign->update(['layout_json' => $validated['layout_json']]);

        return response()->json(['status' => 'saved']);
    }

    public function previewItem(Request $request, CardDesign $cardDesign)
    {
        $validated = $request->validate(['item_id' => ['nullable', TenantRule::exists('jewelry_items')]]);

        $item = isset($validated['item_id'])
            ? JewelryItem::find($validated['item_id'])
            : JewelryItem::latest('id')->first();

        if (! $item) {
            return response()->json(['fields' => []]);
        }

        return response()->json(['fields' => CardDesignFields::valuesFor($item)]);
    }

    public function destroy(CardDesign $cardDesign)
    {
        $cardDesign->delete();

        return back()->with('status', 'تم حذف التصميم.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'width_mm' => ['required', 'numeric', 'min:5', 'max:500'],
            'height_mm' => ['required', 'numeric', 'min:5', 'max:500'],
            'background_color' => ['nullable', 'string', 'max:16'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_default'] = $request->boolean('is_default');

        return $validated;
    }
}

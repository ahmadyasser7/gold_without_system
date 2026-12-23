<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateAiJewelryImageJob;
use App\Models\AiImageGeneration;
use App\Models\JewelryItem;
use App\Models\Setting;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AiImageGenerationController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'analyzing', 'prompting', 'generating', 'reviewing', 'completed', 'rejected', 'failed'], true)
            ? $request->query('status')
            : 'all';

        $query = AiImageGeneration::with(['item.category', 'referenceImage'])->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $generations = $query->paginate(20)->withQueryString();

        $summary = [
            'total' => AiImageGeneration::count(),
            'in_progress' => AiImageGeneration::whereIn('status', ['pending', 'analyzing', 'prompting', 'generating', 'reviewing'])->count(),
            'completed' => AiImageGeneration::where('status', 'completed')->count(),
            'failed_or_rejected' => AiImageGeneration::whereIn('status', ['failed', 'rejected'])->count(),
        ];

        return view('ai-images.index', compact('generations', 'status', 'summary'));
    }

    public function store(Request $request, JewelryItem $item)
    {
        $setting = Setting::current();
        if (! $setting->anthropic_api_key || ! $setting->openai_api_key) {
            return response()->json(['message' => 'مفتاحي Anthropic وOpenAI لازم يكونوا مُعدّين بالإعدادات العامة قبل استخدام هذي الميزة.'], 422);
        }

        $validated = $request->validate([
            'reference_image_id' => ['required', 'integer', TenantRule::exists('jewelry_item_images')],
        ]);

        $referenceImage = $item->images()->whereKey($validated['reference_image_id'])->first();
        if (! $referenceImage) {
            return response()->json(['message' => 'الصورة المختارة لا تنتمي لهذي القطعة.'], 422);
        }

        if (! $item->category?->model_image) {
            return response()->json(['message' => 'صنف "'.($item->category->name ?? '').'" ما له صورة موديل مُعدّة — أضفها من صفحة إعدادات توليد الصور بالذكاء الاصطناعي أولًا.'], 422);
        }

        $generation = AiImageGeneration::create([
            'jewelry_item_id' => $item->id,
            'reference_image_id' => $referenceImage->id,
            'requested_by_employee_id' => current_employee()?->id,
            'status' => 'pending',
        ]);

        GenerateAiJewelryImageJob::dispatch($generation->id);

        return response()->json(['id' => $generation->id, 'status' => $generation->status]);
    }

    public function show(JewelryItem $item, AiImageGeneration $generation)
    {
        abort_if($generation->jewelry_item_id !== $item->id, 404);

        return response()->json([
            'id' => $generation->id,
            'status' => $generation->status,
            'status_label' => $generation->statusLabel(),
            'finished' => $generation->isFinished(),
            'generated_image_url' => $generation->generated_image_path ? Storage::url($generation->generated_image_path) : null,
            'review_accepted' => $generation->review_accepted,
            'review_notes' => $generation->review_notes,
            'error_message' => $generation->error_message,
        ]);
    }

    public function apply(Request $request, JewelryItem $item, AiImageGeneration $generation)
    {
        abort_if($generation->jewelry_item_id !== $item->id, 404);
        abort_if($generation->status !== 'completed' || ! $generation->generated_image_path, 422, 'الصورة غير جاهزة للاعتماد بعد.');

        $validated = $request->validate([
            'mode' => ['required', 'in:replace,add'],
        ]);

        if ($validated['mode'] === 'replace' && $generation->reference_image_id) {
            $referenceImage = $item->images()->whereKey($generation->reference_image_id)->first();
            if ($referenceImage) {
                $oldPath = $referenceImage->path;
                $referenceImage->update(['path' => $generation->generated_image_path]);
                Storage::disk('public')->delete($oldPath);
            } else {
                $item->images()->create(['path' => $generation->generated_image_path, 'sort_order' => ($item->images()->max('sort_order') ?? 0) + 1]);
            }
        } else {
            $item->images()->create(['path' => $generation->generated_image_path, 'sort_order' => ($item->images()->max('sort_order') ?? 0) + 1]);
        }

        return back()->with('status', 'تم اعتماد الصورة المولّدة بنجاح.');
    }
}

<?php

namespace App\Console\Commands;

use App\Models\StoreReservation;
use App\Models\Workspace;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Console\Command;

class ExpireStoreReservations extends Command
{
    protected $signature = 'app:expire-store-reservations';

    protected $description = 'يحرر سندات أمانة المتجر الإلكتروني اللي انتهت مهلتها بدون شراء، ويرجّع قطعها لحالة متوفرة';

    public function handle(SalesDocumentPostingService $service): int
    {
        // يعمل بلا مساحة عمل محددة عمدًا — يمسح كل الشركات دفعة وحدة (لا Global Scope
        // مفعّل بسياق console). لكل سند نضبط مساحة عمله الخاصة قبل إنشاء المرتجع
        // التابع له، حتى يُرقَّم صح ويُنسب لنفس شركته لا غيرها.
        $expired = StoreReservation::where('status', 'active')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $reservation) {
            CurrentWorkspace::set(Workspace::find($reservation->workspace_id));

            $return = $service->expireStoreReservation($reservation);
            $this->info("تم تحرير السند {$reservation->reservation_no} — مرتجع {$return->return_no}");
        }

        if ($expired->isEmpty()) {
            $this->info('لا توجد سندات منتهية.');
        }

        return self::SUCCESS;
    }
}

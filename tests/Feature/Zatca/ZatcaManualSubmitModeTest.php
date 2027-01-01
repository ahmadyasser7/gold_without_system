<?php

namespace Tests\Feature\Zatca;

use App\Models\WorkspaceZatcaSetting;
use PHPUnit\Framework\TestCase;

class ZatcaManualSubmitModeTest extends TestCase
{
    public function test_manual_mode_flag_and_deadline_constant(): void
    {
        $s = new WorkspaceZatcaSetting(['submit_mode' => 'manual']);
        $this->assertTrue($s->isManual());
        $this->assertFalse((new WorkspaceZatcaSetting(['submit_mode' => 'auto']))->isManual());
        $this->assertFalse((new WorkspaceZatcaSetting())->isManual());
        $this->assertSame(23, WorkspaceZatcaSetting::MANUAL_AUTO_AFTER_HOURS);
    }
}

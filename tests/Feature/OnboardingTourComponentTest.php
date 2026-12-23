<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class OnboardingTourComponentTest extends TestCase
{
    public function test_tour_button_renders_only_when_the_page_registers_steps(): void
    {
        $without = Blade::render('<x-onboarding-tour />');
        $this->assertStringNotContainsString('onboardingTourBtn', $without);

        $with = Blade::render(<<<'BLADE'
            @push('onboarding-steps')
                <script type="application/json">[{"id":"hero","title":"العنوان","description":"الوصف"}]</script>
            @endpush
            <x-onboarding-tour />
        BLADE);
        $this->assertStringContainsString('onboardingTourBtn', $with);
        $this->assertStringContainsString('onboardingStepsData', $with);
        $this->assertStringContainsString('"id":"hero"', $with);
    }
}

<?php

namespace Tests\Feature;

use App\Filament\Resources\Patients\Widgets\PatientStats;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PatientStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-11-20');
    }

    public function test_kpis_sum_contracts_received_and_remaining(): void
    {
        Patient::factory()->create(['admitted_on' => '2026-11-05', 'contract_value' => 20000, 'amount_received' => 5000]);
        Patient::factory()->create(['admitted_on' => '2026-09-01', 'contract_value' => 10000, 'amount_received' => 10000]);
        Patient::factory()->create(['admitted_on' => '2026-11-02', 'contract_value' => 50000, 'amount_received' => 0])->delete();

        $stats = $this->statValues(Livewire::test(PatientStats::class)->instance());

        $this->assertSame([
            'إجمالي المرضى' => '2',
            'إجمالي المستلم (ج.م)' => '15,000.00',
            'إجمالي المتبقي (ج.م)' => '15,000.00',
            'دخلوا هذا الشهر' => '1',
        ], $stats);
    }

    public function test_kpis_follow_the_table_filters(): void
    {
        Patient::factory()->count(2)->create(['contract_value' => 20000, 'amount_received' => 5000]);
        Patient::factory()->fullyPaid()->create();

        $component = Livewire::test(PatientStats::class, [
            'tableFilters' => ['balance_due' => ['value' => '0']],
        ])->instance();

        $stats = $this->statValues($component);

        $this->assertSame('1', $stats['إجمالي المرضى']);
        $this->assertSame('0.00', $stats['إجمالي المتبقي (ج.م)']);
    }

    /**
     * @return array<string, string>
     */
    private function statValues(PatientStats $widget): array
    {
        $method = new \ReflectionMethod($widget, 'getStats');

        return collect($method->invoke($widget))
            ->mapWithKeys(fn ($stat): array => [(string) $stat->getLabel() => (string) $stat->getValue()])
            ->all();
    }
}

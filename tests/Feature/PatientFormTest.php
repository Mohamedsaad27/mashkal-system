<?php

namespace Tests\Feature;

use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PatientFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_patient_can_be_created(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm([
                'name' => 'أحمد محمد',
                'phone' => '01012345678',
                'admitted_on' => '2026-11-01',
                'arrival_supervisor' => 'محمود',
                'contract_value' => 20000,
                'amount_received' => 5000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $patient = Patient::sole();
        $this->assertSame('01012345678', $patient->phone);
        $this->assertSame('20000.00', $patient->contract_value);
        $this->assertSame('5000.00', $patient->amount_received);
        $this->assertSame(15000.0, $patient->amount_remaining);
        $this->assertNull($patient->discharged_on);
    }

    public function test_phone_must_be_an_egyptian_mobile_number(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm([
                'name' => 'أحمد',
                'phone' => '01312345678',
                'admitted_on' => '2026-11-01',
                'arrival_supervisor' => 'محمود',
                'contract_value' => 20000,
                'amount_received' => 5000,
            ])
            ->call('create')
            ->assertHasFormErrors(['phone' => 'regex']);
    }

    public function test_contract_value_is_required(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm([
                'name' => 'أحمد',
                'phone' => '01012345678',
                'admitted_on' => '2026-11-01',
                'arrival_supervisor' => 'محمود',
                'contract_value' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['contract_value' => 'required']);
    }

    public function test_amount_received_cannot_exceed_contract_value(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm([
                'name' => 'أحمد',
                'phone' => '01012345678',
                'admitted_on' => '2026-11-01',
                'arrival_supervisor' => 'محمود',
                'contract_value' => 10000,
                'amount_received' => 12000,
            ])
            ->call('create')
            ->assertHasFormErrors(['amount_received' => 'lte']);
    }

    public function test_remaining_amount_updates_as_amounts_are_entered(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm([
                'contract_value' => 20000,
                'amount_received' => 7500,
            ])
            ->assertSchemaStateSet(['amount_remaining' => '12500.00']);
    }

    public function test_form_has_no_discharge_date(): void
    {
        Livewire::test(CreatePatient::class)
            ->assertFormFieldDoesNotExist('discharged_on');

        Livewire::test(EditPatient::class, ['record' => Patient::factory()->create()->getRouteKey()])
            ->assertFormFieldDoesNotExist('discharged_on');
    }

    public function test_patients_with_balance_due_can_be_filtered(): void
    {
        $owing = Patient::factory()->create(['contract_value' => 20000, 'amount_received' => 5000]);
        $paid = Patient::factory()->fullyPaid()->create();

        Livewire::test(ListPatients::class)
            ->filterTable('balance_due', true)
            ->assertCanSeeTableRecords([$owing])
            ->assertCanNotSeeTableRecords([$paid])
            ->filterTable('balance_due', false)
            ->assertCanSeeTableRecords([$paid])
            ->assertCanNotSeeTableRecords([$owing]);
    }

    public function test_duplicate_phone_numbers_are_allowed(): void
    {
        Patient::factory()->create(['phone' => '01012345678']);

        Livewire::test(CreatePatient::class)
            ->fillForm([
                'name' => 'شقيق المريض',
                'phone' => '01012345678',
                'admitted_on' => '2026-11-01',
                'arrival_supervisor' => 'محمود',
                'contract_value' => 20000,
                'amount_received' => 5000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, Patient::count());
    }
}

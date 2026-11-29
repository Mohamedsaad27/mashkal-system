<?php

namespace Tests\Feature;

use App\Filament\Resources\Incomes\IncomeResource;
use App\Filament\Resources\Incomes\Pages\EditIncome;
use App\Filament\Resources\Incomes\Pages\ListIncomes;
use App\Models\Expense;
use App\Models\Income;
use App\Models\User;
use App\Support\PasswordGate;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IncomePasswordGateTest extends TestCase
{
    use RefreshDatabase;

    private Income $income;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['password' => 'secret-123']));
        $this->income = Income::factory()->create();
    }

    public function test_wrong_password_does_not_open_the_edit_page(): void
    {
        Livewire::test(ListIncomes::class)
            ->callAction(TestAction::make('edit')->table($this->income), ['password' => 'wrong'])
            ->assertHasFormErrors(['password' => 'current_password'])
            ->assertNoRedirect();
    }

    public function test_correct_password_opens_the_edit_page_once(): void
    {
        Livewire::test(ListIncomes::class)
            ->callAction(TestAction::make('edit')->table($this->income), ['password' => 'secret-123'])
            ->assertHasNoFormErrors()
            ->assertRedirect(IncomeResource::getUrl('edit', ['record' => $this->income]));

        Livewire::test(EditIncome::class, ['record' => $this->income->getRouteKey()])
            ->assertNoRedirect();

        Livewire::test(EditIncome::class, ['record' => $this->income->getRouteKey()])
            ->assertRedirect(IncomeResource::getUrl('index'));
    }

    public function test_opening_the_edit_url_directly_redirects_back_to_the_list(): void
    {
        Livewire::test(EditIncome::class, ['record' => $this->income->getRouteKey()])
            ->assertRedirect(IncomeResource::getUrl('index'));
    }

    public function test_an_expired_pass_does_not_open_the_edit_page(): void
    {
        Livewire::test(ListIncomes::class)
            ->callAction(TestAction::make('edit')->table($this->income), ['password' => 'secret-123']);

        $this->travel(5)->minutes();

        Livewire::test(EditIncome::class, ['record' => $this->income->getRouteKey()])
            ->assertRedirect(IncomeResource::getUrl('index'));
    }

    public function test_an_expense_pass_does_not_open_an_income_with_the_same_id(): void
    {
        $expense = Expense::factory()->create();
        $this->assertSame($expense->getKey(), $this->income->getKey());

        PasswordGate::grantEditAccess($expense);

        Livewire::test(EditIncome::class, ['record' => $this->income->getRouteKey()])
            ->assertRedirect(IncomeResource::getUrl('index'));
    }

    public function test_delete_requires_the_password(): void
    {
        Livewire::test(ListIncomes::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($this->income), ['password' => 'wrong'])
            ->assertHasFormErrors(['password' => 'current_password']);

        $this->assertNotSoftDeleted($this->income);

        Livewire::test(ListIncomes::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($this->income), ['password' => 'secret-123'])
            ->assertHasNoFormErrors();

        $this->assertSoftDeleted($this->income);
    }

    public function test_bulk_delete_requires_the_password(): void
    {
        $other = Income::factory()->create();

        Livewire::test(ListIncomes::class)
            ->selectTableRecords([$this->income->getKey(), $other->getKey()])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk(), ['password' => 'wrong'])
            ->assertHasFormErrors(['password' => 'current_password']);

        $this->assertNotSoftDeleted($this->income);

        Livewire::test(ListIncomes::class)
            ->selectTableRecords([$this->income->getKey(), $other->getKey()])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk(), ['password' => 'secret-123']);

        $this->assertSoftDeleted($this->income);
        $this->assertSoftDeleted($other);
    }
}

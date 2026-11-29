<?php

namespace App\Filament\Resources\Patients\Widgets;

use App\Filament\Resources\Patients\Pages\ListPatients;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * KPIs above the patients table; they follow the table's current filters and search.
 */
class PatientStats extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    protected function getTablePage(): string
    {
        return ListPatients::class;
    }

    protected function getStats(): array
    {
        $query = $this->getPageTableQuery()->reorder();

        $total = (clone $query)->count();
        $totalContracts = (float) (clone $query)->sum('contract_value');
        $totalReceived = (float) (clone $query)->sum('amount_received');
        $patientsWithBalanceDue = (clone $query)->whereColumn('amount_received', '<', 'contract_value')->count();
        $admittedThisMonth = (clone $query)
            ->whereBetween('admitted_on', [now()->startOfMonth()->toDateString(), now()->toDateString()])
            ->count();

        return [
            Stat::make('إجمالي المرضى', number_format($total))
                ->description('حسب الفلاتر الحالية')
                ->icon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make('إجمالي المستلم (ج.م)', number_format($totalReceived, 2))
                ->description('من إجمالي عقود '.number_format($totalContracts, 2))
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('إجمالي المتبقي (ج.م)', number_format($totalContracts - $totalReceived, 2))
                ->description(number_format($patientsWithBalanceDue).' مريض متبقي عليهم فلوس')
                ->icon(Heroicon::OutlinedExclamationCircle)
                ->color('danger'),
            Stat::make('دخلوا هذا الشهر', number_format($admittedThisMonth))
                ->description(now()->locale('ar')->translatedFormat('F Y'))
                ->icon(Heroicon::OutlinedCalendarDays),
        ];
    }
}

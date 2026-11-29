<?php

namespace App\Filament\Resources\Patients\Tables;

use App\Models\Patient;
use App\Support\Money;
use App\Support\XlsxDownload;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('admitted_on', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('اسم المريض')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('رقم التليفون')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('admitted_on')
                    ->label('تاريخ الدخول')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('arrival_supervisor')
                    ->label('مشرف الوصول')
                    ->searchable(),
                TextColumn::make('contract_value')
                    ->label('قيمة العقد')
                    ->formatStateUsing(fn (float|string|null $state): string => Money::format($state))
                    ->sortable(),
                TextColumn::make('amount_received')
                    ->label('المبلغ المستلم')
                    ->formatStateUsing(fn (float|string|null $state): string => Money::format($state))
                    ->color('success')
                    ->sortable(),
                TextColumn::make('amount_remaining')
                    ->label('المبلغ المتبقي')
                    ->formatStateUsing(fn (float|string|null $state): string => Money::format($state))
                    ->color(fn (Patient $record): string => $record->amount_remaining > 0 ? 'danger' : 'gray')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->orderByRaw('(contract_value - amount_received) '.($direction === 'desc' ? 'desc' : 'asc'))),
            ])
            ->filters([
                TernaryFilter::make('balance_due')
                    ->label('المبلغ المتبقي')
                    ->placeholder('الكل')
                    ->trueLabel('متبقي عليهم فلوس')
                    ->falseLabel('دفعوا بالكامل')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->withBalanceDue(),
                        false: fn (Builder $query): Builder => $query->whereColumn('amount_received', '>=', 'contract_value'),
                    ),
                TrashedFilter::make()
                    ->label('سلة المحذوفات'),
            ])
            ->headerActions([
                Action::make('exportExcel')
                    ->label('تصدير Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (HasTable $livewire): StreamedResponse => self::export($livewire)),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Export the patients currently shown in the table (with filters applied).
     */
    private static function export(HasTable $livewire): StreamedResponse
    {
        $patients = $livewire->getFilteredSortedTableQuery()->get();

        return XlsxDownload::make(
            'المرضى-'.now()->format('Y-m-d'),
            ['اسم المريض', 'رقم التليفون', 'تاريخ الدخول', 'مشرف الوصول', 'قيمة العقد', 'المبلغ المستلم', 'المبلغ المتبقي'],
            $patients->map(fn (Patient $patient): array => [
                $patient->name,
                $patient->phone,
                $patient->admitted_on->format('Y-m-d'),
                $patient->arrival_supervisor,
                (float) $patient->contract_value,
                (float) $patient->amount_received,
                $patient->amount_remaining,
            ])->all(),
        );
    }
}

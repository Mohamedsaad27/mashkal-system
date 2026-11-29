<?php

namespace App\Filament\Resources\Incomes\Pages;

use App\Filament\Resources\Incomes\IncomeResource;
use App\Support\PasswordGate;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditIncome extends EditRecord
{
    protected static string $resource = IncomeResource::class;

    /**
     * The edit page only opens after the password was confirmed from the income list.
     */
    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (! PasswordGate::consumeEditAccess($this->getRecord())) {
            Notification::make()
                ->title('يجب إدخال كلمة المرور أولًا')
                ->body('اضغط "تعديل" من قائمة الدخل وأدخل كلمة المرور.')
                ->warning()
                ->send();

            $this->redirect($this->getResource()::getUrl('index'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('أدخل كلمة المرور لحذف هذا الدخل (سيذهب إلى سلة المحذوفات).')
                ->schema([PasswordGate::passwordField()]),
            RestoreAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

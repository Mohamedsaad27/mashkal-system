<?php

namespace App\Filament\Resources\Patients\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المريض')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم المريض')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('رقم التليفون')
                            ->tel()
                            ->required()
                            ->length(11)
                            ->regex('/^01[0125]\d{8}$/')
                            ->validationMessages([
                                'regex' => 'رقم التليفون يجب أن يكون 11 رقمًا ويبدأ بـ 010 أو 011 أو 012 أو 015.',
                            ])
                            ->placeholder('01xxxxxxxxx')
                            ->extraInputAttributes(['dir' => 'ltr']),
                        DatePicker::make('admitted_on')
                            ->label('تاريخ الدخول')
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->default(now()),
                        TextInput::make('arrival_supervisor')
                            ->label('مشرف الوصول')
                            ->required()
                            ->maxLength(255),
                    ]),
                Section::make('الحساب المالي')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('contract_value')
                            ->label('قيمة العقد')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999999999)
                            ->step(0.01)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateRemaining($get, $set)),
                        TextInput::make('amount_received')
                            ->label('المبلغ المستلم')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->lte('contract_value')
                            ->validationMessages([
                                'lte' => 'المبلغ المستلم لا يمكن أن يكون أكبر من قيمة العقد.',
                            ])
                            ->step(0.01)
                            ->default(0)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateRemaining($get, $set)),
                        TextInput::make('amount_remaining')
                            ->label('المبلغ المتبقي')
                            ->disabled()
                            ->dehydrated(false)
                            ->suffix('ج.م')
                            ->afterStateHydrated(fn (Get $get, Set $set) => self::updateRemaining($get, $set)),
                    ]),
            ]);
    }

    /**
     * Keeps the read-only remaining amount in sync with the contract and received amounts.
     */
    private static function updateRemaining(Get $get, Set $set): void
    {
        $remaining = (float) $get('contract_value') - (float) $get('amount_received');

        $set('amount_remaining', number_format($remaining, 2, '.', ''));
    }
}

<?php

namespace App\Support;

use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;

/**
 * Editing or deleting money records (expenses, income) requires re-entering the login password.
 *
 * Confirming the password grants a one-time pass to open that record's edit page,
 * so opening the edit URL directly (or reusing it later) asks for the password again.
 */
class PasswordGate
{
    private const SESSION_KEY = 'record_edit_grants';

    private const GRANT_TTL_SECONDS = 120;

    public static function passwordField(): TextInput
    {
        return TextInput::make('password')
            ->label('كلمة المرور')
            ->password()
            ->revealable()
            ->required()
            ->currentPassword()
            ->autocomplete('current-password');
    }

    public static function grantEditAccess(Model $record): void
    {
        session()->put(self::sessionKey($record), now()->addSeconds(self::GRANT_TTL_SECONDS)->getTimestamp());
    }

    /**
     * Use up the pass for this record; true only if a fresh one existed.
     */
    public static function consumeEditAccess(Model $record): bool
    {
        $expiresAt = session()->pull(self::sessionKey($record));

        return $expiresAt !== null && $expiresAt >= now()->getTimestamp();
    }

    /**
     * Grants are keyed by table too, so an expense pass never opens an income with the same id.
     */
    private static function sessionKey(Model $record): string
    {
        return self::SESSION_KEY.'.'.$record->getTable().'.'.$record->getKey();
    }
}

<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two-factor secrets were stored as plain text; they are encrypted from here
 * on, like the mailbox credentials.
 *
 * Bills with an end date kept rolling past it. The ones already paid to the
 * end are retired, as paying the last cycle now does.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Encrypted values are several times longer than the secret.
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->change();
        });

        $this->eachSecret(fn (string $value) => $this->decrypted($value) === null ? Crypt::encryptString($value) : $value);

        DB::table('bills')
            ->whereNotNull('end_date')
            ->whereNotNull('last_paid_date')
            ->whereNull('remaining_balance')
            ->whereColumn('next_due_date', '>', 'end_date')
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        $this->eachSecret(fn (string $value) => $this->decrypted($value) ?? $value);
    }

    private function eachSecret(callable $convert): void
    {
        foreach (DB::table('users')->whereNotNull('two_factor_secret')->get(['id', 'two_factor_secret']) as $user) {
            DB::table('users')->where('id', $user->id)->update(['two_factor_secret' => $convert($user->two_factor_secret)]);
        }
    }

    /** The plain secret, or null when the value is not encrypted yet. */
    private function decrypted(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
};

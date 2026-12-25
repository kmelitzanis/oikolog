<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Bill;
use Illuminate\Support\Collection;

/**
 * What a payment starts on: the accounts to choose from and the one picked
 * for you. Read once per request, since every row of a bills list asks.
 */
class PayDefaults
{
    /** @return Collection<int, Account> */
    public static function accounts(): Collection
    {
        $request = request();
        if (! $request->attributes->has('pay_accounts')) {
            $user = $request->user();
            $request->attributes->set('pay_accounts', $user
                ? Account::forUser($user)->active()->orderBy('name')->get()
                : collect());
        }

        return $request->attributes->get('pay_accounts');
    }

    /** The user's chosen default, and only then whichever sorts first. */
    public static function fallback(): ?Account
    {
        $accounts = self::accounts();

        return $accounts->firstWhere('id', request()->user()?->default_account_id) ?? $accounts->first();
    }

    public static function accountFor(Bill $bill): ?Account
    {
        return self::accounts()->firstWhere('id', $bill->default_account_id) ?? self::fallback();
    }

    /**
     * Whether one tap is enough. A bill that varies has to be asked how much
     * it was this time, unless that was already written down.
     */
    public static function oneTap(Bill $bill): bool
    {
        return ! $bill->amountIsUnknown();
    }
}

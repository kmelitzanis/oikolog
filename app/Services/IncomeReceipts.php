<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Income;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Recording that an income has arrived.
 *
 * Shared by the web page and the API, for the reason BillPayments is: the API
 * copy only moved the date on. It credited no account and accepted the same
 * salary twice, skipping a month.
 */
class IncomeReceipts
{
    public function __construct(private Ledger $ledger) {}

    /**
     * Advance the schedule by one cycle and, when there is an account to
     * credit, deposit the money there.
     */
    public function receive(Income $income, User $user, ?Account $account, ?float $amount = null, ?Carbon $receivedAt = null): void
    {
        $receivedAt ??= now();

        DB::transaction(function () use ($income, $user, $account, $amount, $receivedAt) {
            // Re-read under a lock so two taps (or two people) cannot both
            // pass the check below against the same, not yet advanced, date.
            $income = Income::whereKey($income->getKey())->lockForUpdate()->firstOrFail();

            // One receipt per cycle: until the expected date is close (or past),
            // there is nothing to receive, and a second tap would deposit the
            // same money twice and skip a month.
            abort_unless($income->canReceiveNow(), 422, __('messages.income_not_due_yet'));

            $nextDate = $income->calculateNextDate();
            $income->update([
                'last_received_date' => $receivedAt->toDateString(),
                // The date this receipt settles: how late or early it came is
                // measured against it.
                'last_expected_date' => $income->next_date?->toDateString(),
                'next_date' => $nextDate ? $nextDate->toDateString() : $income->next_date,
            ]);

            if ($account) {
                $this->ledger->deposit($account, $amount ?? (float) $income->amount, $receivedAt, $user->id, $income->name, $income);
            }
        });
    }
}

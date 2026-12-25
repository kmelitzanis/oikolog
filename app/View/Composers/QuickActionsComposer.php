<?php

namespace App\View\Composers;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\Income;
use App\Models\ShoppingList;
use App\Models\Vehicle;
use App\Support\PayDefaults;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * What the menu, the bell and the "+" sheet show on every page: the bills that
 * want paying now, the income that is due to come in, the vehicles a fill-up
 * can be recorded against, the shopping list last used, and where purchases
 * are usually made.
 *
 * Kept short: these are shortcuts, the full lists are a tab away.
 */
class QuickActionsComposer
{
    private const LIMIT = 6;

    public function compose(View $view): void
    {
        $user = Auth::user();
        $empty = [
            'bills' => collect(), 'incomes' => collect(), 'vehicles' => collect(), 'reminders' => 0,
            'list' => null, 'shops' => [], 'accounts' => collect(), 'account' => null, 'purchases' => 0.0,
        ];

        if (! $user) {
            $view->with('quickActions', $empty);

            return;
        }

        // The home page shows some of this too: asked for once per request.
        if ($ready = request()->attributes->get('quick_actions')) {
            $view->with('quickActions', $ready);

            return;
        }

        try {
            $quick = [
                'bills' => Bill::forUser($user)->active()
                    ->whereNotNull('next_due_date')
                    ->where('next_due_date', '<=', now()->addDays(7)->toDateString())
                    ->orderBy('next_due_date')
                    ->get()
                    ->filter(fn (Bill $bill) => $bill->needsAttention())
                    ->take(self::LIMIT)
                    ->values(),

                'incomes' => Income::forUser($user)->active()->whereNotNull('next_date')->orderBy('next_date')->get()
                    ->filter(fn (Income $income) => $income->canReceiveNow() && ! $income->isReceivedThisCycle())
                    ->take(self::LIMIT)
                    ->values(),

                'vehicles' => $vehicles = Vehicle::forUser($user)->active()->orderBy('name')
                    ->get(['id', 'name', 'type', 'odometer_km', 'created_by']),
                'reminders' => $vehicles->filter(fn (Vehicle $vehicle) => $vehicle->needsAttention())->count(),

                'list'      => $this->list($user),
                'shops'     => $this->shops($user),
                'accounts'  => PayDefaults::accounts(),
                'account'   => PayDefaults::fallback()?->id,
                'purchases' => (float) Expense::forUser($user)->inMonth(now())->sum('amount'),
            ];
        } catch (\Throwable $e) {
            // The layout also renders before migrations have run.
            $quick = $empty;
        }

        request()->attributes->set('quick_actions', $quick);
        $view->with('quickActions', $quick);
    }

    /** The list opened last on this device, or else the one touched last. */
    private function list($user): ?ShoppingList
    {
        $lists = ShoppingList::visibleTo($user)
            ->withCount(['items as pending_items_count' => fn ($q) => $q->where('checked', false)])
            ->orderByDesc('updated_at')
            ->get();

        return $lists->firstWhere('id', session('last_list')) ?? $lists->first();
    }

    /**
     * The names used most for purchases lately, each with the category and
     * account it usually goes with, so a repeat is an amount and one tap.
     */
    private function shops($user): array
    {
        return Expense::forUser($user)->where('created_by', $user->id)
            ->latest('spent_at')->limit(120)->get(['name', 'category', 'account_id'])
            ->groupBy(fn (Expense $e) => mb_strtolower(trim($e->name)))
            ->filter(fn ($group) => $group->count() > 1)
            ->sortByDesc(fn ($group) => $group->count())
            ->take(5)
            ->map(fn ($group) => [
                'name' => $group->first()->name,
                'category' => $group->first()->category,
                'account' => $group->first()->account_id,
            ])
            ->values()->all();
    }
}

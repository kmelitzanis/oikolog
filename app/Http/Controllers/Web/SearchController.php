<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The search in the top bar: names, across everything the user can open. */
class SearchController extends Controller
{
    private const EACH = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']]);
        $user = $request->user();
        $like = '%' . addcslashes($data['q'], '%_\\') . '%';
        $find = fn ($query) => $query->where('name', 'like', $like)->limit(self::EACH)->get();
        $row = fn (string $icon, string $name, string $info, string $url) => compact('icon', 'name', 'info', 'url');

        return response()->json([
            ...$find(Bill::forUser($user)->orderByDesc('is_active')->orderBy('next_due_date'))
                ->map(fn ($b) => $row('receipt_long', $b->name, __('messages.reports_bill') . ' · ' . money($b->amount, $b->currency_code), route('bills.show', $b))),
            ...$find(Expense::forUser($user)->latest('spent_at'))
                ->map(fn ($e) => $row($e->icon(), $e->name, money($e->amount, $e->currency_code) . ' · ' . $e->spent_at->translatedFormat('j M Y'), route('expenses.edit', $e))),
            ...$find(Income::forUser($user))
                ->map(fn ($i) => $row('savings', $i->name, __('messages.income_singular') . ' · ' . money($i->amount, $i->currency_code), route('income.show', $i))),
            ...$find(Account::forUser($user))
                ->map(fn ($a) => $row('account_balance_wallet', $a->name, __('messages.account'), route('accounts.show', $a))),
            ...$find(ShoppingList::visibleTo($user))
                ->map(fn ($l) => $row('shopping_cart', $l->name, __('messages.shopping_list'), route('shopping-list.show', $l))),
            ...$find(Recipe::where('user_id', $user->id))
                ->map(fn ($r) => $row('restaurant_menu', $r->name, __('messages.recipe'), route('recipes.show', $r))),
            ...$find(Vehicle::forUser($user))
                ->map(fn ($v) => $row($v->icon(), $v->name, __('messages.vehicle'), route('vehicles.show', $v))),
        ]);
    }
}

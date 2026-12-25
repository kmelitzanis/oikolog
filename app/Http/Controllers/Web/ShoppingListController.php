<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BarcodeSkip;
use App\Models\ShoppingList;
use App\Models\User;
use App\Services\ShoppingMemory;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ShoppingListController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        return view('shopping-list.index');
    }

    public function show(Request $request, ShoppingList $list, ShoppingMemory $memory)
    {
        $this->authorize('view', $list);

        // The tab bar opens the list used last.
        session(['last_list' => $list->id]);

        $list->load('items.product');

        // The mockup puts a list picker beside the open list, so `show` needs
        // every list the user can see, with enough counts to render each row's
        // "n of m" summary.
        $lists = $this->visibleListsFor($request->user());

        $items = $list->items->map->present()->values();
        $memory = $memory->for($request->user());

        $me = $request->user();
        // Everyone whose name may appear on a line.
        $people = User::whereIn('id', [...$me->householdIds(), $list->user_id])->pluck('name', 'id');

        $barcodeSkips = BarcodeSkip::keysFor($me);

        return view('shopping-list.show', compact('barcodeSkips', 'me', 'people', 'list', 'lists', 'items', 'memory'));
    }

    /**
     * Lists the given user can see, with item counts for the picker.
     */
    private function visibleListsFor($user)
    {
        return ShoppingList::visibleTo($user)
            ->withCount([
                'items',
                'items as checked_items_count' => fn($q) => $q->where('checked', true),
                // What is still to buy is the number worth showing: these lists
                // stay permanently stocked and mostly ticked.
                'items as pending_items_count' => fn($q) => $q->where('checked', false),
            ])
            ->orderByDesc('updated_at')
            ->get();
    }
}

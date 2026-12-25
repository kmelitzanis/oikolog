<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Family;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\ShoppingList;
use App\Models\User;
use App\Services\SafeUrlFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PrivacyBoundariesTest extends TestCase
{
    use RefreshDatabase;

    private function family(): array
    {
        $payer = User::factory()->create(['currency_code' => 'EUR']);
        $family = Family::create(['name' => 'Home', 'owner_id' => $payer->id]);
        $payer->update(['family_id' => $family->id, 'family_role' => 'owner']);
        $partner = User::factory()->create(['family_id' => $family->id, 'family_role' => 'member']);

        return [$payer->refresh(), $partner];
    }

    public function test_a_product_page_shows_only_this_households_shopping(): void
    {
        [$me] = $this->family();
        $neighbour = User::factory()->create(['name' => 'Neighbour Name']);
        $product = Product::create(['name' => 'Milk', 'unit' => 'piece', 'default_quantity' => 1]);
        $theirList = ShoppingList::create(['name' => 'Secret party list', 'user_id' => $neighbour->id]);
        $theirList->items()->create(['name' => 'Milk', 'product_id' => $product->id, 'quantity' => 1, 'unit' => 'piece']);
        ProductPurchase::create([
            'product_id' => $product->id, 'shopping_list_id' => $theirList->id,
            'quantity' => 1, 'unit' => 'piece', 'purchased_at' => now(), 'purchased_by' => $neighbour->id,
        ]);

        $this->actingAs($me)->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Neighbour Name')
            ->assertDontSee('Secret party list');
    }

    public function test_a_barcode_that_is_not_digits_never_reaches_the_api(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/shopping-lists/lookup-barcode', ['barcode' => '../../cgi/search.pl?x=1'])
            ->assertNotFound();

        Http::assertNothingSent();
    }
}

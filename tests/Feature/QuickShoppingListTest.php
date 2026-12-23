<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Product;
use App\Models\ProductName;
use App\Models\ProductPurchase;
use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\User;
use App\Support\Aisles;
use App\Support\QuickEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Filling a list quickly, and remembering what a scan later adds to it. */
class QuickShoppingListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private ShoppingList $list;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->list = ShoppingList::create(['user_id' => $this->user->id, 'name' => 'Super']);
        $this->actingAs($this->user);
    }

    private function url(string $path = ''): string
    {
        return "/api/shopping-lists/{$this->list->id}{$path}";
    }

    private function quick(array $payload)
    {
        return $this->postJson($this->url('/quick'), $payload);
    }

    private function item(string $text): ShoppingListItem
    {
        return ShoppingListItem::find($this->quick(['text' => $text])->assertOk()->json('items.0.item.id'));
    }

    private function fakeBarcode(?array $product): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::response($product ? ['product' => $product] : ['status' => 0])]);
    }

    #[DataProvider('entries')]
    public function test_a_typed_entry_is_read(string $text, string $name, ?float $quantity, ?string $unit): void
    {
        $this->assertSame(compact('name', 'quantity', 'unit'), QuickEntry::parse($text));
    }

    public static function entries(): array
    {
        return [
            ['γάλα', 'γάλα', null, null],
            ['2 γάλα', 'γάλα', 2.0, null],
            ['1,5 κιλό πατάτες', 'πατάτες', 1.5, 'kg'],
            ['500γρ κιμά', 'κιμά', 500.0, 'g'],
            ['ντομάτες 2 κιλά', 'ντομάτες', 2.0, 'kg'],
            ['eggs x6', 'eggs', 6.0, null],
            ['3x yogurt', 'yogurt', 3.0, null],
            ['2 χυμός', 'χυμός', 2.0, null],
            ['1 φέτα', 'φέτα', 1.0, null],
            ['7up', '7up', null, null],
            ['γάλα 2%', 'γάλα 2%', null, null],
        ];
    }

    #[DataProvider('names')]
    public function test_a_name_finds_its_aisle(string $name, string $aisle): void
    {
        $this->assertSame($aisle, Aisles::describe($name)['aisle']);
    }

    public static function names(): array
    {
        return [
            ['ΠΑΤΆΤΕΣ', 'produce'], ['πατατάκια', 'snacks'], ['πιπεριές', 'produce'], ['πιπέρι', 'spices'],
            ['χυμός πορτοκάλι', 'drinks'], ['orange juice', 'drinks'], ['ice cream', 'frozen'], ['toothpaste', 'care'],
            ['χαρτί υγείας', 'cleaning'], ['κρέμα σώματος', 'care'], ['τσιπούρα', 'fish'], ['τσίπουρο', 'alcohol'],
            ['κάτι άσχετο', 'other'],
        ];
    }

    public function test_every_aisle_and_starter_is_translated(): void
    {
        foreach (['el', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach (Aisles::options() as $aisle) {
                $this->assertStringNotContainsString('messages.', $aisle['label']);
            }
        }
        $memory = $this->getJson('/api/shopping-lists/memory')->assertOk()->json('popular');
        $this->assertCount(20, $memory);
        $this->assertStringNotContainsString('messages.', implode(array_column($memory, 'name')));
    }

    public function test_one_line_adds_several_things(): void
    {
        $this->quick(['text' => '2 γάλα, 1,5 κιλό πατάτες, ψωμί'])->assertOk()->assertJsonCount(3, 'items');

        $this->assertSame(
            [['Γάλα', '2.00', 'piece'], ['Πατάτες', '1.50', 'kg'], ['Ψωμί', '1.00', 'piece']],
            $this->list->items()->orderBy('id')->get()->map(fn ($i) => [$i->name, $i->quantity, $i->unit])->sortBy(0)->values()->all(),
        );
    }

    public function test_the_same_thing_is_not_written_twice_and_a_ticked_one_comes_back(): void
    {
        $item = $this->item('Γάλα');

        $this->assertSame('there', $this->quick(['text' => 'γαλα'])->json('items.0.status'));
        $this->patchJson($this->url("/items/{$item->id}/toggle"));
        $this->assertSame('back', $this->quick(['text' => '3 γάλα'])->json('items.0.status'));

        $this->assertSame(1, $this->list->items()->count());
        $this->assertFalse($item->fresh()->checked);
        $this->assertSame('3.00', $item->fresh()->quantity);
    }

    public function test_needing_something_again_keeps_the_purchase_of_last_time(): void
    {
        $item = $this->item('Bread');
        $this->patchJson($this->url("/items/{$item->id}/toggle"));

        $this->travel(7)->days();
        $this->patchJson($this->url("/items/{$item->id}/toggle"));
        $this->assertSame(1, ProductPurchase::count());

        $this->patchJson($this->url("/items/{$item->id}/toggle"));
        $this->assertSame(2, ProductPurchase::count());

        // A slip of the thumb is still taken back.
        $this->patchJson($this->url("/items/{$item->id}/toggle"));
        $this->assertSame(1, ProductPurchase::count());
    }

    public function test_a_scanned_barcode_is_remembered_for_the_word(): void
    {
        $this->fakeBarcode(['code' => '5201234567890', 'product_name' => 'Δέλτα Πλήρες 1L', 'brands' => 'Δέλτα', 'nutriscore_grade' => 'b']);
        $item = $this->item('γάλα');
        $this->patchJson($this->url("/items/{$item->id}/toggle")); // bought first, scanned at home

        $this->putJson($this->url("/items/{$item->id}/barcode"), ['barcode' => '5201234567890'])
            ->assertOk()->assertJson(['known' => true, 'item' => ['name' => 'Γάλα', 'has_barcode' => true]]);

        $product = Product::where('barcode', '5201234567890')->first();
        $this->assertSame($product->id, ProductPurchase::first()->product_id);

        // Written again on another list, the word means that product.
        $other = ShoppingList::create(['user_id' => $this->user->id, 'name' => 'Other']);
        $this->postJson("/api/shopping-lists/{$other->id}/quick", ['text' => 'ΓΑΛΑ'])
            ->assertJsonPath('items.0.item.product_id', $product->id);

        // It is offered once, under the user's own word.
        $names = array_column($this->getJson('/api/products/suggest?q=γαλ')->json(), 'name');
        $this->assertSame(['Γάλα'], $names);
        $memory = collect($this->getJson('/api/shopping-lists/memory')->json('recent'));
        $this->assertSame([$product->id], $memory->pluck('product_id')->all());
    }

    public function test_what_a_word_means_is_personal(): void
    {
        $this->fakeBarcode(['code' => '5201234567890', 'product_name' => 'Δέλτα']);
        $item = $this->item('γάλα');
        $this->putJson($this->url("/items/{$item->id}/barcode"), ['barcode' => '5201234567890']);

        $stranger = User::factory()->create();
        $theirs = ShoppingList::create(['user_id' => $stranger->id, 'name' => 'Theirs']);

        $this->actingAs($stranger)->postJson("/api/shopping-lists/{$theirs->id}/quick", ['text' => 'γάλα'])
            ->assertJsonPath('items.0.item.has_barcode', false);
    }

    public function test_a_barcode_nobody_knows_is_kept_and_a_wrong_one_forgotten(): void
    {
        $this->fakeBarcode(null);
        $item = $this->item('Χωριάτικο ψωμί');
        $url = $this->url("/items/{$item->id}/barcode");

        $this->putJson($url, ['barcode' => '11112222'])->assertOk()->assertJson(['known' => false, 'item' => ['has_barcode' => true]]);
        $this->assertSame('Χωριάτικο ψωμί', Product::where('barcode', '11112222')->value('name'));

        $this->deleteJson($url)->assertOk()->assertJsonPath('item.has_barcode', false);
        $this->assertSame(0, ProductName::count());
        $this->putJson($url, ['barcode' => '../etc'])->assertUnprocessable();
    }

    public function test_scanning_straight_onto_the_list_asks_for_a_name_only_when_unknown(): void
    {
        $this->fakeBarcode(null);
        $this->quick(['barcode' => '11112222'])->assertNotFound();

        $this->quick(['barcode' => '11112222', 'text' => 'Σάλτσα, της γιαγιάς'])->assertOk()->assertJsonCount(1, 'items');
        $this->assertSame('there', $this->quick(['barcode' => '11112222'])->assertOk()->json('items.0.status'));
        $this->assertSame(1, $this->list->items()->count());
    }

    public function test_price_note_and_aisle_are_saved_and_come_back(): void
    {
        $item = $this->item('Μυστήριο');
        $this->patchJson($this->url("/items/{$item->id}/toggle"));

        $this->putJson($this->url("/items/{$item->id}"), ['price' => 2.5, 'note' => 'το μπλε', 'aisle' => 'baby'])
            ->assertOk()->assertJson(['note' => 'το μπλε', 'aisle' => 'baby']);
        $this->assertSame('2.50', ProductPurchase::first()->price);

        $this->deleteJson($this->url('/checked'))->assertJson(['removed' => 1]);
        $this->assertSame(1, ProductPurchase::count());

        $again = $this->quick(['text' => 'μυστηριο']);
        $again->assertJsonPath('items.0.item.aisle', 'baby')->assertJsonPath('items.0.item.price', '2.50');
        $this->putJson($this->url('/items/' . $again->json('items.0.item.id')), ['aisle' => 'moon'])->assertUnprocessable();
    }

    public function test_what_usually_runs_out_by_now_is_suggested(): void
    {
        $milk = Product::create(['name' => 'Milk']);
        foreach ([21, 14, 7] as $days) {
            ProductPurchase::create(['product_id' => $milk->id, 'quantity' => 1, 'unit' => 'piece', 'purchased_at' => now()->subDays($days), 'purchased_by' => $this->user->id]);
        }

        $this->assertSame(['Milk'], array_column($this->getJson('/api/shopping-lists/memory')->json('due'), 'name'));
        // Another household's shopping is not ours to see.
        $this->actingAs(User::factory()->create());
        $this->assertSame([], $this->getJson('/api/shopping-lists/memory')->json('recent'));
    }

    public function test_another_users_list_is_closed_to_all_of_it(): void
    {
        $item = $this->item('Milk');
        $this->actingAs(User::factory()->create());

        $this->quick(['text' => 'x'])->assertForbidden();
        $this->deleteJson($this->url('/checked'))->assertForbidden();
        $this->putJson($this->url("/items/{$item->id}/barcode"), ['barcode' => '11112222'])->assertForbidden();
        $this->deleteJson($this->url("/items/{$item->id}/barcode"))->assertForbidden();
    }

    public function test_the_pages_render(): void
    {
        $this->item('Milk');

        // The API call left Sanctum as the default guard; a browser uses `web`.
        $this->actingAs($this->user, 'web');
        $this->get(route('shopping-list.show', $this->list))->assertOk()->assertSee('shoppingListApp', false);
        $this->get(route('shopping-list.index'))->assertOk();
        $this->assertSame(['Milk'], $this->getJson('/api/shopping-lists')->json('data.0.preview'));
    }

    // ── Sharing with the family ──────────────────────────────────────────

    private function relative(): User
    {
        $family = Family::create(['name' => 'Home', 'owner_id' => $this->user->id]);
        $this->user->update(['family_id' => $family->id]);

        return User::factory()->create(['family_id' => $family->id]);
    }

    public function test_the_family_fills_and_ticks_a_shared_list_together(): void
    {
        $relative = $this->relative();
        $this->list->update(['is_shared' => true]);
        $item = $this->item('Milk');

        $this->actingAs($relative);
        $this->assertSame([$this->list->id], array_column($this->getJson('/api/shopping-lists')->json('data'), 'id'));
        $this->getJson($this->url())->assertOk()->assertJsonPath('items.0.added_by', $this->user->id);
        $this->quick(['text' => 'Bread'])->assertOk()->assertJsonPath('items.0.item.added_by', $relative->id);
        $this->patchJson($this->url("/items/{$item->id}/toggle"), ['checked' => true])->assertJsonPath('checked_by', $relative->id);
        $this->actingAs($relative, 'web')->get(route('shopping-list.show', $this->list))->assertOk()->assertSee($this->user->name);
    }

    public function test_only_the_owner_deletes_a_list_or_decides_who_sees_it(): void
    {
        $relative = $this->relative();
        $this->list->update(['is_shared' => true]);

        $this->actingAs($relative);
        $this->deleteJson($this->url())->assertForbidden();
        $this->putJson($this->url(), ['is_shared' => false])->assertForbidden();
        $this->putJson($this->url(), ['name' => 'Renamed'])->assertOk();

        $this->actingAs($this->user)->putJson($this->url(), ['is_shared' => false])->assertOk();
        $this->actingAs($relative)->getJson($this->url())->assertForbidden();
        $this->assertSame([], $this->getJson('/api/shopping-lists')->json('data'));
    }

    public function test_a_shared_list_stops_being_seen_when_its_owner_leaves(): void
    {
        $relative = $this->relative();
        $this->list->update(['is_shared' => true]);
        $this->user->update(['family_id' => null]);

        $this->actingAs($relative)->getJson($this->url())->assertForbidden();
        // Two people without a family are not a family.
        $relative->update(['family_id' => null]);
        $this->actingAs($relative)->getJson($this->url())->assertForbidden();
        $this->assertSame([], $this->getJson('/api/shopping-lists')->json('data'));
    }

    public function test_new_lists_are_shared_in_a_family_and_private_without_one(): void
    {
        $this->assertFalse($this->postJson('/api/shopping-lists', ['name' => 'Alone'])->json('is_shared'));
        $this->relative();
        $this->actingAs($this->user->fresh());
        $this->assertTrue($this->postJson('/api/shopping-lists', ['name' => 'Home'])->json('is_shared'));
        $this->assertFalse($this->postJson('/api/shopping-lists', ['name' => 'Gifts', 'is_shared' => false])->json('is_shared'));
    }

    public function test_two_people_ticking_the_same_thing_do_not_cancel_out(): void
    {
        $item = $this->item('Milk');

        $this->patchJson($this->url("/items/{$item->id}/toggle"), ['checked' => true]);
        $this->patchJson($this->url("/items/{$item->id}/toggle"), ['checked' => true])->assertJsonPath('checked', true);

        $this->assertSame(1, ProductPurchase::count());
    }

    public function test_a_barcode_one_scans_is_known_to_the_family(): void
    {
        $this->fakeBarcode(['code' => '5201234567890', 'product_name' => 'Delta']);
        $relative = $this->relative();
        $this->list->update(['is_shared' => true]);
        $item = $this->item('milk');
        $this->putJson($this->url("/items/{$item->id}/barcode"), ['barcode' => '5201234567890'])->assertOk();

        $theirs = ShoppingList::create(['user_id' => $relative->id, 'name' => 'Theirs']);
        $this->actingAs($relative)->postJson("/api/shopping-lists/{$theirs->id}/quick", ['text' => 'Milk'])
            ->assertJsonPath('items.0.item.has_barcode', true);
    }

    public function test_names_start_with_a_capital_even_when_stored_before(): void
    {
        $item = $this->item('άνηθος');
        $this->assertSame('Άνηθος', $item->getRawOriginal('name'));
        $this->assertSame('Άνηθος', $item->product->getRawOriginal('name'));
        $this->assertSame('Coca Cola', $this->item('coca Cola')->name);
        $this->assertSame('7up', $this->item('7up')->name);

        ShoppingListItem::whereKey($item->id)->toBase()->update(['name' => 'άνηθος']);
        $this->getJson($this->url())->assertOk()->assertJsonFragment(['name' => 'Άνηθος']);
        // Still the same thing, however it is typed next time.
        $this->quick(['text' => 'ανηθοσ, ΆΝΗΘΟΣ'])->assertOk();
        $this->assertSame(1, $this->list->items()->where('product_id', $item->product_id)->count());
    }

    public function test_a_barcode_can_be_declined_for_good_by_the_family(): void
    {
        $family = Family::create(['name' => 'Home', 'owner_id' => $this->user->id]);
        $this->user->update(['family_id' => $family->id]);
        $this->list->update(['is_shared' => true]);
        $partner = User::factory()->create(['family_id' => $family->id]);
        $stranger = User::factory()->create();

        $item = $this->item('αυγά');
        $skip = function (bool $skip) use (&$item) {
            return $this->putJson($this->url('/barcode-skips'), ['items' => [$item->id], 'skip' => $skip]);
        };
        $skip(true)->assertOk()->assertJson(['barcode_skips' => ['αυγα']]);
        $skip(true)->assertOk()->assertJsonCount(1, 'barcode_skips');

        // It outlives the line, and holds for whoever shops next.
        $item->delete();
        $this->actingAs($partner)->getJson($this->url())->assertOk()->assertJson(['barcode_skips' => ['αυγα']]);

        $item = $this->item('Αυγά');
        $skip(false)->assertOk()->assertJsonCount(0, 'barcode_skips');

        $this->actingAs($stranger);
        $skip(true)->assertForbidden();
    }
}

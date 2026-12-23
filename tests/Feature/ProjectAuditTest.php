<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\MealieRecipeController;
use App\Models\Account;
use App\Models\Bill;
use App\Models\Category;
use App\Models\Family;
use App\Models\Income;
use App\Models\Mailbox;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Provider;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Services\BillPayments;
use App\Services\InvoiceMailScanner;
use App\Services\SafeUrlFetcher;
use App\Support\SizeCapFilter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

/** The holes and wrong figures found by the December 2026 audit. */
class ProjectAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['currency_code' => 'EUR']);
    }

    private function bill(array $attributes = []): Bill
    {
        return Bill::create([
            'name' => 'Rent', 'amount' => 100, 'currency_code' => 'EUR', 'frequency' => 'monthly',
            'category_id' => Category::firstOrCreate(['name' => 'Home'], ['is_system' => true])->id,
            'start_date' => '2026-01-05', 'next_due_date' => '2026-01-05',
            'created_by' => $this->user->id, 'is_active' => true, ...$attributes,
        ]);
    }

    private function account(array $attributes = []): Account
    {
        return Account::create([
            'name' => 'Bank', 'currency_code' => 'EUR', 'opening_balance' => 0,
            'created_by' => $this->user->id, 'is_active' => true, ...$attributes,
        ]);
    }

    // ── Access ───────────────────────────────────────────────────────────

    public function test_a_recipes_key_cannot_reach_the_rest_of_the_api(): void
    {
        $limited = ['Authorization' => 'Bearer ' . $this->user->createToken('SparkyFitness', [MealieRecipeController::ABILITY])->plainTextToken];

        $this->getJson('/api/recipes', $limited)->assertOk();
        foreach (['/api/bills', '/api/auth/me', '/api/income', '/api/family'] as $url) {
            $this->getJson($url, $limited)->assertForbidden();
        }
        $this->deleteJson('/api/family/leave', [], $limited)->assertForbidden();
    }

    public function test_a_full_token_still_reaches_the_api(): void
    {
        $full = ['Authorization' => 'Bearer ' . $this->user->createToken('phone')->plainTextToken];

        $this->getJson('/api/bills', $full)->assertOk();
    }

    public function test_a_new_password_ends_api_sign_ins_but_keeps_the_recipes_key(): void
    {
        $this->user->update(['password' => 'old-password']);
        $this->user->createToken('phone');
        $this->user->createToken('SparkyFitness', [MealieRecipeController::ABILITY]);

        $this->actingAs($this->user)->post(route('settings.update'), [
            'name' => $this->user->name, 'email' => $this->user->email,
            'current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['SparkyFitness'], $this->user->tokens()->pluck('name')->all());
    }

    public function test_a_session_from_before_a_password_change_is_signed_out(): void
    {
        $this->user->update(['password' => 'old-password']);
        $this->post('/login', ['email' => $this->user->email, 'password' => 'old-password'])->assertRedirect('/');
        $this->get(route('expenses.index'))->assertOk();

        // Changed from another device.
        User::find($this->user->id)->update(['password' => 'new-password']);
        $this->app['auth']->forgetGuards();

        $this->get(route('expenses.index'))->assertRedirect(route('login'));
    }

    public function test_someone_without_a_family_cannot_delete_a_category_that_has_none(): void
    {
        $category = Category::create(['name' => 'Loose', 'is_system' => false]);

        $this->actingAs($this->user)->deleteJson("/api/categories/{$category->id}")->assertForbidden();
        $this->assertModelExists($category);
    }

    public function test_another_familys_categories_are_neither_listed_nor_accepted(): void
    {
        $owner = User::factory()->create();
        $family = Family::create(['name' => 'Others', 'owner_id' => $owner->id]);
        $theirs = Category::create(['name' => 'Their secret plans', 'is_system' => false, 'family_id' => $family->id]);

        $this->actingAs($this->user);
        $this->get(route('bills.create'))->assertOk()->assertDontSee('Their secret plans');
        $this->get(route('bills.index'))->assertOk()->assertDontSee('Their secret plans');
        $this->post(route('bills.store'), [
            'name' => 'X', 'category_id' => $theirs->id, 'amount' => 5, 'frequency' => 'monthly', 'start_date' => '2026-01-01',
        ])->assertSessionHasErrors('category_id');
    }

    public function test_a_category_in_use_is_kept_with_a_message(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->bill()->category;

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertModelExists($category);
    }

    public function test_the_admin_box_on_the_user_form_is_saved_but_not_for_oneself(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $form = fn (User $u, array $extra = []) => ['name' => $u->name, 'email' => $u->email, ...$extra];
        $this->actingAs($admin);

        $this->put(route('admin.users.update', $this->user), $form($this->user, ['is_admin' => '1']));
        $this->assertTrue($this->user->fresh()->isAdmin());
        $this->put(route('admin.users.update', $this->user), $form($this->user));
        $this->assertFalse($this->user->fresh()->isAdmin());
        $this->put(route('admin.users.update', $admin), $form($admin));
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_two_factor_secrets_are_encrypted_in_the_database(): void
    {
        $this->user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', DB::table('users')->where('id', $this->user->id)->value('two_factor_secret'));
        $this->assertSame('JBSWY3DPEHPK3PXP', $this->user->fresh()->two_factor_secret);
    }

    public function test_the_migration_encrypts_existing_secrets_once(): void
    {
        DB::table('users')->where('id', $this->user->id)->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);
        $migration = require database_path('migrations/2026_12_22_100000_encrypt_two_factor_secrets_and_retire_ended_bills.php');

        $migration->up();
        $migration->up();

        $this->assertSame('JBSWY3DPEHPK3PXP', $this->user->fresh()->two_factor_secret);
    }

    public function test_carrier_nat_multicast_and_nat64_addresses_are_blocked(): void
    {
        foreach (['http://100.100.1.1/', 'http://224.0.0.1/', 'http://198.18.0.1/'] as $url) {
            try {
                (new SafeUrlFetcher())->assertSafe($url);
                $this->fail("$url was allowed");
            } catch (RuntimeException $e) {
                $this->assertSame(__('messages.import_blocked_host'), $e->getMessage());
            }
        }

        $nat64 = new class extends SafeUrlFetcher {
            protected function resolve(string $host): array
            {
                return ['64:ff9b::7f00:1'];
            }
        };
        $this->expectException(RuntimeException::class);
        $nat64->assertSafe('http://rebind.example/');
    }

    public function test_a_download_buffer_stops_at_its_limit(): void
    {
        $limit = (object) ['max' => 10, 'exceeded' => false];
        $buffer = SizeCapFilter::buffer($limit);

        $this->assertSame(8, fwrite($buffer, '12345678'));
        @fwrite($buffer, '12345678');
        $this->assertTrue($limit->exceeded);
        rewind($buffer);
        $this->assertLessThanOrEqual(10, strlen(stream_get_contents($buffer)));
    }

    // ── Money ────────────────────────────────────────────────────────────

    public function test_a_paid_one_off_cannot_be_paid_again(): void
    {
        $account = $this->account();
        $bill = $this->bill(['frequency' => 'once']);
        $payments = app(BillPayments::class);
        $payments->pay($bill, $this->user, ['account_id' => $account->id]);

        try {
            $payments->pay($bill, $this->user, ['account_id' => $account->id]);
            $this->fail('The second payment was accepted.');
        } catch (ValidationException) {
        }

        $this->assertSame(1, $bill->payments()->count());
        $this->assertSame(-100.0, $account->balance());
    }

    public function test_a_bill_ends_with_its_last_cycle_and_undo_reopens_it(): void
    {
        $this->travelTo(Carbon::parse('2026-03-05 12:00'));
        $bill = $this->bill(['next_due_date' => '2026-03-05', 'end_date' => '2026-03-31']);
        $payments = app(BillPayments::class);

        [$payment] = $payments->pay($bill, $this->user, []);
        $this->assertSame('inactive', $bill->fresh()->status());

        $payments->remove($bill->fresh(), $payment);
        $this->assertTrue($bill->fresh()->is_active);
        $this->assertSame('2026-03-05', $bill->fresh()->next_due_date->toDateString());
    }

    public function test_moving_the_end_date_on_brings_an_ended_bill_back(): void
    {
        $bill = $this->bill([
            'next_due_date' => '2026-04-05', 'last_paid_date' => '2026-03-05', 'end_date' => '2026-03-31', 'is_active' => false,
        ]);

        $this->actingAs($this->user)->put(route('bills.update', $bill), [
            'name' => 'Rent', 'category_id' => $bill->category_id, 'amount' => 100, 'frequency' => 'monthly',
            'start_date' => '2026-01-05', 'end_date' => '2026-12-31',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($bill->fresh()->is_active);
    }

    public function test_receiving_an_income_through_the_api_deposits_it_once(): void
    {
        $account = $this->account();
        $income = Income::create([
            'name' => 'Salary', 'amount' => 900, 'currency_code' => 'EUR', 'frequency' => 'monthly',
            'start_date' => now()->toDateString(), 'next_date' => now()->toDateString(),
            'account_id' => $account->id, 'created_by' => $this->user->id, 'is_active' => true,
        ]);
        $this->actingAs($this->user);

        $this->postJson("/api/income/{$income->id}/receive")->assertOk();
        $this->postJson("/api/income/{$income->id}/receive")->assertStatus(422);

        $this->assertSame(900.0, $account->balance());
    }

    public function test_the_dashboard_chart_shows_real_months_even_on_the_31st(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00'));
        $account = $this->account();
        app(\App\Services\Ledger::class)->deposit($account, 500, Carbon::parse('2026-11-10'), $this->user->id, null, Income::create([
            'name' => 'Salary', 'amount' => 900, 'currency_code' => 'EUR', 'frequency' => 'monthly',
            'start_date' => '2026-11-10', 'next_date' => '2026-12-10', 'created_by' => $this->user->id, 'is_active' => true,
        ]));
        $vehicle = Vehicle::create(['name' => 'Car', 'type' => 'car', 'odometer_km' => 0, 'created_by' => $this->user->id, 'is_active' => true]);
        VehicleExpense::create(['vehicle_id' => $vehicle->id, 'category' => 'fuel', 'amount' => 40, 'spent_at' => '2026-12-02', 'created_by' => $this->user->id]);

        $response = $this->actingAs($this->user)->get('/')->assertOk();
        $chart = $response->viewData('chartData');

        $this->assertCount(12, $chart['months']);
        $this->assertSame([0.0, 500.0, 0.0], array_slice($chart['income'], -3));
        $this->assertSame(40.0, $chart['spending'][11]);
        $this->assertSame(40.0, $response->viewData('stats')['month_spent']);
    }

    // ── The rest ─────────────────────────────────────────────────────────

    public function test_a_failed_mailbox_scan_says_so(): void
    {
        $provider = Provider::create(['name' => 'Power Co', 'email_from_pattern' => 'power']);
        $this->bill(['cost_varies' => true, 'provider_id' => $provider->id]);
        $mailbox = Mailbox::create([
            'user_id' => $this->user->id, 'auth_type' => 'password', 'host' => '127.0.0.1', 'port' => 1,
            'encryption' => 'none', 'username' => 'a@example.com', 'password' => 'x', 'folder' => 'INBOX', 'is_active' => true,
        ]);

        $this->assertNotNull(app(InvoiceMailScanner::class)->scan($mailbox)['error']);
    }

    public function test_the_api_does_not_delete_a_product_with_purchases(): void
    {
        $product = Product::create(['name' => 'Milk', 'unit' => 'piece', 'default_quantity' => 1, 'user_id' => $this->user->id]);
        ProductPurchase::create(['product_id' => $product->id, 'quantity' => 1, 'unit' => 'piece', 'purchased_at' => now(), 'purchased_by' => $this->user->id]);

        $this->actingAs($this->user)->deleteJson("/api/products/{$product->id}")->assertStatus(409);
        $this->assertModelExists($product);
    }
}

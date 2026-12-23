<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Services\Ledger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function __construct(private Ledger $ledger) {}

    /**
     * Accounts live on the income page: in Greek "λογαριασμοί" means both a
     * bill and a bank account, and the two concepts belong together anyway.
     * This route stays only so existing links and bookmarks land somewhere.
     */
    public function index()
    {
        return redirect()->route('income.index');
    }

    public function create()
    {
        return view('accounts.form');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        Account::create([
            ...$data,
            'currency_code' => $request->user()->currency_code ?? 'EUR',
            'created_by' => $request->user()->id,
            'family_id' => $data['is_shared'] ? $request->user()->family_id : null,
        ]);

        return redirect()->route('income.index')->with('success', __('messages.account_created'));
    }

    public function show(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        $transactions = $account->transactions()
            ->with(['income:id,name', 'payment.bill:id,name', 'expense:id,name', 'creator:id,name'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->paginate(50);

        // Transfer targets: any other account the user can reach.
        $targets = Account::forUser($request->user())->active()
            ->where('id', '!=', $account->id)->orderBy('name')->get();

        $movements = $account->movementsBetween(now()->startOfMonth(), now()->endOfMonth());

        return view('accounts.show', [
            'account' => $account,
            'balance' => $account->balance(),
            'cycle' => $account->isBudget() ? $account->cycleSummary() : null,
            'leftover' => $account->pendingLeftover(),
            'transactions' => $transactions,
            'targets' => $targets,
            'movements' => $movements,
        ]);
    }

    public function edit(Account $account)
    {
        $this->authorizeAccess($account);

        return view('accounts.form', compact('account'));
    }

    public function update(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        $data = $this->validated($request);
        $data['is_active'] = (bool) $request->input('is_active', true);
        $data['family_id'] = $data['is_shared'] ? $request->user()->family_id : null;

        $account->update($data);

        return redirect()->route('accounts.show', $account)->with('success', __('messages.account_updated'));
    }

    public function destroy(Account $account)
    {
        $this->authorizeAccess($account);

        // Deleting would cascade the ledger away and silently rewrite history;
        // an account that has been used is deactivated instead.
        if ($account->transactions()->exists()) {
            $account->update(['is_active' => false]);

            return redirect()->route('income.index')->with('success', __('messages.account_archived'));
        }

        $account->delete();

        return redirect()->route('income.index')->with('success', __('messages.account_deleted'));
    }

    /** Move money to another account. */
    public function transfer(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        $data = $request->validate([
            'to_account_id' => ['required', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'occurred_at' => ['nullable', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:160'],
        ]);

        $target = Account::forUser($request->user())->findOrFail($data['to_account_id']);
        abort_if($target->id === $account->id, 422, 'Cannot transfer to the same account.');

        $this->ledger->transfer(
            $account,
            $target,
            (float) $data['amount'],
            $this->occurredAt($data['occurred_at'] ?? null),
            $request->user()->id,
            $data['description'] ?? null,
        );

        return back()->with('success', __('messages.transfer_recorded'));
    }

    /**
     * Deal with what the last cycle left over: move some or all of it to
     * another account, or leave it. Either way the question is not asked
     * again for that cycle.
     *
     * The transfer is dated on the old cycle's last second so it counts
     * against that cycle — it is its leftover — and leaves the new cycle's
     * allowance untouched.
     */
    public function settleCycle(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        if ($request->input('action') === 'keep') {
            $leftover = $account->pendingLeftover();
            abort_unless($leftover, 422, __('messages.no_leftover_to_settle'));
            $account->update(['cycle_settled_until' => $leftover['end']]);

            return back()->with('success', __('messages.leftover_left'));
        }

        $data = $request->validate([
            'to_account_id' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $target = Account::forUser($request->user())->findOrFail($data['to_account_id']);
        abort_if($target->id === $account->id, 422, 'Cannot transfer to the same account.');

        DB::transaction(function () use ($account, $target, $data, $request) {
            // Locked and re-checked, so a double submit settles the leftover
            // once instead of moving it twice.
            $account = Account::whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            $leftover = $account->pendingLeftover();
            abort_unless($leftover, 422, __('messages.no_leftover_to_settle'));

            if ((float) $data['amount'] > $leftover['left']) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.max.numeric', ['attribute' => 'amount', 'max' => $leftover['left']]),
                ]);
            }

            $this->ledger->transfer(
                $account,
                $target,
                (float) $data['amount'],
                $leftover['end'],
                $request->user()->id,
                __('messages.leftover_transfer_note', ['period' => $leftover['start']->translatedFormat('j M') . ' – ' . $leftover['end']->translatedFormat('j M')]),
            );
            $account->update(['cycle_settled_until' => $leftover['end']]);
        });

        return back()->with('success', __('messages.transfer_recorded'));
    }

    /** A manual movement — cash in hand, an interest credit, a correction. */
    public function storeTransaction(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        $data = $request->validate([
            'direction' => ['required', 'in:in,out'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'occurred_at' => ['nullable', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:160'],
        ]);

        $when = $this->occurredAt($data['occurred_at'] ?? null);
        $amount = (float) $data['amount'];

        $data['direction'] === 'in'
            ? $this->ledger->deposit($account, $amount, $when, $request->user()->id, $data['description'] ?? null)
            : $this->ledger->withdraw($account, $amount, $when, $request->user()->id, $data['description'] ?? null);

        return back()->with('success', __('messages.movement_recorded'));
    }

    public function destroyTransaction(Account $account, AccountTransaction $transaction)
    {
        $this->authorizeAccess($account);
        abort_unless($transaction->account_id === $account->id, 404);

        // A bill payment's or a purchase's movement belongs to it; deleting
        // it here would leave the two disagreeing. Change that instead.
        abort_if($transaction->payment_id !== null, 422, __('messages.movement_belongs_to_payment'));
        abort_if($transaction->expense_id !== null, 422, __('messages.movement_belongs_to_expense'));

        $transaction->transfer_group
            ? $this->ledger->reverseTransfer($transaction)
            : $transaction->delete();

        return back()->with('success', __('messages.movement_deleted'));
    }

    private function occurredAt(?string $input): Carbon
    {
        return $input ? Carbon::parse($input)->setTimeFrom(now()) : now();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
            // Lands in a style attribute, so a colour and nothing else.
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'opening_balance' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'kind' => ['nullable', 'in:standard,budget'],
            'cycle_amount' => ['nullable', 'required_if:kind,budget', 'numeric', 'min:0', 'max:99999999'],
            'cycle_day' => ['nullable', 'required_if:kind,budget', 'integer', 'min:1', 'max:31'],
            'is_shared' => ['nullable'],
            'is_active' => ['nullable'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Sharing needs someone to share with.
        $data['is_shared'] = (bool) ($data['is_shared'] ?? false) && $request->user()->family_id;
        $data['opening_balance'] = (float) ($data['opening_balance'] ?? 0);
        $data['kind'] = $data['kind'] ?? 'standard';
        if ($data['kind'] !== 'budget') {
            $data['cycle_amount'] = null;
            $data['cycle_day'] = null;
        }
        $data['icon'] = ($data['icon'] ?? null) ?: 'account_balance';
        $data['color_hex'] = ($data['color_hex'] ?? null) ?: '#10b981';

        return $data;
    }

    private function authorizeAccess(Account $account): void
    {
        abort_unless($account->isVisibleTo(Auth::user()), 403, 'Access denied.');
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Income;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Support\HouseholdReport;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

class DashboardController extends Controller
{
    public function index()
    {
        $user  = Auth::user();
        $bills = Bill::forUser($user)->active()->with(['category', 'provider', 'recentPayments'])->orderBy('next_due_date')->get();

        $stats = [
            'monthly_total' => round($bills->sum(fn($b) => $b->monthlyEquivalent()), 2),
            'yearly_total'  => round($bills->sum(fn($b) => $b->monthlyEquivalent()) * 12, 2),
            'active_count'  => $bills->count(),
            // Both counts go through status() rather than the raw dates: a paid
            // bill keeps its past due date, so isOverdue() stays true forever
            // and the badge kept counting bills that were already settled.
            'overdue_count' => $bills->filter(fn($b) => $b->status() === 'overdue')->count(),
            'due_this_week' => $bills->filter(fn($b) => $b->status() === 'soon')->count(),
        ];

        // Income summary
        $incomes = Income::forUser($user)->active()->get();
        $incomeStats = [
            'monthly_income' => round($incomes->sum(fn($i) => $i->monthlyEquivalent()), 2),
            'yearly_income' => round($incomes->sum(fn($i) => $i->monthlyEquivalent()) * 12, 2),
        ];
        $stats = array_merge($stats, $incomeStats);
        $stats['monthly_net'] = round($incomeStats['monthly_income'] - $stats['monthly_total'], 2);

        $upcoming = Bill::forUser($user)->dueWithin(30)->with('category')->orderBy('next_due_date')->take(8)->get();

        // ── Month progress ────────────────────────────────────────────────────
        // The hero answers "am I OK this month" with one line: how much of the
        // outstanding bill load is already settled. `paid` comes from real
        // payment records. Outstanding is this month's unpaid bills *plus*
        // anything already overdue — an overdue bill is still owed, and leaving
        // it out let the hero read "100% paid" while bills sat overdue.
        [$monthPaid, $monthOutstanding] = $this->monthLoad($user, $bills);
        $monthLoad = $monthPaid + $monthOutstanding;

        $stats['month_paid']        = round($monthPaid, 2);
        $stats['month_outstanding'] = round($monthOutstanding, 2);
        $stats['month_paid_pct']    = $monthLoad > 0 ? (int) round($monthPaid / $monthLoad * 100) : 100;

        // ── Month summary ─────────────────────────────────────────────────────
        // What has happened this month, in figures that can each be checked
        // against a page of their own: bills paid and still owed, purchases,
        // income that has come in against what is expected. It used to lead
        // with a "net this month" worked out from monthly averages, which
        // matched nothing else in the app.
        $purchases = Expense::forUser($user)->inMonth(now())->get(['amount']);
        $stats['month_purchases']       = round((float) $purchases->sum('amount'), 2);
        $stats['month_purchases_count'] = $purchases->count();
        $vehicleCosts = (float) VehicleExpense::whereIn('vehicle_id', Vehicle::forUser($user)->select('id'))
            ->whereBetween('spent_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('amount');
        $stats['month_vehicles']        = round($vehicleCosts, 2);
        $stats['month_spent']           = round($monthPaid + $stats['month_purchases'] + $vehicleCosts, 2);

        // Received is counted the way the income page counts it, so the two agree.
        $stats['month_income_expected'] = round($incomes->sum(
            fn ($i) => count($i->occurrencesBetween(now()->startOfMonth(), now()->endOfMonth())) * (float) $i->amount
        ), 2);
        $stats['month_income_received'] = round((float) $incomes->filter(fn ($i) => $i->receivedForMonth())->sum('amount'), 2);

        // Bills that need action now — overdue first, then due within a week.
        // Drawn from every active bill rather than from `$upcoming`: that list
        // is `dueWithin(30)`, so a bill overdue by more than a month never
        // appeared in it and the queue claimed "all paid" against a red count.
        $attention = $bills
            ->filter(fn($b) => $b->needsAttention())
            ->sortBy(fn($b) => $b->next_due_date)
            ->values();

        // Everything still to pay by the month's end, or late from before it:
        // the home list pays them one tap at a time.
        $pending = $bills
            ->filter(fn ($b) => $b->next_due_date && ! $b->isCurrentCyclePaid() && ! $b->isSettled()
                && ($b->needsAttention() || $b->next_due_date->lte(now()->endOfMonth())))
            ->sortBy(fn ($b) => $b->next_due_date)
            ->values();
        $stats['month_late'] = round($pending->filter(fn ($b) => $b->status() === 'overdue')->sum(fn ($b) => $b->amountDueNow()), 2);

        $byCategory = $bills->groupBy('category.name')
            ->map(fn($g) => round($g->sum(fn($b) => $b->monthlyEquivalent()), 2))
            ->sortDesc();

        // ── Chart data (last 12 months) ───────────────────────────────────────
        $chartMonths = [];
        $chartSpending = [];
        $chartIncome = [];

        // The reports page's own figures, so the two always agree: money that
        // was really spent and really received. Income used to be today's
        // monthly average drawn across every past month.
        foreach ((new HouseholdReport($user, '12m'))->monthly() as $row) {
            $chartMonths[] = $row['month']->translatedFormat('M y');
            $chartSpending[] = $row['spent'];
            $chartIncome[] = $row['income'];
        }

        $chartData = [
            'currency' => $user->currency_code ?? 'EUR',
            'months' => $chartMonths,
            'spending' => $chartSpending,
            'income' => $chartIncome,
            'by_category' => $byCategory->toArray(),
        ];

        // Money on its way: what can be marked as received now, then the next ones.
        $awaited = $incomes
            ->filter(fn ($i) => $i->next_date && ($i->frequency === 'once' ? $i->canReceiveNow() : ! $i->isReceivedThisCycle()))
            ->sortBy('next_date')->take(3)->values();

        return view('dashboard.index', compact('user', 'stats', 'pending', 'awaited', 'upcoming', 'attention', 'byCategory', 'chartData'));
    }

    /**
     * This month's bill load as [paid, still owed].
     *
     * Paid is every payment dated this month, on any of the user's bills: the
     * last instalment of a loan retires its bill, and that money still left
     * this month. Still owed is each unsettled bill due this month or overdue
     * at its remaining balance (a part-paid bill already has its paid slice in
     * the first figure), plus any further cycles before the month ends: a
     * weekly bill is owed four or five times, and an overdue monthly one is
     * owed this month's cycle as well as the missed one.
     *
     * @return array{0: float, 1: float}
     */
    private function monthLoad(User $user, $bills): array
    {
        $start = now()->startOfMonth();
        $end   = now()->endOfMonth();

        $paid = (float) \App\Models\Payment::whereIn('bill_id', Bill::forUser($user)->select('id'))
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $outstanding = (float) $bills
            ->reject(fn ($b) => $b->isSettled())
            // By date rather than by status: a part-paid bill from last month
            // reads "partial", not "overdue", and was left out.
            ->filter(fn ($b) => $b->next_due_date && $b->next_due_date->lte($end))
            ->sum(function ($b) use ($end) {
                $later = count($b->occurrencesBetween($b->next_due_date->copy()->addDay(), $end));

                return $b->getEffectiveRemainingBalance() + $later * $b->periodAmount();
            });

        return [$paid, $outstanding];
    }

    /**
     * Month overview (mockup 2b) — the month as a countdown line.
     * Reached by tapping the dashboard hero.
     */
    public function month()
    {
        $user  = Auth::user();
        $bills = Bill::forUser($user)->active()->with('category')->orderBy('next_due_date')->get();

        [$paid, $outstanding] = $this->monthLoad($user, $bills);
        $load = $paid + $outstanding;

        $attention = $bills
            ->filter(fn($b) => $b->needsAttention())
            ->sortBy(fn($b) => $b->next_due_date)
            ->values();

        // Everything due after this month — the mockup's "then, nothing until".
        $later = $bills
            ->filter(fn($b) => $b->next_due_date && $b->next_due_date->gt(now()->endOfMonth()))
            ->sortBy(fn($b) => $b->next_due_date)
            ->take(5)
            ->values();

        $month = [
            'paid'        => round($paid, 2),
            'outstanding' => round($outstanding, 2),
            'load'        => round($load, 2),
            'pct'         => $load > 0 ? (int) round($paid / $load * 100) : 100,
            'day'         => now()->day,
            'days'        => now()->daysInMonth,
            'day_pct'     => (int) round(now()->day / now()->daysInMonth * 100),
        ];

        return view('dashboard.month', compact('user', 'month', 'attention', 'later'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');
        $user = User::where('email', $credentials['email'])->first();

        // An unknown address hashes too, so the response time does not tell
        // which addresses have an account.
        if (! ($user ? Hash::check($credentials['password'], $user->password) : ! Hash::make($credentials['password']))) {
            return back()->withErrors(['email' => __('messages.invalid_credentials')])->onlyInput('email');
        }

        // Two-factor users are held at the door: the password is checked
        // directly and nothing is signed in until the code clears.
        //
        // This deliberately avoids Auth::attempt() followed by Auth::logout(),
        // which is how it used to work: logout() cycles the remember token, so
        // every sign-in here silently invalidated the "remember me" cookie on
        // the user's *other* devices — the phone got signed out each time the
        // laptop signed in.
        if ($user->two_factor_enabled) {
            // A fresh session id for the half-signed-in state, so a session
            // fixed by someone else before the password was typed is useless.
            $request->session()->regenerate();
            $request->session()->put([
                '2fa_user_id'    => $user->id,
                '2fa_remember'   => $remember,
                '2fa_expires_at' => now()->addSeconds(TwoFactorController::PENDING_TTL_SECONDS)->getTimestamp(),
            ]);

            return redirect()->route('2fa.challenge');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        // Drop everything the session carried and issue a new CSRF token, so
        // nothing from the signed-in session can be reused afterwards.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Show settings form
    public function settings()
    {
        $user = Auth::user();
        $avatar = $user->avatar_url ?? null;

        // The invoice-mail crawler is optional, and its table arrives with a
        // migration that may not have run yet — a deployment where migrations
        // failed must still leave profile and password reachable, so this page
        // degrades instead of 500-ing.
        $mailboxReady = \Illuminate\Support\Facades\Schema::hasTable('mailboxes');
        $mailbox = $mailboxReady
            ? \App\Models\Mailbox::where('user_id', $user->id)->first()
            : null;

        $accounts = \App\Models\Account::forUser($user)->active()->orderBy('name')->get();

        $sparkyToken = $user->tokens()->where('name', SparkyFitnessController::TOKEN_NAME)->latest()->first();

        return view('settings.index', compact('user', 'avatar', 'mailbox', 'mailboxReady', 'accounts', 'sparkyToken'));
    }

    // Update settings
    public function updateSettings(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'in:male,female'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->getKey())],
            // Printed into pages and scripts, so strictly three letters.
            'currency_code' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            // Only one of the user's own accounts can be the default.
            'default_account_id' => ['nullable', 'string', function (string $attribute, $value, \Closure $fail) use ($user) {
                if (! \App\Models\Account::forUser($user)->whereKey($value)->exists()) {
                    $fail(__('messages.invalid_selection'));
                }
            }],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            // Changing the password needs the current one, so an unlocked
            // laptop or a stolen session cannot lock the owner out.
            'current_password' => ['nullable', 'required_with:password', 'current_password:web'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'avatar_url' => ['nullable', 'url:http,https', 'max:500'],
            'locale' => ['nullable', 'string', Rule::in($this->availableLocales())],
        ]);

        $update = [
            'name' => $data['name'],
            'gender' => $data['gender'] ?? $user->gender,
            'email' => $data['email'],
            'currency_code' => $data['currency_code'] ?? $user->currency_code ?? 'EUR',
            // Absent (an API caller) leaves it alone; blank means "no
            // preference" and the modal falls back as before.
            'default_account_id' => array_key_exists('default_account_id', $data)
                ? ($data['default_account_id'] ?: null)
                : $user->default_account_id,
            'avatar_url' => $data['avatar_url'] ?? $user->avatar_url,
            'locale' => $data['locale'] ?? $user->locale ?? 'en',
        ];

        if (!empty($data['password'])) {
            $update['password'] = $data['password'];
        }

        // An uploaded picture replaces whatever was there. (It used to be
        // dropped whenever an avatar already existed, so it could be set once
        // and never changed.)
        if ($request->hasFile('avatar')) {
            $update['avatar_url'] = $this->storeAvatar($request->file('avatar'), $user->avatar_url);
        }

        $user->update($update);
        $user->refresh();

        // The session's locale outranks the saved one (see SetLocale), so a
        // language picked here would otherwise be ignored until sign-out.
        session(['locale' => $user->locale]);

        if (! empty($data['password'])) {
            // A new password should end "remember me" everywhere else:
            // cycling the token voids every other device's recaller cookie.
            // This browser is signed straight back in with the new one.
            // API sign-ins end too. The SparkyFitness key stays: it reads
            // recipes only, and has its own revoke button.
            $user->tokens()->where('name', '!=', SparkyFitnessController::TOKEN_NAME)->delete();

            $remembered = $request->cookies->has(Auth::guard('web')->getRecallerName());
            $user->setRememberToken(Str::random(60));
            $user->save();
            Auth::guard('web')->login($user, $remembered);
            $request->session()->regenerate();
        }

        return back()->with('success', __('messages.settings_updated'));
    }

    /**
     * Store an avatar as a 256px JPEG and return its public URL.
     *
     * Re-encoding is the point: it guarantees the file really is an image
     * and drops the EXIF block, which on a phone photo carries the GPS
     * position it was taken at.
     */
    private function storeAvatar(UploadedFile $file, ?string $previousUrl): string
    {
        $size = @getimagesize($file->getRealPath());
        if ($size === false || $size[0] * $size[1] > 50_000_000) {
            throw ValidationException::withMessages(['avatar' => __('messages.image_invalid')]);
        }

        try {
            $encoded = (string) (new ImageManager(new GdDriver()))
                ->read($file->getRealPath())
                ->cover(256, 256)
                ->toJpeg(85);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['avatar' => __('messages.image_invalid')]);
        }

        $path = 'avatars/' . bin2hex(random_bytes(16)) . '.jpg';
        Storage::disk('public')->put($path, $encoded);

        // One picture per person: the replaced file goes, if it was ours.
        $prefix = Storage::disk('public')->url('avatars/');
        if ($previousUrl && str_starts_with($previousUrl, $prefix)) {
            $old = substr($previousUrl, strlen($prefix));
            if (preg_match('/^[A-Za-z0-9_.-]+$/', $old)) {
                Storage::disk('public')->delete('avatars/' . $old);
            }
        }

        return Storage::disk('public')->url($path);
    }

    // Set locale via quick route (session + user if authenticated)
    public function setLocale($lang)
    {
        $locales = $this->availableLocales();
        if (!in_array($lang, $locales)) abort(400);
        session(['locale' => $lang]);
        \Illuminate\Support\Facades\App::setLocale($lang);
        if ($user = Auth::user()) {
            $user->update(['locale' => $lang]);
        }
        // Redirect back explicitly so a fresh request picks up the session
        // locale — but only within this site: the previous URL comes from
        // the Referer header, which another site controls.
        $back = url()->previous();
        if (! $back || parse_url($back, PHP_URL_HOST) !== request()->getHost()) {
            $back = Auth::check() ? route('dashboard') : route('login');
        }
        return redirect()->to($back)->with('success', __('messages.settings_updated'));
    }

    private function availableLocales(): array
    {
        $langPath = resource_path('lang');
        $locales = [];
        if (is_dir($langPath)) {
            foreach (scandir($langPath) as $entry) {
                if (in_array($entry, ['.', '..'])) continue;
                $full = $langPath . DIRECTORY_SEPARATOR . $entry;
                if (is_file($full) && pathinfo($full, PATHINFO_EXTENSION) === 'json') {
                    $locales[] = pathinfo($full, PATHINFO_FILENAME);
                } elseif (is_dir($full)) {
                    $locales[] = $entry;
                }
            }
        }
        return array_values(array_unique($locales));
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Models\VehicleReminder;
use App\Models\VehicleScan;
use App\Models\VehicleService;
use App\Services\BillPayments;
use App\Support\Obd\DtcDictionary;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = Vehicle::forUser($request->user())
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        // Anything needing attention rises to the top: the page exists to
        // answer "is something due?" before "what do I own?".
        $vehicles = $vehicles->sortBy([
            fn(Vehicle $a, Vehicle $b) => ($b->needsAttention() ? 1 : 0) <=> ($a->needsAttention() ? 1 : 0),
            fn(Vehicle $a, Vehicle $b) => strcmp($a->name, $b->name),
        ])->values();

        return view('vehicles.index', compact('vehicles'));
    }

    public function show(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        $vehicle->load(['reminders', 'services', 'expenses.provider', 'scans']);

        // The car's bills, as far as this user may see them: a bill shared
        // with someone else's family is not theirs to see through the car.
        $bills = Bill::forUser($request->user())->where('vehicle_id', $vehicle->id)
            ->with(['category', 'provider', 'payments.paidBy'])
            ->orderBy('next_due_date')
            ->get();

        // One timeline: a workshop visit, a fill-up and a paid insurance bill
        // are all "something that happened to the car", looked up by date.
        $history = $vehicle->services->map(fn(VehicleService $s) => ['type' => 'service', 'date' => $s->performed_at, 'item' => $s])
            ->concat($vehicle->expenses->map(fn(VehicleExpense $e) => ['type' => 'expense', 'date' => $e->spent_at, 'item' => $e]))
            ->concat($bills->flatMap(fn (Bill $bill) => $bill->payments->map(fn (Payment $p) => [
                'type' => 'payment', 'date' => $p->paid_at, 'item' => $p->setRelation('bill', $bill),
            ])))
            ->sortByDesc(fn($row) => $row['date']?->timestamp ?? 0)
            ->values();

        return view('vehicles.show', [
            'vehicle'   => $vehicle,
            'reminders' => $vehicle->reminders->whereNull('completed_at')
                ->sortBy(fn($r) => $r->due_date?->timestamp ?? PHP_INT_MAX)
                ->each->setRelation('vehicle', $vehicle),
            'history'   => $history,
            'breakdown' => $vehicle->expenseBreakdown(Carbon::today()->subYear()),
            'fuel'      => $vehicle->fuelLog(),
            'scans'     => $vehicle->scans,
            'bills'     => $bills,
            'providers' => $this->providersByCost(),
        ]);
    }

    public function create()
    {
        return view('vehicles.form', ['vehicle' => new Vehicle(), 'editing' => false]);
    }

    public function edit(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        return view('vehicles.form', compact('vehicle') + ['editing' => true]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $vehicle = Vehicle::create([
            ...$data,
            'created_by' => $request->user()->id,
            'family_id'  => ($data['is_shared'] ?? false) ? $request->user()->family_id : null,
            'photo_path' => $this->storePhoto($request),
        ]);

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', __('messages.vehicle_saved'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        $data = $this->validated($request);
        $data['family_id'] = ($data['is_shared'] ?? false) ? $request->user()->family_id : null;

        if ($photo = $this->storePhoto($request)) {
            // One photo per vehicle: the replaced file is deleted rather than
            // orphaned on disk.
            if ($vehicle->photo_path) {
                Storage::disk('public')->delete($vehicle->photo_path);
            }
            $data['photo_path'] = $photo;
        }

        $vehicle->update($data);

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', __('messages.vehicle_saved'));
    }

    public function destroy(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        if ($vehicle->photo_path) {
            Storage::disk('public')->delete($vehicle->photo_path);
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')
            ->with('success', __('messages.vehicle_deleted'));
    }

    /**
     * Update the odometer on its own.
     *
     * The reading changes constantly while everything else about a vehicle
     * almost never does, so it gets an inline control instead of sending people
     * through the edit form.
     */
    public function updateOdometer(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        $data = $request->validate([
            'odometer_km' => ['required', 'integer', 'min:0', 'max:9999999'],
        ]);

        $vehicle->update([
            'odometer_km'      => $data['odometer_km'],
            'odometer_read_at' => Carbon::today(),
        ]);

        return back()->with('success', __('messages.vehicle_odometer_updated'));
    }

    // ── Reminders ────────────────────────────────────────────────────────

    public function storeReminder(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        $vehicle->reminders()->create($this->validatedReminder($request));

        return back()->with('success', __('messages.vehicle_reminder_added'));
    }

    public function updateReminder(Request $request, Vehicle $vehicle, VehicleReminder $reminder)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($reminder->vehicle_id === $vehicle->id, 404);

        $reminder->update($this->validatedReminder($request));

        return back()->with('success', __('messages.vehicle_entry_updated'));
    }

    private function validatedReminder(Request $request): array
    {
        $data = $request->validate([
            'label'           => ['required', 'string', 'max:120'],
            'due_date'        => ['nullable', 'date'],
            'due_km'          => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'interval_km'     => ['nullable', 'integer', 'min:1', 'max:999999'],
            'note'            => ['nullable', 'string', 'max:255'],
        ]);

        // A reminder due on neither a date nor a mileage can never come due.
        if (empty($data['due_date']) && empty($data['due_km'])) {
            throw ValidationException::withMessages(['due_date' => __('messages.vehicle_reminder_needs_due')]);
        }

        return $data;
    }

    /**
     * Tick a reminder off, rolling the recurring ones forward.
     *
     * An oil change every 15.000 km is not finished when it is done — it is due
     * again 15.000 km later. Closing the old row and opening the next keeps the
     * history intact instead of mutating one row forever.
     */
    public function completeReminder(Request $request, Vehicle $vehicle, VehicleReminder $reminder)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($reminder->vehicle_id === $vehicle->id, 404);

        // A second tap must not open a second next reminder.
        if ($reminder->completed_at) {
            return back();
        }

        $reminder->update(['completed_at' => now()]);

        if ($reminder->interval_months || $reminder->interval_km) {
            $vehicle->reminders()->create([
                'label'           => $reminder->label,
                'note'            => $reminder->note,
                'interval_months' => $reminder->interval_months,
                'interval_km'     => $reminder->interval_km,
                'due_date'        => $reminder->interval_months
                    ? Carbon::today()->addMonthsNoOverflow($reminder->interval_months)
                    : null,
                'due_km'          => $reminder->interval_km
                    ? (int) $vehicle->odometer_km + (int) $reminder->interval_km
                    : null,
            ]);
        }

        return back()->with('success', __('messages.vehicle_reminder_done'));
    }

    public function destroyReminder(Request $request, Vehicle $vehicle, VehicleReminder $reminder)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($reminder->vehicle_id === $vehicle->id, 404);

        $reminder->delete();

        return back()->with('success', __('messages.vehicle_reminder_deleted'));
    }

    // ── Services and expenses ────────────────────────────────────────────

    public function storeService(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        $data = $this->validatedService($request);
        $vehicle->services()->create($data);
        $this->advanceOdometer($vehicle, $data['odometer_km'] ?? null, $data['performed_at']);

        return back()->with('success', __('messages.vehicle_service_added'));
    }

    public function updateService(Request $request, Vehicle $vehicle, VehicleService $service)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($service->vehicle_id === $vehicle->id, 404);

        $data = $this->validatedService($request);
        $service->update($data);
        $this->advanceOdometer($vehicle, $data['odometer_km'] ?? null, $data['performed_at']);

        return back()->with('success', __('messages.vehicle_entry_updated'));
    }

    private function validatedService(Request $request): array
    {
        $data = $request->validate([
            'performed_at'  => ['required', 'date'],
            'odometer_km'   => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'shop'          => ['nullable', 'string', 'max:120'],
            'total'         => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes'         => ['nullable', 'string', 'max:1000'],
            'lines'         => ['nullable', 'array', 'max:30'],
            'lines.*.what'  => ['nullable', 'string', 'max:120'],
            'lines.*.cost'  => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        // Blank rows are what an "add another line" button leaves behind.
        $data['lines'] = collect($data['lines'] ?? [])
            ->filter(fn($l) => filled($l['what'] ?? null) || filled($l['cost'] ?? null))
            ->values()
            ->all() ?: null;

        $data['total'] = $data['total'] ?? 0;

        return $data;
    }

    /**
     * A service or expense reading is also an odometer reading. Only a
     * higher one moves the clock — an edit to an old entry, or a stale
     * receipt, must never wind it backwards.
     */
    private function advanceOdometer(Vehicle $vehicle, $km, $when): void
    {
        if (! empty($km) && $km > $vehicle->odometer_km) {
            $vehicle->update(['odometer_km' => $km, 'odometer_read_at' => $when]);
        }
    }

    public function destroyService(Request $request, Vehicle $vehicle, VehicleService $service)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($service->vehicle_id === $vehicle->id, 404);

        $service->delete();

        return back()->with('success', __('messages.vehicle_service_deleted'));
    }

    public function storeExpense(Request $request, Vehicle $vehicle, BillPayments $payments)
    {
        $this->authorizeVehicle($request, $vehicle);

        $data = $this->validatedExpense($request);
        $this->advanceOdometer($vehicle, $data['odometer_km'] ?? null, $data['spent_at']);

        // A recurring cost is a bill: it comes due again and belongs in the
        // bills list. This one is its first payment, so it is recorded as
        // one, and the vehicle counts it from there rather than twice.
        if ($request->boolean('recurring') && in_array($data['category'], VehicleExpense::RECURRING, true)) {
            $this->recordAsBill($request, $vehicle, $data, $payments);

            return back()->with('success', __('messages.vehicle_expense_added_as_bill'));
        }

        $vehicle->expenses()->create(collect($data)->except('frequency')->all() + ['created_by' => $request->user()->id]);

        return back()->with('success', __($data['category'] === 'fuel' ? 'messages.vehicle_fuel_added' : 'messages.vehicle_expense_added'));
    }

    /** A recurring vehicle cost as a bill on the car's schedule, with today's payment against it. */
    private function recordAsBill(Request $request, Vehicle $vehicle, array $data, BillPayments $payments): void
    {
        $category = Category::forVehicleExpense($data['category']);
        abort_unless($category, 422, __('messages.vehicle_category_missing'));

        $user = $request->user();
        $start = Carbon::parse($data['spent_at'])->toDateString();

        $bill = Bill::create([
            'name'          => __('messages.vehicle_expense_' . $data['category']) . ' · ' . ($vehicle->plate ?: $vehicle->name),
            'category_id'   => $category->id,
            'provider_id'   => $data['provider_id'] ?? null,
            'vehicle_id'    => $vehicle->id,
            'amount'        => $data['amount'],
            'currency_code' => $user->currency_code ?? 'EUR',
            'frequency'     => $data['frequency'],
            'start_date'    => $start,
            'next_due_date' => $start,
            'notes'         => $data['note'] ?? null,
            'is_active'     => true,
            // Shared the way the car is: the household that shares the car
            // shares what it costs.
            'is_shared'     => (bool) $vehicle->is_shared,
            'family_id'     => $vehicle->is_shared ? $vehicle->family_id : null,
            'created_by'    => $user->id,
        ]);

        $payments->pay($bill, $user, ['paid_at' => $start, 'notes' => $data['note'] ?? null]);
    }

    /**
     * Providers for each vehicle cost that names one, from the bill
     * category standing for it.
     *
     * @return array<string, array<int, array{id: string, name: string}>>
     */
    private function providersByCost(): array
    {
        return Category::whereNotNull('vehicle_expense')->with('providers:id,name')->get()
            ->mapWithKeys(fn (Category $c) => [
                $c->vehicle_expense => $c->providers->sortBy('name')->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all(),
            ])
            ->all();
    }

    public function updateExpense(Request $request, Vehicle $vehicle, VehicleExpense $expense)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($expense->vehicle_id === $vehicle->id, 404);

        $data = $this->validatedExpense($request);
        $expense->update(collect($data)->except('frequency')->all());
        $this->advanceOdometer($vehicle, $data['odometer_km'] ?? null, $data['spent_at']);

        return back()->with('success', __('messages.vehicle_entry_updated'));
    }

    private function validatedExpense(Request $request): array
    {
        $data = $request->validate([
            'category'        => ['required', Rule::in(VehicleExpense::CATEGORIES)],
            'amount'          => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'spent_at'        => ['required', 'date'],
            'odometer_km'     => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'litres'          => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'note'            => ['nullable', 'string', 'max:255'],
            // The fuel log's own fields. The price per litre is not stored:
            // it is the amount over the litres, and only saves typing here.
            'price_per_litre' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'is_full_tank'    => ['nullable', 'boolean'],
            'fuel_type'       => ['nullable', Rule::in(VehicleExpense::FUEL_TYPES)],
            'station'         => ['nullable', 'string', 'max:120'],
            'provider_id'     => ['nullable', 'string', 'exists:providers,id'],
            'recurring'       => ['nullable', 'boolean'],
            'frequency'       => ['nullable', 'required_if_accepted:recurring', Rule::in(VehicleExpense::FREQUENCIES)],
        ]);

        $isFuel = $data['category'] === 'fuel';

        // At the pump people read litres and the price off the display; the
        // total follows from them.
        if (! isset($data['amount']) && $isFuel && ! empty($data['litres']) && ! empty($data['price_per_litre'])) {
            $data['amount'] = round((float) $data['litres'] * (float) $data['price_per_litre'], 2);
        }

        if (! isset($data['amount'])) {
            throw ValidationException::withMessages(['amount' => __('validation.required', ['attribute' => __('messages.amount')])]);
        }

        unset($data['price_per_litre']);

        // A form without the checkbox (the plain expense form) means a full
        // tank, which is what the fuel log assumes of rows it cannot ask about.
        $data['is_full_tank'] = $isFuel && $request->has('is_full_tank') ? $request->boolean('is_full_tank') : true;
        $data['fuel_type'] = $isFuel ? ($data['fuel_type'] ?? null) : null;
        $data['station'] = $isFuel ? ($data['station'] ?? null) : null;
        $data['provider_id'] = in_array($data['category'], VehicleExpense::WITH_PROVIDER, true) ? ($data['provider_id'] ?? null) : null;
        // Only a bill keeps a schedule; a loose expense has none to store.
        $data['frequency'] ??= null;
        unset($data['recurring']);

        return $data;
    }

    public function destroyExpense(Request $request, Vehicle $vehicle, VehicleExpense $expense)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($expense->vehicle_id === $vehicle->id, 404);

        $expense->delete();

        return back()->with('success', __('messages.vehicle_expense_deleted'));
    }

    // ── OBD diagnostics ──────────────────────────────────────────────────

    /**
     * Record a diagnostic scan — read from a Bluetooth adapter in the browser
     * (JSON) or typed in by hand (form). Only known codes and readings are
     * kept: the browser is a client like any other, so its payload is
     * validated and filtered, never stored as given.
     */
    public function storeScan(Request $request, Vehicle $vehicle)
    {
        $this->authorizeVehicle($request, $vehicle);

        // A manual entry arrives as "P0420, p0171 P0300": split it first.
        if (is_string($request->input('codes_text'))) {
            $request->merge(['codes' => collect(preg_split('/[\s,;]+/', $request->input('codes_text'), -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn($c) => ['code' => DtcDictionary::normalize($c), 'status' => 'stored'])->all()]);
        }

        $data = $request->validate([
            'source'          => ['nullable', Rule::in(VehicleScan::SOURCES)],
            'odometer_km'     => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'vin'             => ['nullable', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/i'],
            'mil_on'          => ['nullable', 'boolean'],
            'codes'           => ['nullable', 'array', 'max:60'],
            'codes.*.code'    => ['required', 'string', function ($attr, $value, $fail) {
                if (! DtcDictionary::isValid($value)) $fail(__('messages.obd_invalid_code', ['code' => $value]));
            }],
            'codes.*.status'  => ['nullable', Rule::in(VehicleScan::STATUSES)],
            'readings'        => ['nullable', 'array'],
            'readings.*'      => ['nullable', 'numeric', 'between:-100000,10000000'],
            'adapter'         => ['nullable', 'string', 'max:120'],
            'note'            => ['nullable', 'string', 'max:255'],
        ]);

        // One row per code: an adapter reports a code as both pending and
        // stored at times; the more serious status wins.
        $rank  = ['permanent' => 0, 'stored' => 1, 'pending' => 2];
        $codes = collect($data['codes'] ?? [])
            ->map(fn($c) => ['code' => DtcDictionary::normalize($c['code']), 'status' => $c['status'] ?? 'stored'])
            ->sortBy(fn($c) => $rank[$c['status']])
            ->unique('code')
            ->values()
            ->all();

        $readings = collect($data['readings'] ?? [])
            ->only(array_keys(VehicleScan::READINGS))
            ->filter(fn($v) => $v !== null && $v !== '')
            ->map(fn($v) => round((float) $v, 2))
            ->all();

        $scan = $vehicle->scans()->create([
            'scanned_at'  => now(),
            'source'      => $data['source'] ?? 'manual',
            'odometer_km' => $data['odometer_km'] ?? null,
            'vin'         => isset($data['vin']) ? strtoupper($data['vin']) : null,
            'mil_on'      => $data['mil_on'] ?? null,
            'codes'       => $codes,
            'readings'    => $readings ?: null,
            'adapter'     => $data['adapter'] ?? null,
            'note'        => $data['note'] ?? null,
            'created_by'  => $request->user()->id,
        ]);

        $this->advanceOdometer($vehicle, $scan->odometer_km, now());

        if ($request->wantsJson()) {
            return response()->json(['id' => $scan->id, 'codes' => count($codes)], 201);
        }

        return back()->with('success', __('messages.obd_scan_saved'));
    }

    public function destroyScan(Request $request, Vehicle $vehicle, VehicleScan $scan)
    {
        $this->authorizeVehicle($request, $vehicle);
        abort_unless($scan->vehicle_id === $vehicle->id, 404);

        $scan->delete();

        return back()->with('success', __('messages.obd_scan_deleted'));
    }

    // ── Shared ───────────────────────────────────────────────────────────

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:120'],
            'type'             => ['required', Rule::in(Vehicle::TYPES)],
            'brand'            => ['nullable', 'string', 'max:80'],
            'model'            => ['nullable', 'string', 'max:80'],
            'plate'            => ['nullable', 'string', 'max:20'],
            'year'             => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'variant'          => ['nullable', 'string', 'max:40'],
            'odometer_km'      => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'purchase_date'    => ['nullable', 'date'],
            'purchase_km'      => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'insurer'          => ['nullable', 'string', 'max:80'],
            'insurance_due'    => ['nullable', 'date'],
            'notes'            => ['nullable', 'string', 'max:2000'],
            'is_active'        => ['nullable', 'boolean'],
            'is_shared'        => ['nullable', 'boolean'],
            'photo'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
        ]);

        unset($data['photo']);

        $data['odometer_km'] = $data['odometer_km'] ?? 0;
        $data['is_active']   = (bool) ($data['is_active'] ?? true);
        // Sharing needs someone to share with.
        $data['is_shared']   = (bool) ($data['is_shared'] ?? false) && $request->user()->family_id;

        return $data;
    }

    /**
     * Store the photo re-encoded as a JPEG. Decoding and writing fresh bytes
     * guarantees an image and drops EXIF, which on a phone photo includes
     * where it was taken — often the driveway at home.
     */
    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $file = $request->file('photo');
        $size = @getimagesize($file->getRealPath());

        try {
            if ($size === false || $size[0] * $size[1] > 50_000_000) {
                throw new \RuntimeException('Not a usable image.');
            }

            $encoded = (string) (new ImageManager(new GdDriver()))
                ->read($file->getRealPath())
                ->scaleDown(1600, 1600)
                ->toJpeg(82);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['photo' => __('messages.image_invalid')]);
        }

        $path = 'vehicles/' . bin2hex(random_bytes(16)) . '.jpg';
        Storage::disk('public')->put($path, $encoded);

        return $path;
    }

    /** Sharing is the same rule as bills: mine, or my family's shared ones. */
    private function authorizeVehicle(Request $request, Vehicle $vehicle): void
    {
        abort_unless($vehicle->isVisibleTo($request->user()), 403);
    }
}

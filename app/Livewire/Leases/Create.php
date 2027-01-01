<?php

namespace App\Livewire\Leases;

use App\Enums\LeaseStatus;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use App\Services\Rent\LeaseManager;
use App\Support\PhoneNumber;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Nouveau bail : un logement libre + un locataire (nouveau ou existant). */
#[Title('Nouveau bail')]
class Create extends Component
{
    #[Url(as: 'logement')]
    public ?int $unitId = null;

    public string $tenantMode = 'new'; // new | existing

    #[Url(as: 'locataire')]
    public ?int $tenantId = null;

    public string $tenantName = '';

    public string $tenantPhone = '';

    public bool $whatsappOptIn = true;

    public string $rentAmount = '';

    public string $dueDay = '5';

    public string $depositAmount = '0';

    public string $advanceMonths = '0';

    public string $startDate = '';

    public function mount(): void
    {
        $this->authorize('create', Lease::class);
        $this->startDate = today()->toDateString();

        if ($this->unitId && $unit = Unit::find($this->unitId)) {
            $this->rentAmount = (string) $unit->default_rent;
        }

        // Arrivée depuis la fiche d'un locataire : « Attribuer un logement ».
        if ($this->tenantId && Tenant::whereKey($this->tenantId)->exists()) {
            $this->tenantMode = 'existing';
        } else {
            $this->tenantId = null;
        }
    }

    public function updatedUnitId(): void
    {
        if ($unit = Unit::find($this->unitId)) {
            $this->rentAmount = (string) $unit->default_rent;
        }
    }

    public function save(LeaseManager $manager)
    {
        $this->authorize('create', Lease::class);

        $rules = [
            'unitId' => ['required', Rule::exists('units', 'id')->where('owner_id', auth()->id())],
            'rentAmount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'dueDay' => ['required', 'integer', 'between:1,28'],
            'depositAmount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'advanceMonths' => ['required', 'integer', 'between:0,24'],
            'startDate' => ['required', 'date', 'after_or_equal:'.today()->subYears(2)->toDateString(), 'before_or_equal:'.today()->addYear()->toDateString()],
        ];

        if ($this->tenantMode === 'existing') {
            $rules['tenantId'] = ['required', Rule::exists('tenants', 'id')->where('owner_id', auth()->id())];
        } else {
            $rules['tenantName'] = ['required', 'string', 'max:100'];
            $rules['tenantPhone'] = ['required', 'string', 'max:25'];
        }

        $this->validate($rules, [], [
            'unitId' => 'logement', 'tenantId' => 'locataire', 'tenantName' => 'nom du locataire',
            'tenantPhone' => 'téléphone', 'rentAmount' => 'loyer', 'dueDay' => "jour d'échéance",
            'depositAmount' => 'caution', 'advanceMonths' => "mois d'avance", 'startDate' => "date d'entrée",
        ]);

        if ($this->tenantMode === 'existing') {
            $tenant = Tenant::findOrFail($this->tenantId);
        } else {
            $phone = PhoneNumber::normalizeFor(auth()->user(), $this->tenantPhone);
            if (! $phone) {
                $this->addError('tenantPhone', PhoneNumber::INVALID_MESSAGE);

                return;
            }
            if (Tenant::where('phone', $phone)->exists()) {
                $this->addError('tenantPhone', 'Ce locataire existe déjà : choisissez « Locataire existant ».');

                return;
            }
            $tenant = Tenant::create([
                'owner_id' => auth()->id(),
                'name' => $this->tenantName,
                'phone' => $phone,
                'whatsapp_opt_in' => $this->whatsappOptIn,
                'whatsapp_opt_in_at' => $this->whatsappOptIn ? now() : null,
            ]);
        }

        try {
            $lease = $manager->start(Unit::findOrFail($this->unitId), $tenant, [
                'rent_amount' => (int) $this->rentAmount,
                'due_day' => (int) $this->dueDay,
                'deposit_amount' => (int) $this->depositAmount,
                'advance_months' => (int) $this->advanceMonths,
                'start_date' => $this->startDate,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->addError('unitId', $e->getMessage());

            return;
        }

        session()->flash('status', 'Bail créé. Les échéances ont été générées.');

        return $this->redirectRoute('leases.show', $lease, navigate: true);
    }

    public function render()
    {
        return view('livewire.leases.create', [
            'units' => Unit::with('property')
                ->whereDoesntHave('leases', fn ($q) => $q->where('status', LeaseStatus::Active))
                ->get()
                ->sortBy(fn ($u) => $u->property->name.' '.$u->label)
                ->mapWithKeys(fn ($u) => [$u->id => "{$u->property->name} · {$u->label}"]),
            'tenants' => Tenant::orderBy('name')->get()->mapWithKeys(fn ($t) => [$t->id => "{$t->name} ({$t->phone})"]),
        ]);
    }
}

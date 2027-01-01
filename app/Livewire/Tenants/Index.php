<?php

namespace App\Livewire\Tenants;

use App\Models\Tenant;
use App\Support\PhoneNumber;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Liste des locataires : recherche, ajout et modification. */
#[Title('Locataires')]
class Index extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public bool $whatsapp_opt_in = false;

    public string $notes = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Tenant::class);
    }

    public function create(): void
    {
        $this->authorize('create', Tenant::class);
        $this->reset(['editingId', 'name', 'phone', 'whatsapp_opt_in', 'notes']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $tenant = Tenant::findOrFail($id);
        $this->authorize('update', $tenant);

        $this->editingId = $tenant->id;
        $this->name = $tenant->name;
        $this->phone = $tenant->phone;
        $this->whatsapp_opt_in = $tenant->whatsapp_opt_in;
        $this->notes = (string) $tenant->notes;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $tenant = $this->editingId ? Tenant::findOrFail($this->editingId) : null;
        $tenant ? $this->authorize('update', $tenant) : $this->authorize('create', Tenant::class);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $phone = PhoneNumber::normalizeFor(auth()->user(), $this->phone);
        if (! $phone) {
            $this->addError('phone', PhoneNumber::INVALID_MESSAGE);

            return;
        }

        $this->phone = $phone;
        $this->validate([
            'phone' => [Rule::unique('tenants', 'phone')->where('owner_id', auth()->id())->ignore($this->editingId)],
        ], ['phone.unique' => 'Vous avez déjà un locataire avec ce numéro.']);

        $data = [
            'name' => $this->name,
            'phone' => $phone,
            'whatsapp_opt_in' => $this->whatsapp_opt_in,
            'notes' => $this->notes ?: null,
        ];

        // On garde la date du premier consentement WhatsApp (preuve), on l'efface s'il est retiré.
        if ($this->whatsapp_opt_in && ! $tenant?->whatsapp_opt_in) {
            $data['whatsapp_opt_in_at'] = now();
        } elseif (! $this->whatsapp_opt_in) {
            $data['whatsapp_opt_in_at'] = null;
        }

        $tenant ? $tenant->update($data) : Tenant::create($data + ['owner_id' => auth()->id()]);

        $this->showForm = false;
        $this->reset(['editingId', 'name', 'phone', 'whatsapp_opt_in', 'notes']);
    }

    public function render()
    {
        $term = trim($this->search);

        return view('livewire.tenants.index', [
            'tenants' => Tenant::query()
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $term).'%')))
                ->with(['leases' => fn ($q) => $q->where('status', 'active')->with('unit.property')])
                ->orderBy('name')
                ->get(),
        ]);
    }
}

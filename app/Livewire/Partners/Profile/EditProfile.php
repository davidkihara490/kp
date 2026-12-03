<?php

namespace App\Livewire\Partners\Profile;

use App\Models\PartnerTown;
use App\Models\Town;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class EditProfile extends Component
{
    use WithFileUploads;

    public $partner;

    // Basic Information
    public $partner_type;
    public $company_name;
    public $registration_number;
    public $kra_pin;

    public $company_logo;
    public int $logoVersion = 0;
    public array $notification_emails = [];

    public $phone_number;
    public $email;

    // Service areas
    public array $service_towns = [];
    public $availableTowns = [];
    public string $searchTerm = '';

    // System
    public $verification_status;

    protected function rules(): array
    {
        $ownerId = $this->partner->owner_id;
        return [
            'company_name' => [
                'required',
                'string',
                'max:255',
            ],

            'registration_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('partners', 'registration_number')
                    ->ignore($this->partner->id),
            ],

            'kra_pin' => [
                'required',
                'string',
                'max:20',
                Rule::unique('partners', 'kra_pin')
                    ->ignore($this->partner->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($ownerId),
            ],

            'phone_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'phone_number')->ignore($ownerId),
            ],

            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notification_emails' => ['array'],
            'notification_emails.*' => ['nullable', 'string', 'email', 'max:255', 'distinct:ignore_case'],

            'service_towns' => [
                'nullable',
                'array',
            ],

            'service_towns.*' => [
                'integer',
                'distinct',
                'exists:towns,id',
            ],
        ];
    }

    protected array $messages = [
        'company_name.required' => 'Please enter the company name.',

        'registration_number.required' => 'Please enter the registration number.',
        'registration_number.unique' => 'This registration number is already registered.',

        'kra_pin.required' => 'Please enter the KRA PIN.',
        'kra_pin.unique' => 'This KRA PIN is already registered.',

        'email.required' => 'Please enter the Email.',
        'email.unique' => 'This email is already registered.',

        'phone_number.required' => 'Please enter the phone number.',
        'phone_number.unique' => 'This phone number is already registered.',

        'notification_emails.*.email' => 'Enter a valid notification email address.',
        'notification_emails.*.distinct' => 'Enter each notification email only once.',
        'company_logo.max' => 'The company logo must be 5 MB or smaller.',

        'service_towns.array' => 'The selected service areas are invalid.',
        'service_towns.*.exists' => 'One of the selected towns is invalid.',
        'service_towns.*.distinct' => 'The same town cannot be selected more than once.',
    ];

    public function mount(): void
    {
        $authenticatedPartner = Auth::guard('partner')->user()?->partner;

        abort_unless($authenticatedPartner, 403, 'Partner account not found.');

        $this->partner = $authenticatedPartner;

        $this->loadPartnerData();
        $this->loadAvailableTowns();
    }

    public function loadAvailableTowns(): void
    {
        $this->availableTowns = Town::query()
            ->with('subCounty.county')
            ->when(
                filled($this->searchTerm),
                fn($query) => $query->where(
                    'name',
                    'like',
                    '%' . trim($this->searchTerm) . '%'
                )
            )
            ->orderBy('name')
            ->get();
    }

    public function updatedSearchTerm(): void
    {
        $this->loadAvailableTowns();
    }

    public function updated(string $propertyName): void
    {
        $this->resetValidation($propertyName);
        if ($propertyName === 'company_logo') {
            $this->validateOnly('company_logo');
        }
    }

    public function loadPartnerData(): void
    {
        $this->partner->refresh();
        $this->partner->load('towns');

        $this->partner_type = $this->partner->partner_type;
        $this->company_name = $this->partner->company_name;
        $this->registration_number = $this->partner->registration_number;
        $this->kra_pin = $this->partner->kra_pin;

        $this->email = $this->partner->owner?->email;
        $this->phone_number = $this->partner->owner?->phone_number;

        $this->notification_emails = array_values($this->partner->notification_emails ?? []) ?: [''];

        $this->verification_status = $this->partner->verification_status;

        $savedTownIds = PartnerTown::query()
            ->where('partner_id', $this->partner->id)
            ->pluck('town_id');

        $this->service_towns = Town::query()
            ->whereIn('id', $savedTownIds)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->toArray();
    }

    public function addNotificationEmail(): void
    {
        $this->notification_emails[] = '';
    }

    public function removeNotificationEmail(int $index): void
    {
        unset($this->notification_emails[$index]);
        $this->resetValidation('notification_emails.*');
    }

    public function updateProfile(): void
    {
        abort_unless(Auth::guard('partner')->user()?->partner?->is($this->partner), 403);
        $this->resetValidation();

        $this->service_towns = Town::query()
            ->whereIn(
                'id',
                collect($this->service_towns)
                    ->filter()
                    ->map(fn($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->toArray()
            )
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->toArray();

        try {
            $this->email = strtolower(trim((string) $this->email));
            foreach ($this->notification_emails as $index => $address) {
                if (is_string($address)) {
                    $this->notification_emails[$index] = strtolower(trim($address));
                }
            }
            $validated = $this->validate();
            $emails = array_filter($validated['notification_emails'], 'filled');
            foreach ($emails as $index => $address) {
                if ($address === $this->email) {
                    throw ValidationException::withMessages([
                        "notification_emails.$index" => 'The primary email already receives notifications.',
                    ]);
                }
            }

            $directory = "partners/{$this->partner->id}/logos";
            $newLogo = null;
            if ($this->company_logo) {
                $newLogo = $this->company_logo->store($directory, 'public');
                if (!$newLogo) {
                    throw new \RuntimeException('Logo storage failed.');
                }
            }

            try {
                $oldLogo = DB::transaction(function () use ($validated, $emails, $newLogo) {
                    $partner = $this->partner->newQuery()->lockForUpdate()->findOrFail($this->partner->id);
                    $oldLogo = $partner->company_logo_path;
                    $partner->company_name = trim($validated['company_name']);
                    $partner->registration_number = trim($validated['registration_number']);
                    $partner->kra_pin = strtoupper(trim($validated['kra_pin']));
                    $partner->notification_emails = array_values($emails);
                    if ($newLogo) {
                        $partner->company_logo_path = $newLogo;
                    }
                    $partner->save();
                    $partner->owner->update([
                        'email' => strtolower(trim($validated['email'])),
                        'phone_number' => trim($validated['phone_number']),
                    ]);

                    PartnerTown::query()
                        ->where('partner_id', $this->partner->id)
                        ->delete();

                    $townIds = collect($validated['service_towns'] ?? [])
                        ->map(fn($townId) => (int) $townId)
                        ->unique()
                        ->values();

                    if ($townIds->isNotEmpty()) {
                        PartnerTown::insert(
                            $townIds
                                ->map(fn($townId) => [
                                    'partner_id' => $this->partner->id,
                                    'town_id' => $townId,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ])
                                ->toArray()
                        );
                    }

                    return $oldLogo;
                });
            } catch (Throwable $exception) {
                if ($newLogo) {
                    Storage::disk('public')->delete($newLogo);
                }
                throw $exception;
            }

            if ($newLogo && $oldLogo && $oldLogo !== $newLogo && dirname($oldLogo) === $directory) {
                try {
                    Storage::disk('public')->delete($oldLogo);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }

            $this->reset('company_logo');
            $this->logoVersion++;

            $this->loadPartnerData();
            $this->loadAvailableTowns();

            session()->flash(
                'success',
                'Your partner profile was updated successfully.'
            );

            $this->dispatch(
                'profile-updated',
                message: 'Your partner profile was updated successfully.'
            );
        } catch (ValidationException $exception) {
            session()->flash(
                'validation_error',
                'Please correct the highlighted fields and submit the form again.'
            );

            $this->dispatch(
                'profile-validation-failed',
                message: 'Please correct the highlighted fields.'
            );

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Partner profile update failed.', [
                'partner_id' => $this->partner?->id,
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            session()->flash(
                'error',
                'The profile could not be updated. Please try again.'
            );

            $this->dispatch(
                'profile-update-failed',
                message: 'The profile could not be updated. Please try again.'
            );
        }
    }


    public function selectAllTowns(): void
    {
        $this->service_towns = collect($this->service_towns)
            ->merge(collect($this->availableTowns)->pluck('id'))
            ->map(fn($townId) => (int) $townId)
            ->unique()
            ->values()
            ->toArray();

        $this->resetValidation('service_towns');

        session()->flash(
            'success',
            filled($this->searchTerm)
                ? 'All displayed towns were selected.'
                : 'All towns were selected.'
        );
    }

    public function deselectAllTowns(): void
    {
        if (filled($this->searchTerm)) {
            $displayedTownIds = collect($this->availableTowns)
                ->pluck('id')
                ->map(fn($townId) => (int) $townId)
                ->toArray();

            $this->service_towns = collect($this->service_towns)
                ->reject(fn($townId) => in_array(
                    (int) $townId,
                    $displayedTownIds,
                    true
                ))
                ->values()
                ->toArray();

            session()->flash(
                'success',
                'All displayed towns were deselected.'
            );

            return;
        }

        $this->service_towns = [];

        session()->flash(
            'success',
            'All towns were deselected.'
        );
    }

    public function resetProfileForm(): void
    {
        $this->resetValidation();

        $this->reset(['company_logo', 'searchTerm']);
        $this->logoVersion++;

        $this->loadPartnerData();
        $this->loadAvailableTowns();

        session()->flash(
            'success',
            'The form was reset to the saved profile information.'
        );

        $this->dispatch(
            'profile-updated',
            message: 'The form was reset.'
        );
    }

    public function render()
    {
        return view('livewire.partners.profile.edit-profile');
    }
}

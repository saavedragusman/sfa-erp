<?php

declare(strict_types=1);

namespace App\Livewire\WaitingRoom;

use App\Actions\WaitingRoom\CheckInPatientAction;
use App\DTOs\WaitingRoom\CheckInPatientData;
use App\Enums\Permission;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Exceptions\Domain\PatientAlreadyInWaitingRoomException;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Queries\Catalog\ActiveServicesQuery;
use App\Queries\WaitingRoom\ActiveDoctorsQuery;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use LogicException;

/**
 * Quick check-in panel (screen 05). Never polls so user typing is never interrupted.
 */
class QuickCheckIn extends Component
{
    public string $search = '';

    public ?int $patientId = null;

    public ?int $serviceId = null;

    public int $priority = 1;

    public ?int $doctorId = null;

    public ?string $groomerName = null;

    public ?string $notes = null;

    public function mount(): void
    {
        $firstService = $this->services()->first();
        $this->serviceId = $firstService?->getKey();
    }

    public function selectPatient(int $patientId): void
    {
        if ($patientId > 0) {
            $this->patientId = $patientId;
        }
    }

    public function selectService(int $serviceId): void
    {
        if ($serviceId <= 0) {
            return;
        }

        $this->serviceId = $serviceId;
        $service = $this->services()->firstWhere('id', $serviceId);

        if ($service instanceof Service && $service->category === ServiceCategory::Grooming) {
            $this->doctorId = null;
        } else {
            $this->groomerName = null;
        }
    }

    public function setPriority(int $priority): void
    {
        if (WaitingRoomPriority::tryFrom($priority) !== null) {
            $this->priority = $priority;
        }
    }

    public function submit(): void
    {
        $actor = $this->actor();

        if (! $actor->checkPermissionTo(Permission::WaitingRoomCheckIn->value)) {
            $this->failWith('No tienes permiso para registrar ingresos a sala.');

            return;
        }

        $this->resetErrorBag();

        try {
            $entry = app(CheckInPatientAction::class)->execute($actor, new CheckInPatientData(
                patientId: (int) ($this->patientId ?? 0),
                serviceId: (int) ($this->serviceId ?? 0),
                priority: $this->priority,
                doctorId: $this->doctorId,
                groomerName: $this->groomerName,
                notes: $this->notes,
            ));
        } catch (AuthorizationException) {
            $this->failWith('No tienes permiso para registrar ingresos a sala.');

            return;
        } catch (PatientAlreadyInWaitingRoomException) {
            $this->addError('patientId', 'Esta mascota ya tiene una entrada activa en sala de espera.');
            $this->failWith('Esta mascota ya tiene una entrada activa en sala de espera.');

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $mappedField = match ($field) {
                    'patient_id' => 'patientId',
                    'service_id' => 'serviceId',
                    'doctor_id' => 'doctorId',
                    'groomer_name' => 'groomerName',
                    default => $field,
                };
                $this->addError($mappedField, (string) ($messages[0] ?? 'Dato inválido.'));
            }

            $this->failWith(collect($exception->errors())->flatten()->implode(' '));

            return;
        }

        $entry->load('patient');

        $this->reset(['search', 'patientId', 'doctorId', 'groomerName', 'notes']);
        $this->priority = WaitingRoomPriority::Normal->value;

        Notification::make()
            ->success()
            ->title("{$entry->patient->name} ingresó a sala de espera.")
            ->send();

        $this->dispatch('waiting-room-updated');
    }

    /**
     * @return Collection<int, Patient>
     */
    #[Computed]
    public function matchingPatients(): Collection
    {
        $term = trim($this->search);

        $query = Patient::query()
            ->with('owner')
            ->orderBy('name')
            ->limit(6);

        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function (Builder $sub) use ($like): void {
                $sub->where('name', 'ilike', $like)
                    ->orWhereHas('owner', function (Builder $owner) use ($like): void {
                        $owner->where('full_name', 'ilike', $like)
                            ->orWhere('document_id', 'ilike', $like);
                    });
            });
        }

        return $query->get();
    }

    #[Computed]
    public function selectedPatient(): ?Patient
    {
        if ($this->patientId === null || $this->patientId <= 0) {
            return null;
        }

        return Patient::query()->with('owner')->find($this->patientId);
    }

    /**
     * @return Collection<int, Service>
     */
    #[Computed]
    public function services(): Collection
    {
        return app(ActiveServicesQuery::class)->builder()->get();
    }

    #[Computed]
    public function selectedService(): ?Service
    {
        if ($this->serviceId === null || $this->serviceId <= 0) {
            return null;
        }

        return $this->services()->firstWhere('id', $this->serviceId);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function doctors(): Collection
    {
        return app(ActiveDoctorsQuery::class)->builder()->get();
    }

    public function render(): View
    {
        return view('livewire.waiting-room.quick-check-in');
    }

    private function failWith(string $message): void
    {
        Notification::make()
            ->danger()
            ->title($message)
            ->send();
    }

    private function actor(): User
    {
        $actor = auth()->user();

        return $actor instanceof User ? $actor : throw new LogicException('An authenticated user is required.');
    }
}

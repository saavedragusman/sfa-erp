<?php

declare(strict_types=1);

namespace App\Livewire\WaitingRoom;

use App\Actions\WaitingRoom\CallPatientAction;
use App\Actions\WaitingRoom\ReassignWaitingEntryAction;
use App\Actions\WaitingRoom\TransitionWaitingEntryAction;
use App\DTOs\WaitingRoom\ReassignWaitingEntryData;
use App\DTOs\WaitingRoom\TransitionWaitingEntryData;
use App\Enums\Permission;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomStatus;
use App\Exceptions\Domain\DoctorBusyException;
use App\Exceptions\Domain\InvalidStateTransitionException;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Queries\WaitingRoom\ActiveDoctorsQuery;
use App\Queries\WaitingRoom\DoctorQueueQuery;
use App\Queries\WaitingRoom\WaitingRoomBoardQuery;
use App\Settings\ClinicSettings;
use App\Support\WaitingRoom\DoctorEligibility;
use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use LogicException;

/**
 * Sole component allowed to run `wire:poll.5s.visible` in the waiting room (CONSTITUTION.md §7).
 */
class WaitingRoomBoard extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public string $mode = 'board';

    public string $filterAssignee = 'all';

    /** @var array<int, int|string> */
    public array $reassignDoctorIds = [];

    public function mount(string $mode = 'board'): void
    {
        $actor = $this->actor();
        $canViewAll = $actor->checkPermissionTo(Permission::WaitingRoomViewAll->value);
        $canCall = $actor->checkPermissionTo(Permission::WaitingRoomCall->value);

        if ($mode === 'doctor' && $canCall) {
            $this->mode = 'doctor';

            return;
        }

        $this->mode = $canViewAll ? 'board' : 'doctor';
    }

    #[On('waiting-room-updated')]
    public function refreshBoard(): void
    {
        // Trigger a fresh render after a local check-in without waiting for the 5 s poll.
    }

    public function setFilter(string $filter): void
    {
        $this->filterAssignee = $filter;
    }

    public function callEntry(int $entryId): void
    {
        $this->runEntryAction(function () use ($entryId): void {
            $entry = $this->findEntry($entryId);
            app(CallPatientAction::class)->execute($this->actor(), $entry);

            Notification::make()
                ->success()
                ->title("Llamaste a {$entry->patient->name} a consulta.")
                ->send();
        });
    }

    public function startNonClinicalEntry(int $entryId): void
    {
        $this->runEntryAction(function () use ($entryId): void {
            $entry = $this->findEntry($entryId);
            app(TransitionWaitingEntryAction::class)->execute(
                $this->actor(),
                $entry,
                new TransitionWaitingEntryData(WaitingRoomStatus::InConsultation),
            );

            Notification::make()
                ->success()
                ->title("Atención iniciada para {$entry->patient->name}.")
                ->send();
        });
    }

    public function completeEntry(int $entryId): void
    {
        $this->runEntryAction(function () use ($entryId): void {
            $entry = $this->findEntry($entryId);
            app(TransitionWaitingEntryAction::class)->execute(
                $this->actor(),
                $entry,
                new TransitionWaitingEntryData(WaitingRoomStatus::Completed),
            );

            Notification::make()
                ->success()
                ->title("Atención finalizada para {$entry->patient->name}.")
                ->send();
        });
    }

    public function cancelEntry(int $entryId): void
    {
        $this->runEntryAction(function () use ($entryId): void {
            $entry = $this->findEntry($entryId);
            app(TransitionWaitingEntryAction::class)->execute(
                $this->actor(),
                $entry,
                new TransitionWaitingEntryData(WaitingRoomStatus::Cancelled),
            );

            Notification::make()
                ->success()
                ->title("Entrada cancelada para {$entry->patient->name}.")
                ->send();
        });
    }

    public function markNoShow(int $entryId): void
    {
        $this->runEntryAction(function () use ($entryId): void {
            $entry = $this->findEntry($entryId);
            app(TransitionWaitingEntryAction::class)->execute(
                $this->actor(),
                $entry,
                new TransitionWaitingEntryData(WaitingRoomStatus::NoShow),
            );

            Notification::make()
                ->success()
                ->title("{$entry->patient->name} marcado como no asistió.")
                ->send();
        });
    }

    public function reassignEntry(int $entryId): void
    {
        $rawTarget = $this->reassignDoctorIds[$entryId] ?? 0;
        $doctorId = is_numeric($rawTarget) ? (int) $rawTarget : 0;

        if ($doctorId <= 0) {
            Notification::make()
                ->danger()
                ->title('Selecciona un médico activo para reasignar.')
                ->send();

            return;
        }

        $this->runEntryAction(function () use ($entryId, $doctorId): void {
            $entry = $this->findEntry($entryId);
            app(ReassignWaitingEntryAction::class)->execute(
                $this->actor(),
                $entry,
                new ReassignWaitingEntryData($doctorId),
            );

            unset($this->reassignDoctorIds[$entryId]);

            Notification::make()
                ->success()
                ->title("{$entry->patient->name} fue reasignado.")
                ->send();
        });
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function activeDoctors(): Collection
    {
        return app(ActiveDoctorsQuery::class)->builder()->get();
    }

    public function canCallEntry(WaitingRoomEntry $entry): bool
    {
        return Gate::forUser($this->actor())->allows('call', $entry);
    }

    public function canReassignEntry(WaitingRoomEntry $entry): bool
    {
        return $entry->status === WaitingRoomStatus::Waiting
            && $entry->service->category !== ServiceCategory::Grooming
            && Gate::forUser($this->actor())->allows('reassign', $entry);
    }

    public function canManageEntry(WaitingRoomEntry $entry): bool
    {
        return $this->actor()->checkPermissionTo(Permission::WaitingRoomManage->value);
    }

    public function canCompleteEntry(WaitingRoomEntry $entry): bool
    {
        return Gate::forUser($this->actor())->allows('transition', [$entry, WaitingRoomStatus::Completed]);
    }

    public function render(): View
    {
        $actor = $this->actor();
        $timezone = app(ClinicSettings::class)->timezone;

        if ($this->effectiveMode($actor) === 'doctor') {
            $queueQuery = app(DoctorQueueQuery::class);
            $includeOpen = app(DoctorEligibility::class)->isActiveDoctor($actor);

            $currentInConsultation = $queueQuery->currentInConsultationFor($actor);
            $waitingQueue = $queueQuery->waitingFor($actor, includeOpenUrgencies: $includeOpen)->get();
            $completedTodayCount = $queueQuery->completedTodayCountFor($actor, $timezone);

            return view('livewire.waiting-room.waiting-room-board', [
                'effectiveMode' => 'doctor',
                'timezone' => $timezone,
                'currentInConsultation' => $currentInConsultation,
                'waitingQueue' => $waitingQueue,
                'completedTodayCount' => $completedTodayCount,
                'openUrgenciesCount' => $waitingQueue->whereNull('doctor_id')->count(),
            ]);
        }

        $boardQuery = app(WaitingRoomBoardQuery::class);
        [$doctorFilter, $categoryFilter, $onlyOpenUrgencies] = $this->resolvedFilters();

        $active = $boardQuery->activeEntries($doctorFilter, $categoryFilter);

        if ($onlyOpenUrgencies) {
            $active = $active->filter(fn (WaitingRoomEntry $entry): bool => $entry->doctor_id === null && $entry->groomer_name === null);
        }

        $completedToday = $boardQuery->completedToday($timezone, $doctorFilter, $categoryFilter);

        if ($onlyOpenUrgencies) {
            $completedToday = $completedToday->filter(fn (WaitingRoomEntry $entry): bool => $entry->doctor_id === null && $entry->groomer_name === null);
        }

        return view('livewire.waiting-room.waiting-room-board', [
            'effectiveMode' => 'board',
            'timezone' => $timezone,
            'waitingEntries' => $active->where('status', WaitingRoomStatus::Waiting)->values(),
            'inConsultationEntries' => $active->where('status', WaitingRoomStatus::InConsultation)->values(),
            'completedEntries' => $completedToday->values(),
            'counts' => $boardQuery->activeCountsByAssignee(),
        ]);
    }

    private function effectiveMode(User $actor): string
    {
        if ($this->mode === 'doctor' && $actor->checkPermissionTo(Permission::WaitingRoomCall->value)) {
            return 'doctor';
        }

        return $actor->checkPermissionTo(Permission::WaitingRoomViewAll->value) ? 'board' : 'doctor';
    }

    /**
     * @return array{0: int|null, 1: ServiceCategory|null, 2: bool}
     */
    private function resolvedFilters(): array
    {
        if ($this->filterAssignee === 'grooming') {
            return [null, ServiceCategory::Grooming, false];
        }

        if ($this->filterAssignee === 'open_urgencies') {
            return [null, ServiceCategory::Clinical, true];
        }

        if (str_starts_with($this->filterAssignee, 'doctor:')) {
            $rawId = substr($this->filterAssignee, 7);

            if (ctype_digit($rawId) && (int) $rawId > 0) {
                return [(int) $rawId, null, false];
            }
        }

        return [null, null, false];
    }

    private function findEntry(int $entryId): WaitingRoomEntry
    {
        if ($entryId <= 0) {
            throw (new ModelNotFoundException)->setModel(WaitingRoomEntry::class, [$entryId]);
        }

        return WaitingRoomEntry::query()
            ->with(['patient.owner', 'service', 'doctor'])
            ->findOrFail($entryId);
    }

    private function runEntryAction(Closure $callback): void
    {
        try {
            $callback();
        } catch (AuthorizationException) {
            $this->failWith('No tienes permiso para realizar esta acción.');
        } catch (DoctorBusyException) {
            $this->failWith('Ya tienes un paciente en consulta. Finaliza esa atención antes de llamar al siguiente.');
        } catch (InvalidStateTransitionException) {
            $this->failWith('La entrada cambió de estado y ya no admite esa acción.');
        } catch (ValidationException $exception) {
            $this->failWith(collect($exception->errors())->flatten()->implode(' '));
        } catch (ModelNotFoundException) {
            $this->failWith('No encontramos la entrada solicitada en sala de espera.');
        }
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

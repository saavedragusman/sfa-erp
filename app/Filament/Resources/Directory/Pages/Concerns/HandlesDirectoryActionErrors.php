<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Pages\Concerns;

use App\Exceptions\Domain\CannotRemoveOwnerEmailException;
use App\Exceptions\Domain\DuplicateMicrochipException;
use App\Exceptions\Domain\DuplicateOwnerException;
use App\Exceptions\Domain\InvalidDocumentIdException;
use App\Exceptions\Domain\InvalidMicrochipException;
use App\Exceptions\Domain\InvalidOwnerDataException;
use App\Exceptions\Domain\InvalidPatientBirthdateException;
use App\Exceptions\Domain\InvalidPatientDataException;
use App\Exceptions\Domain\InvalidWhatsAppNumberException;
use App\Models\User;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use LogicException;

/**
 * Translates the directory Actions' exceptions into Filament notifications. Static so the resource
 * pages and the quick registration action of the owner list share the same copy (BR-06, BR-07, BR-09).
 */
trait HandlesDirectoryActionErrors
{
    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    protected static function runDirectoryAction(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (AuthorizationException) {
            throw self::failDirectoryWith('No tienes permiso para realizar esta acción.');
        } catch (DuplicateOwnerException|DuplicateMicrochipException) {
            throw self::failDirectoryWith('Ya existe un registro con ese dato.');
        } catch (InvalidDocumentIdException) {
            throw self::failDirectoryWith('La cédula o RIF no es válida. Usa el formato V-12345678, E-12345678 o J-123456789.');
        } catch (InvalidWhatsAppNumberException) {
            throw self::failDirectoryWith('El WhatsApp debe estar en formato internacional, por ejemplo +584141234567.');
        } catch (CannotRemoveOwnerEmailException) {
            throw self::failDirectoryWith('El tutor ya tiene una cuenta: no puedes quitarle el correo.');
        } catch (InvalidOwnerDataException) {
            throw self::failDirectoryWith('Revisa el nombre y el correo del tutor.');
        } catch (InvalidMicrochipException) {
            throw self::failDirectoryWith('El microchip debe tener 15 dígitos numéricos.');
        } catch (InvalidPatientBirthdateException) {
            throw self::failDirectoryWith('La fecha de nacimiento no puede ser futura.');
        } catch (InvalidPatientDataException) {
            throw self::failDirectoryWith('Revisa los datos de la mascota: necesita un nombre y una especie válida.');
        } catch (ModelNotFoundException) {
            throw self::failDirectoryWith('No encontramos el registro que buscabas.');
        }
    }

    protected static function directoryActor(): User
    {
        $actor = auth()->user();

        return $actor instanceof User ? $actor : throw new LogicException('An authenticated user is required.');
    }

    private static function failDirectoryWith(string $message): Halt
    {
        Notification::make()->danger()->title($message)->send();

        return new Halt;
    }
}

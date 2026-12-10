<?php

declare(strict_types=1);

namespace App\Filament\Resources\Catalog\Pages\Concerns;

use App\Exceptions\Domain\InvalidServiceException;
use App\Models\User;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Translates the catalog Actions' exceptions into Filament notifications. Static so the resource
 * pages and the resource table share the same copy.
 */
trait HandlesServiceActionErrors
{
    /**
     * @template TModel of Model
     *
     * @param  Closure(): TModel  $callback
     * @return TModel
     */
    protected static function runServiceAction(Closure $callback): Model
    {
        try {
            return $callback();
        } catch (AuthorizationException) {
            throw self::failServiceWith('No tienes permiso para realizar esta acción.');
        } catch (InvalidServiceException $exception) {
            throw self::failServiceWith(self::serviceMessage($exception));
        }
    }

    protected static function serviceActor(): User
    {
        $actor = auth()->user();

        return $actor instanceof User ? $actor : throw new LogicException('An authenticated user is required.');
    }

    private static function serviceMessage(InvalidServiceException $exception): string
    {
        return match ($exception->reason()) {
            InvalidServiceException::MALFORMED_PRICE, InvalidServiceException::NEGATIVE_PRICE => 'El precio debe ser un número mayor o igual a cero, con un máximo de dos decimales.',
            InvalidServiceException::NON_POSITIVE_DURATION => 'La duración debe ser mayor que cero minutos.',
            InvalidServiceException::DUPLICATE_NAME => 'Ya existe un servicio activo con ese nombre.',
            default => 'Revisa el precio y la duración del servicio.',
        };
    }

    private static function failServiceWith(string $message): Halt
    {
        Notification::make()->danger()->title($message)->send();

        return new Halt;
    }
}

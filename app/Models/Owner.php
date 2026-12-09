<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Owner of the patients (tutor). BR-06.
 *
 * The row may exist without an account: `user_id` stays null until the owner has an email, and only
 * then the `owner` user is provisioned and the set-password link is sent after the commit (BR-08).
 * Deleting the linked user is restricted by the database, so the history never loses its tutor.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $document_id
 * @property string $full_name
 * @property string $whatsapp
 * @property string|null $email
 * @property string|null $address
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'document_id', 'full_name', 'whatsapp', 'email', 'address', 'notes'])]
class Owner extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

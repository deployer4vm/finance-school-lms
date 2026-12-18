<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use VmEngine\Synapse\Traits\WithDeleteToken;
use VmEngine\SynAuth\Database\Factories\PasskeyFactory;

/**
 * A WebAuthn credential registered by a user.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $credential_id base64url (unpadded) credential id
 * @property string $data serialized Webauthn\CredentialRecord (JSON)
 * @property Carbon|null $last_used_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $user
 */
class Passkey extends Model
{
    /** @use HasFactory<PasskeyFactory> */
    use HasFactory;

    use WithDeleteToken;

    /** @var list<string> */
    protected $fillable = ['name', 'credential_id', 'data', 'last_used_at'];

    /** @var list<string> */
    protected $hidden = ['data'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Transport hints stored with the credential (e.g. "internal", "hybrid").
     *
     * @return list<string>
     */
    public function transports(): array
    {
        $record = json_decode($this->data, true);
        $transports = is_array($record) ? ($record['transports'] ?? null) : null;

        return is_array($transports) ? array_values(array_filter($transports, 'is_string')) : [];
    }

    protected static function newFactory(): PasskeyFactory
    {
        return PasskeyFactory::new();
    }
}

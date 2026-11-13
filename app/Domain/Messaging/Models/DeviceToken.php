<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An FCM device token registered by a mobile app. Each user may have several (one per device).
 * Tokens are replaced when the OS refreshes them and removed on sign-out.
 *
 * @property int $id
 * @property int $user_id
 * @property string $platform ios|android
 * @property string $token FCM registration token
 * @property string|null $device_name
 */
class DeviceToken extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'platform',
        'token',
        'device_name',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

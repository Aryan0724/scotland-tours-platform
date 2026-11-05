<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Models;

use App\Domain\Messaging\Enums\MessageChannel;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    use HasFactory, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'key',
        'channel',
        'name',
        'subject',
        'body',
        'is_enabled',
        'send_offset_minutes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'channel' => MessageChannel::class,
            'is_enabled' => 'boolean',
            'send_offset_minutes' => 'integer',
        ];
    }
}

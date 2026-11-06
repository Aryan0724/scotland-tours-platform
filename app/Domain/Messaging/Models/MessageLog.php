<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Models;

use App\Domain\Messaging\Enums\MessageChannel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MessageLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'template_key',
        'channel',
        'recipient',
        'title',
        'document',
        'subject_type',
        'subject_id',
        'status',
        'provider_reference',
        'error',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'channel' => MessageChannel::class,
            'created_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}

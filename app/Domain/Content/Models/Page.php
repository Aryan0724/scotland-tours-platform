<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Content\Enums\PageTemplate;
use App\Domain\Partner\Models\Partner;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes, LogsChanges;

    /** @var list<string> */
    protected $fillable = [
        'template',
        'slug',
        'title',
        'meta_title',
        'meta_description',
        'heading',
        'body',
        'route_id',
        'location_id',
        'partner_id',
        'faqs',
        'is_published',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'template' => PageTemplate::class,
            'faqs' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The first publish date is kept for sitemaps and "last updated" lines.
        static::saving(function (self $page): void {
            if ($page->is_published && $page->published_at === null) {
                $page->published_at = now();
            }
        });
    }

    /** @return BelongsTo<TransferRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(TransferRoute::class, 'route_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}

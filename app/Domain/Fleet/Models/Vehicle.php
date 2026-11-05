<?php

declare(strict_types=1);

namespace App\Domain\Fleet\Models;

use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Support\Audit\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Vehicle extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsChanges, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'vehicle_type_id',
        'make',
        'model',
        'colour',
        'registration',
        'year',
        'passengers',
        'luggage',
        'status',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'year' => 'integer',
            'passengers' => 'integer',
            'luggage' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $vehicle): void {
            $vehicle->registration = strtoupper(preg_replace('/\s+/', ' ', trim($vehicle->registration)) ?? '');
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
    }

    /** @return BelongsTo<VehicleType, $this> */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    /** @return HasOne<Driver, $this> */
    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    /** @return MorphMany<Document, $this> */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function label(): string
    {
        return trim("{$this->make} {$this->model} · {$this->registration}");
    }

    /** @return array<string, ?string> latest expiry per document type label, as Y-m-d */
    public function documentExpiries(): array
    {
        return self::latestExpiries($this->documents);
    }

    /**
     * @param  iterable<Document>  $documents
     * @return array<string, ?string>
     */
    public static function latestExpiries(iterable $documents): array
    {
        $expiries = [];
        foreach ($documents as $doc) {
            $label = $doc->type->getLabel();
            $date = $doc->expires_on?->format('Y-m-d') ?? '9999-12-31';
            if (! isset($expiries[$label]) || $date > $expiries[$label]) {
                $expiries[$label] = $date;
            }
        }

        return $expiries;
    }
}

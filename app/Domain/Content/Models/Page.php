<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Content\Enums\PageType;
use App\Domain\Partner\Models\Partner;
use App\Models\User;
use App\Support\Audit\LogsChanges;
use App\Support\Site\SiteData;
use Datlechin\FilamentMenuBuilder\Contracts\MenuLinkable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RalphJSmit\Laravel\SEO\Schema\BreadcrumbListSchema;
use RalphJSmit\Laravel\SEO\Schema\FaqPageSchema;
use RalphJSmit\Laravel\SEO\SchemaCollection;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Z3d0X\FilamentFabricator\Models\Page as FabricatorPage;

/**
 * A website page built with the page builder. `layout` is the page type, `blocks` the
 * content sections, `parent_id` the section it sits in (and so its URL). Search engine
 * fields live in the related `seo` record (ralphjsmit/laravel-seo).
 */
class Page extends FabricatorPage implements MenuLinkable
{
    use HasSEO, LogsChanges;

    protected $table = 'pages';

    /** @var list<string> */
    protected $fillable = [
        'title', 'slug', 'layout', 'blocks', 'parent_id', 'excerpt', 'hero_image',
        'route_id', 'location_id', 'partner_id', 'is_published', 'published_at',
        'show_in_listings', 'sort_order', 'updated_by',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'is_published' => 'boolean',
            'show_in_listings' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ]);
    }

    protected static function booted(): void
    {
        static::saving(function (self $page): void {
            if ($page->is_published && $page->published_at === null) {
                $page->published_at = now();
            }
            if (auth()->check()) {
                $page->updated_by = auth()->id();
            }
        });
    }

    public function type(): PageType
    {
        return PageType::tryFrom((string) $this->layout) ?? PageType::Standard;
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

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @param Builder<self> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function absoluteUrl(): string
    {
        return url($this->getUrl());
    }

    /** Every FAQ item from the page's FAQ blocks, for the page and its structured data. */
    public function faqs(): array
    {
        $items = [];
        foreach ($this->blocks ?? [] as $block) {
            if (($block['type'] ?? null) === 'faq') {
                foreach ($block['data']['items'] ?? [] as $item) {
                    if (filled($item['question'] ?? null) && filled($item['answer'] ?? null)) {
                        $items[] = ['question' => (string) $item['question'], 'answer' => (string) $item['answer']];
                    }
                }
            }
        }

        return $items;
    }

    /** Breadcrumb trail from the home page down to this page. @return list<self> */
    public function trail(): array
    {
        $trail = [];
        $page = $this;
        $guard = 0;
        while ($page !== null && $guard++ < 10) {
            array_unshift($trail, $page);
            $page = $page->parent;
        }

        return $trail;
    }

    /** SEO tags: the editor's values, falling back to the page's own title, summary and image. */
    public function getDynamicSEOData(): SEOData
    {
        $faqs = $this->faqs();
        $trail = $this->trail();

        $schema = SchemaCollection::make();
        if ($faqs !== []) {
            $schema->addFaqPage(function (FaqPageSchema $faq) use ($faqs): FaqPageSchema {
                foreach ($faqs as $item) {
                    $faq->addQuestion($item['question'], $item['answer']);
                }

                return $faq;
            });
        }
        if ($this->type() !== PageType::Home) {
            $schema->addBreadcrumbs(function (BreadcrumbListSchema $crumbs) use ($trail): BreadcrumbListSchema {
                $parents = collect($trail)
                    ->slice(0, -1)
                    ->mapWithKeys(fn (self $p): array => [$p->title => $p->absoluteUrl()])
                    ->all();

                return $crumbs->prependBreadcrumbs(['Home' => url('/'), ...$parents]);
            });
        }

        // laravel-seo lets these values win over the stored ones, so stored values come first.
        $stored = $this->seo;
        $storedRobots = $stored?->getAttributes()['robots'] ?? null;
        $storedCanonical = $stored?->getAttributes()['canonical_url'] ?? null;
        $image = SiteData::imageUrl($stored?->image) ?: SiteData::imageUrl($this->hero_image);

        return new SEOData(
            title: $stored?->title ?: ($this->type() === PageType::Home ? null : $this->title),
            description: $stored?->description ?: $this->excerpt,
            image: $image,
            url: $this->absoluteUrl(),
            published_time: $this->published_at,
            modified_time: $this->updated_at,
            schema: $schema,
            type: $this->type()->ogType(),
            locale: 'en_GB',
            robots: $storedRobots ?: ($this->slug === 'legal' ? 'noindex, follow' : null),
            canonical_url: $storedCanonical ?: $this->absoluteUrl(),
        );
    }

    public function getMenuTitle(): string
    {
        return $this->title;
    }

    public function getMenuUrl(): string
    {
        return $this->getUrl();
    }
}

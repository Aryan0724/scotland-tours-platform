<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Review;
use App\Http\Controllers\Api\BaseApiController;
use App\Support\Site\RichText;
use App\Support\Site\SiteData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Z3d0X\FilamentFabricator\Services\PageRoutesService;

/** Landing pages, reviews and legal text for the website. Read-only and cacheable. */
final class ContentController extends BaseApiController
{
    /**
     * A page by its path, e.g. "airports/edinburgh-airport", for the apps. The website itself
     * renders pages on the server. Blocks are returned as stored, with fares filled in.
     */
    public function page(string $path): JsonResponse
    {
        $page = app(PageRoutesService::class)->getPageFromUri('/'.trim($path, '/'));
        abort_unless($page instanceof Page && $page->is_published, 404);
        $page->loadMissing(['route', 'location']);

        return response()->json([
            'url' => $page->getUrl(),
            'type' => $page->layout,
            'title' => $page->title,
            'summary' => $page->excerpt,
            'image' => SiteData::imageUrl($page->hero_image),
            'seo' => ['title' => $page->seo?->title ?: $page->title, 'description' => $page->seo?->description ?: $page->excerpt],
            'blocks' => $page->blocks ?? [],
            'faqs' => $page->faqs(),
            'location' => $page->location ? ['id' => $page->location->id, 'name' => $page->location->name, 'meeting_point' => $page->location->meeting_point] : null,
            'route_id' => $page->route_id,
            'fares' => $page->route_id ? array_map(fn (array $r): array => ['label' => $r['label'], 'fares' => $r['fares']], SiteData::fareRows([$page->route_id])) : [],
            'updated_at' => $page->updated_at?->toIso8601String(),
        ])->setPublic()->setMaxAge(300);
    }

    public function pages(): JsonResponse
    {
        return response()->json([
            'pages' => Page::query()->published()->orderBy('title')->get()
                ->map(fn (Page $p): array => ['url' => $p->getUrl(), 'type' => $p->layout, 'title' => $p->title, 'summary' => $p->excerpt, 'updated_at' => $p->updated_at?->toIso8601String()])
                ->all(),
        ])->setPublic()->setMaxAge(300);
    }

    public function reviews(Request $request): JsonResponse
    {
        $reviews = Review::query()->where('is_published', true)->latest('reviewed_on')->latest()
            ->limit(min(50, max(1, $request->integer('limit', 12))))
            ->get(['author_name', 'author_location', 'rating', 'body', 'source', 'reviewed_on']);

        return response()->json([
            'average' => round((float) Review::query()->where('is_published', true)->avg('rating'), 1),
            'count' => Review::query()->where('is_published', true)->count(),
            'reviews' => $reviews,
        ])->setPublic()->setMaxAge(300);
    }

    /** Terms, privacy and cookie policy for the apps, from the website's Legal pages. */
    public function legal(string $document): JsonResponse
    {
        $slug = ['terms' => 'terms', 'privacy' => 'privacy', 'cookies' => 'cookies'][$document] ?? abort(404);
        $page = app(PageRoutesService::class)->getPageFromUri('/legal/'.$slug);
        abort_unless($page instanceof Page && $page->is_published, 404);

        $html = collect($page->blocks ?? [])->where('type', 'rich_text')->map(fn (array $b): string => RichText::render($b['data']['body'] ?? ''))->implode("\n");

        return response()->json(['document' => $document, 'title' => $page->title, 'body' => $html, 'updated_at' => $page->updated_at?->toIso8601String()])
            ->setPublic()->setMaxAge(600);
    }
}

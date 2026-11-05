<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Review;
use App\Domain\Pricing\Engine\Money;
use App\Http\Controllers\Controller;
use App\Settings\LegalSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Landing pages, reviews and legal text for the website. Read-only and cacheable. */
final class ContentController extends Controller
{
    public function page(string $slug): JsonResponse
    {
        $page = Page::query()->where('slug', $slug)->where('is_published', true)->with(['route', 'location'])->firstOrFail();

        $fares = $page->route_id
            ? RouteFare::query()->where('route_id', $page->route_id)->with('vehicleType')->get()
                ->sortBy(fn (RouteFare $f): int => $f->one_way_pence)
                ->map(fn (RouteFare $f): array => ['vehicle_type' => $f->vehicleType?->name, 'from' => Money::pence($f->one_way_pence)->format(), 'pence' => $f->one_way_pence])
                ->values()->all()
            : [];

        return response()->json([
            'slug' => $page->slug,
            'template' => $page->template->value,
            'title' => $page->title,
            'meta' => ['title' => $page->meta_title ?: $page->title, 'description' => $page->meta_description],
            'heading' => $page->heading,
            'body' => $page->body,
            'faqs' => $page->faqs ?? [],
            'location' => $page->location ? ['id' => $page->location->id, 'name' => $page->location->name, 'meeting_point' => $page->location->meeting_point] : null,
            'route_id' => $page->route_id,
            'fares_from' => $fares,
            'updated_at' => $page->updated_at?->toIso8601String(),
        ])->setPublic()->setMaxAge(300);
    }

    public function pages(): JsonResponse
    {
        return response()->json([
            'pages' => Page::query()->where('is_published', true)->orderBy('title')->get(['slug', 'template', 'title', 'updated_at']),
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

    public function legal(string $document, LegalSettings $legal): JsonResponse
    {
        $body = match ($document) {
            'terms' => $legal->terms,
            'privacy' => $legal->privacy_policy,
            'cookies' => $legal->cookie_policy,
            default => abort(404),
        };

        return response()->json(['document' => $document, 'body' => $body])->setPublic()->setMaxAge(600);
    }
}

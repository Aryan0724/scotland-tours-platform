<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Content\Models\Page;
use App\Support\Auth\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Z3d0X\FilamentFabricator\Services\PageRoutesService;

/**
 * Website pages are public only once published. Staff who can manage content may open a
 * draft to preview it; the response then tells search engines not to index it.
 */
final class EnsurePageIsPublished
{
    public function __construct(private PageRoutesService $routes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->route('filamentFabricatorPage') ?? $this->routes->getPageFromUri('/');

        if (! $page instanceof Page) {
            abort(404);
        }

        $draft = ! $page->is_published || $this->hasUnpublishedParent($page);
        if ($draft && ! $request->user()?->can(Permission::ContentManage)) {
            abort(404);
        }

        $response = $next($request);

        if ($draft) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function hasUnpublishedParent(Page $page): bool
    {
        $guard = 0;
        while (($page = $page->parent) !== null && $guard++ < 10) {
            if (! $page->is_published) {
                return true;
            }
        }

        return false;
    }
}

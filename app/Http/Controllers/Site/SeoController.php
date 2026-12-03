<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Models\Page;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * sitemap.xml lists every published page (spatie/laravel-sitemap). It is rebuilt whenever a
 * page changes, which is what "the sitemap updates automatically" in the guide means.
 */
final class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::rememberForever('site:sitemap:v'.Cache::get('site:content-version', 1), function (): string {
            $sitemap = Sitemap::create()
                ->add(Url::create(route('site.book'))->setPriority(0.9)->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY))
                ->add(Url::create(route('site.enquiry'))->setPriority(0.8)->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));

            Page::query()->published()->with('parent')->orderBy('id')->each(function (Page $page) use ($sitemap): void {
                if (str_contains((string) $page->seo?->robots, 'noindex')) {
                    return;
                }
                $isHome = $page->getUrl() === '/' || empty($page->getUrl());
                $sitemap->add(Url::create($page->absoluteUrl())
                    ->setLastModificationDate($page->updated_at ?? now())
                    ->setChangeFrequency($isHome ? Url::CHANGE_FREQUENCY_DAILY : ($page->parent_id ? Url::CHANGE_FREQUENCY_MONTHLY : Url::CHANGE_FREQUENCY_WEEKLY))
                    ->setPriority($isHome ? 1.0 : ($page->parent_id ? 0.7 : 0.85)));
            });

            return $sitemap->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /account',
                'Disallow: /api/',
                'Disallow: /manage',
                'Disallow: /booking-confirmed',
                'Disallow: /broadcasting/',
                'Disallow: /swagger',
                'Disallow: /up',
                '',
                'Sitemap: '.route('sitemap'),
            ]
            : ['User-agent: *', 'Disallow: /']; // keep staging sites out of search results

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}

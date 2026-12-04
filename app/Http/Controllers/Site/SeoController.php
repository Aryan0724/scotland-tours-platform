<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Enums\PageType;
use App\Domain\Content\Models\Page;
use App\Http\Controllers\Controller;
use App\Support\Site\SiteData;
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
        $originHash = md5(request()->getSchemeAndHttpHost());
        $xml = Cache::rememberForever('site:sitemap:v'.Cache::get('site:content-version', 1).':'.$originHash, function (): string {
            $sitemap = Sitemap::create()
                ->add(Url::create(route('site.book'))->setPriority(0.9)->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY))
                ->add(Url::create(route('site.enquiry'))->setPriority(0.75)->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));

            Page::query()->published()->with(['parent', 'seo'])->orderBy('id')->each(function (Page $page) use ($sitemap): void {
                $robots = (string) ($page->seo?->getAttributes()['robots'] ?? '');
                if ($page->slug === 'legal' || str_contains($robots, 'noindex')) {
                    return;
                }

                $isHome = $page->type() === PageType::Home || $page->getUrl() === '/' || empty($page->getUrl());
                $isLegalDoc = $page->parent?->slug === 'legal';
                $isCoreLanding = in_array($page->type(), [PageType::Airport, PageType::Route, PageType::Tour, PageType::Service], true);

                [$priority, $freq] = match (true) {
                    $isHome => [1.0, Url::CHANGE_FREQUENCY_DAILY],
                    $isLegalDoc => [0.3, Url::CHANGE_FREQUENCY_YEARLY],
                    $page->type() === PageType::Section => [0.85, Url::CHANGE_FREQUENCY_WEEKLY],
                    $isCoreLanding => [0.8, Url::CHANGE_FREQUENCY_WEEKLY],
                    default => [0.7, Url::CHANGE_FREQUENCY_MONTHLY],
                };

                $tag = Url::create($page->absoluteUrl())
                    ->setLastModificationDate($page->updated_at ?? now())
                    ->setChangeFrequency($freq)
                    ->setPriority($priority);

                if ($heroUrl = SiteData::imageUrl($page->hero_image)) {
                    $tag->addImage($heroUrl, $page->title);
                }

                $sitemap->add($tag);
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

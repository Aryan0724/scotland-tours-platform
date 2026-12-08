<?php

declare(strict_types=1);

use App\Domain\Content\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Updates misplaced gallery and airport images on already-seeded CMS pages without
 * overwriting unrelated edits made in the admin panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages') || Page::query()->doesntExist()) {
            return;
        }

        $this->updatePageBlocks('about', function (array $blocks): array {
            foreach ($blocks as &$block) {
                if (($block['type'] ?? null) !== 'gallery' || ! is_array($block['data']['items'] ?? null)) {
                    continue;
                }

                foreach ($block['data']['items'] as &$item) {
                    if (($item['title'] ?? null) === 'First Class Terminal Arrival' && ($item['image_url'] ?? null) === 'images/editorial/chauffeur-pickup.png') {
                        $item['image_url'] = 'images/landing/gallery-aviation.jpg';
                    }
                }
            }

            return $blocks;
        });

        $this->updatePageBlocks('tours', function (array $blocks): array {
            foreach ($blocks as &$block) {
                if (($block['type'] ?? null) !== 'gallery' || ! is_array($block['data']['items'] ?? null)) {
                    continue;
                }

                foreach ($block['data']['items'] as &$item) {
                    if (($item['title'] ?? null) === 'Speyside Single Malt Circuit' && ($item['image_url'] ?? null) === 'images/editorial/heritage-hq.png') {
                        $item['image_url'] = 'images/landing/tour-speyside.jpg';
                    }
                    if (($item['title'] ?? null) === 'Edinburgh New Town Headquarters' && ($item['image_url'] ?? null) === 'images/editorial/chauffeur-pickup.png') {
                        $item['image_url'] = 'images/editorial/heritage-hq.png';
                    }
                }
            }

            return $blocks;
        });

        $this->updatePageBlocks('glasgow-airport', function (array $blocks): array {
            foreach ($blocks as &$block) {
                if (($block['type'] ?? null) === 'image_text' && ($block['data']['heading'] ?? null) === 'Where Your Chauffeur Meets You Inside GLA' && ($block['data']['image'] ?? null) === 'images/editorial/chauffeur-pickup.png') {
                    $block['data']['image'] = 'images/editorial/glasgow-terminal.png';
                }
            }

            return $blocks;
        });

        Cache::add('site:content-version', 1);
        Cache::increment('site:content-version');
    }

    public function down(): void
    {
        // Content adjustments remain; re-seeding or editing in Filament controls page blocks.
    }

    /** @param  callable(array<int, array<string, mixed>>): array<int, array<string, mixed>>  $mutator */
    private function updatePageBlocks(string $slug, callable $mutator): void
    {
        $page = Page::query()->where('slug', $slug)->first();
        if ($page === null || ! is_array($page->blocks)) {
            return;
        }

        $updated = $mutator($page->blocks);
        if ($updated !== $page->blocks) {
            $page->blocks = $updated;
            $page->saveQuietly();
        }
    }
};

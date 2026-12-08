<?php

declare(strict_types=1);

use App\Domain\Content\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Updates service page editorial images (Point-to-Point Door-to-Door and Weddings) on
 * already-seeded CMS pages without overwriting unrelated admin edits.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages') || Page::query()->doesntExist()) {
            return;
        }

        $p2p = Page::query()->where('slug', 'point-to-point')->first();
        if ($p2p !== null) {
            $changed = false;
            if ($p2p->hero_image === 'images/editorial/chauffeur-pickup.png') {
                $p2p->hero_image = 'images/editorial/door-to-door.jpg';
                $changed = true;
            }
            if (is_array($p2p->blocks)) {
                $blocks = $p2p->blocks;
                foreach ($blocks as &$block) {
                    if (in_array($block['type'] ?? null, ['hero', 'image_text'], true) && ($block['data']['image'] ?? null) === 'images/editorial/chauffeur-pickup.png') {
                        $block['data']['image'] = 'images/editorial/door-to-door.jpg';
                        $changed = true;
                    }
                }
                $p2p->blocks = $blocks;
            }
            if ($changed) {
                $p2p->saveQuietly();
            }
        }

        $weddings = Page::query()->where('slug', 'weddings-and-events')->first();
        if ($weddings !== null && is_array($weddings->blocks)) {
            $blocks = $weddings->blocks;
            $changed = false;
            foreach ($blocks as &$block) {
                if (($block['type'] ?? null) === 'image_text' && ($block['data']['heading'] ?? null) === 'Your Wedding Day, Coordinated to the Second' && ($block['data']['image'] ?? null) === 'images/editorial/baronial-wedding.png') {
                    $block['data']['image'] = 'images/landing/occasion-wedding.jpg';
                    $changed = true;
                }
            }
            if ($changed) {
                $weddings->blocks = $blocks;
                $weddings->saveQuietly();
            }
        }

        Cache::add('site:content-version', 1);
        Cache::increment('site:content-version');
    }

    public function down(): void
    {
        // Content adjustments remain; re-seeding or editing in Filament controls page blocks.
    }
};

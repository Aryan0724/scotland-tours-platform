<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Infrastructure;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * A version counter for the cached rate catalogue. Bumping it makes every server
 * rebuild the catalogue on the next quote, so price changes take effect immediately.
 */
final readonly class PricingCache
{
    private const KEY = 'pricing:catalogue:version';

    public function __construct(private Cache $cache)
    {
    }

    public function version(): int
    {
        return (int) $this->cache->get(self::KEY, 1);
    }

    public function bump(): void
    {
        if (! $this->cache->has(self::KEY)) {
            $this->cache->forever(self::KEY, 1);
        }

        $this->cache->increment(self::KEY);
    }
}

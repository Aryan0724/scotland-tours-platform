<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Infrastructure;

use App\Domain\Pricing\Engine\DistanceCalculator;
use App\Domain\Pricing\Engine\HaversineDistanceCalculator;
use App\Domain\Pricing\Engine\Place;
use App\Domain\Pricing\Engine\Rules\Leg;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Road distance and drive time from the Google Routes API (computeRoutes).
 * Results are cached per pair of points, rounded to about 100 m, for a week.
 * If Google is unavailable, falls back to a straight-line estimate and logs it.
 */
final readonly class GoogleRoutesDistanceCalculator implements DistanceCalculator
{
    private const ENDPOINT = 'https://routes.googleapis.com/directions/v2:computeRoutes';

    public function __construct(
        private Http $http,
        private Cache $cache,
        private LoggerInterface $logger,
        private ?string $apiKey,
        private HaversineDistanceCalculator $fallback = new HaversineDistanceCalculator(),
    ) {
    }

    public function between(Place $from, Place $to, \DateTimeImmutable $departAt): ?Leg
    {
        if (! $from->hasCoordinates() || ! $to->hasCoordinates()) {
            return null;
        }

        if ($this->apiKey === null || $this->apiKey === '') {
            return $this->fallback->between($from, $to, $departAt);
        }

        $key = sprintf('routes:%.3f,%.3f:%.3f,%.3f', $from->latitude, $from->longitude, $to->latitude, $to->longitude);

        /** @var array{miles: float, minutes: int}|null $cached */
        $cached = $this->cache->get($key);
        if ($cached !== null) {
            return new Leg($cached['miles'], $cached['minutes']);
        }

        try {
            $response = $this->http
                ->timeout(5)
                ->withHeaders([
                    'X-Goog-Api-Key' => $this->apiKey,
                    'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration',
                ])
                ->post(self::ENDPOINT, [
                    'origin' => ['location' => ['latLng' => ['latitude' => $from->latitude, 'longitude' => $from->longitude]]],
                    'destination' => ['location' => ['latLng' => ['latitude' => $to->latitude, 'longitude' => $to->longitude]]],
                    'travelMode' => 'DRIVE',
                    'units' => 'IMPERIAL',
                    'regionCode' => 'GB',
                ])
                ->throw();

            $route = $response->json('routes.0');
            if (! is_array($route) || ! isset($route['distanceMeters'])) {
                return $this->fallback->between($from, $to, $departAt);
            }

            $miles = round(((int) $route['distanceMeters']) / 1609.344, 1);
            $minutes = (int) ceil(((int) rtrim((string) ($route['duration'] ?? '0s'), 's')) / 60);

            $this->cache->put($key, ['miles' => $miles, 'minutes' => $minutes], now()->addWeek());

            return new Leg($miles, $minutes);
        } catch (Throwable $exception) {
            $this->logger->warning('Google Routes lookup failed; using straight-line estimate.', ['error' => $exception->getMessage()]);

            return $this->fallback->between($from, $to, $departAt);
        }
    }
}

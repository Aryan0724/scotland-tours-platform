<?php

declare(strict_types=1);

namespace App\Domain\Auth\Support;

use libphonenumber\PhoneNumberUtil;
use Locale;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

/** Phone numbers are stored in E.164 (+447700900201); the form asks for a country and a number. */
final class Phone
{
    /** "GB" + "07700 900201" → "+447700900201", or null if it isn't a valid number. */
    public static function toE164(?string $number, ?string $country): ?string
    {
        if (blank($number)) {
            return null;
        }

        try {
            $phone = new PhoneNumber((string) $number, $country ? strtoupper($country) : null);

            return $phone->isValid() ? $phone->formatE164() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Every country with its dialling code, for the country picker. UK first, then by name.
     *
     * @return list<array{code: string, name: string, dial: string}>
     */
    public static function countries(): array
    {
        static $list = null;
        if ($list !== null) {
            return $list;
        }

        $util = PhoneNumberUtil::getInstance();
        $list = [];
        foreach ($util->getSupportedRegions() as $region) {
            $name = class_exists(Locale::class) ? Locale::getDisplayRegion('-'.$region, 'en') : $region;
            $list[] = ['code' => $region, 'name' => $name ?: $region, 'dial' => '+'.$util->getCountryCodeForRegion($region)];
        }
        usort($list, fn (array $a, array $b): int => [$a['code'] !== 'GB', $a['name']] <=> [$b['code'] !== 'GB', $b['name']]);

        return $list;
    }
}

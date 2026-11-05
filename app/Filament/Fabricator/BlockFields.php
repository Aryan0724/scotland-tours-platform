<?php

declare(strict_types=1);

namespace App\Filament\Fabricator;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/** Fields several content blocks share: a picture with its fallback, and a button. */
final class BlockFields
{
    public const SCENES = [
        'hero' => 'Highland road', 'loch' => 'Loch and castle', 'glen' => 'Glen', 'coast' => 'Coast and links',
        'estate' => 'Country estate', 'city' => 'City street', 'car1' => 'Saloon', 'car2' => 'People carrier', 'drivers' => 'Chauffeurs',
    ];

    public const ICONS = [
        'fare' => 'Price', 'plane' => 'Flight', 'greet' => 'Name board', 'shield' => 'Licensed', 'clock' => 'Time',
        'pin' => 'Place', 'people' => 'People', 'car' => 'Car', 'card' => 'Payment', 'bag' => 'Luggage', 'check' => 'Tick',
    ];

    /** @return list<\Filament\Schemas\Components\Component> */
    public static function picture(string $prefix = ''): array
    {
        return [
            FileUpload::make($prefix.'image')->label('Photo')->image()->disk('public')->directory('pages')->imageEditor()->maxSize(4096)
                ->helperText('Landscape, at least 1600 pixels wide. Your own photos work best.'),
            Grid::make(2)->schema([
                Select::make($prefix.'scene')->label('Illustration if there is no photo')->options(self::SCENES)->default('hero'),
                TextInput::make($prefix.'caption')->label('Caption on the picture')->maxLength(80),
            ]),
        ];
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    public static function button(string $prefix = 'button', string $defaultLabel = 'Book now'): array
    {
        return [
            Grid::make(2)->schema([
                TextInput::make("{$prefix}_label")->label('Button text')->default($defaultLabel)->maxLength(40),
                TextInput::make("{$prefix}_url")->label('Button link')->placeholder('/book or https://...')->maxLength(255),
            ]),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Domain\Content\Models\Page;
use App\Filament\Support\NavigationGroup;
use App\Settings\BusinessSettings;
use Datlechin\FilamentMenuBuilder\FilamentMenuBuilderPlugin;
use Datlechin\FilamentMenuBuilder\ItemTypes\LinkItemType;
use Datlechin\FilamentMenuBuilder\ItemTypes\ModelItemType;
use Datlechin\FilamentMenuBuilder\ItemTypes\RouteItemType;
use Datlechin\FilamentMenuBuilder\ItemTypes\TextItemType;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Throwable;
use Z3d0X\FilamentFabricator\FilamentFabricatorPlugin;

/**
 * The staff admin panel at /admin. Each staff member only sees the sections their role
 * allows (policies and permissions decide navigation and actions).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
            ->brandName('Scotland Tours')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.6rem')
            ->favicon(function (): string {
                try {
                    $path = app(BusinessSettings::class)->favicon_path;
                    if (filled($path)) {
                        $fullPath = storage_path('app/public/'.$path);
                        $version = is_file($fullPath) ? '?v='.filemtime($fullPath) : '';

                        return asset('storage/'.$path).$version;
                    }
                } catch (Throwable) {
                    // Settings may not be migrated yet.
                }

                $defaultPath = public_path('images/favicon.png');
                $version = is_file($defaultPath) ? '?v='.filemtime($defaultPath) : '';

                return asset('images/favicon.png').$version;
            })
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.admin-theme')
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.sidebar-footer')
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn () => view('filament.login-intro')
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => view('filament.login-footer')
            )
            ->colors([
                'primary' => [
                    50 => 'oklch(0.97 0.02 165)',
                    100 => 'oklch(0.93 0.04 165)',
                    200 => 'oklch(0.86 0.07 165)',
                    300 => 'oklch(0.76 0.09 165)',
                    400 => 'oklch(0.62 0.10 165)',
                    500 => 'oklch(0.50 0.09 165)',
                    600 => 'oklch(0.42 0.08 165)', // close to the website's pine green
                    700 => 'oklch(0.36 0.07 165)',
                    800 => 'oklch(0.30 0.06 165)',
                    900 => 'oklch(0.25 0.05 165)',
                    950 => 'oklch(0.18 0.04 165)',
                ],
                'gray' => Color::Slate,
            ])
            ->font('Hanken Grotesk')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->unsavedChangesAlerts()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups(array_map(static fn (NavigationGroup $g): string => $g->getLabel(), NavigationGroup::cases()))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->plugins([
                // Website pages built from blocks, with preview (z3d0x/filament-fabricator).
                FilamentFabricatorPlugin::make(),
                // Header and footer menus (datlechin/filament-menu-builder).
                FilamentMenuBuilderPlugin::make()
                    ->navigationGroup(NavigationGroup::Website->getLabel())
                    ->navigationLabel('Menus')
                    ->navigationSort(4)
                    ->addLocations([
                        'header' => 'Header',
                        'footer_services' => 'Footer: services',
                        'footer_company' => 'Footer: company',
                        'footer_legal' => 'Footer: legal',
                    ])
                    ->maxDepth(2)
                    ->itemTypes([
                        ModelItemType::make(Page::class)->titleAttribute('title')
                            ->modifyQueryUsing(fn (Builder $query) => $query->where('is_published', true)),
                        RouteItemType::make()->routes([
                            'site.book' => 'Book a car',
                            'site.manage' => 'Manage my booking',
                            'site.enquiry' => 'Get a quote',
                            'site.account' => 'My account',
                        ]),
                        LinkItemType::make(),
                        TextItemType::make(),
                    ]),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                class_exists(PreventRequestForgery::class) ? PreventRequestForgery::class : VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

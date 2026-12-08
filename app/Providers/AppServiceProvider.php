<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Booking\Events\BookingCompleted;
use App\Domain\Booking\Events\BookingStatusChanged;
use App\Domain\Booking\Events\DriverAssigned;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\RouteFare;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Catalog\Models\VehicleRate;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Catalog\Models\Zone;
use App\Domain\Content\Models\Banner;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Review;
use App\Domain\Crm\Models\Lead;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Actions\RecordDriverEarning;
use App\Domain\Fleet\Models\Document;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Helpdesk\Actions\OpenTripThread;
use App\Domain\Helpdesk\Enums\ThreadKind;
use App\Domain\Helpdesk\Models\ChatThread;
use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Rules\TripChatWindow;
use App\Domain\Messaging\Listeners\BookingMessages;
use App\Domain\Messaging\Listeners\LogMailNotifications;
use App\Domain\Messaging\Models\MessageTemplate;
use App\Domain\Messaging\Sms\SmsManager;
use App\Domain\Messaging\Support\MailConfigurator;
use App\Domain\Partner\Models\Partner;
use App\Domain\Partner\Models\PartnerCommissionRule;
use App\Domain\Partner\Models\PartnerRouteFare;
use App\Domain\Partner\Models\PartnerStatement;
use App\Domain\Payments\Actions\RecordDriverCollection;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Gateways\FakeGateway;
use App\Domain\Payments\Gateways\StripeGateway;
use App\Domain\Payments\Models\Payment;
use App\Domain\Pricing\Engine\DistanceCalculator;
use App\Domain\Pricing\Engine\PricingEngine;
use App\Domain\Pricing\Engine\RateBook;
use App\Domain\Pricing\Infrastructure\EloquentRateBook;
use App\Domain\Pricing\Infrastructure\GoogleRoutesDistanceCalculator;
use App\Domain\Pricing\Infrastructure\PricingCache;
use App\Domain\Pricing\Models\Extra;
use App\Domain\Pricing\Models\PromoCode;
use App\Domain\Pricing\Models\Surcharge;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\BookingPolicy;
use App\Policies\ChatThreadPolicy;
use App\Policies\ContentPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\DriverPolicy;
use App\Policies\LeadPolicy;
use App\Policies\MessageTemplatePolicy;
use App\Policies\PartnerPolicy;
use App\Policies\PartnerStatementPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PricingRecordPolicy;
use App\Policies\PromoCodePolicy;
use App\Policies\QuotationPolicy;
use App\Policies\RolePolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehiclePolicy;
use App\Support\Auth\Permission;
use App\Support\Auth\Role;
use Bavix\Wallet\Models\Wallet as WalletModel;
use Elegantly\Invoices\Models\Invoice;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Role as SpatieRole;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PricingCache::class);
        $this->app->singleton(SmsManager::class); // provider is read from settings on each send
        $this->app->bind(TripChatWindow::class, static fn (): TripChatWindow => new TripChatWindow((int) config('scotland.helpdesk.trip_chat_hours_after_completion')));
        $this->app->scoped(RateBook::class, EloquentRateBook::class);
        $this->app->singleton(DistanceCalculator::class, fn ($app): DistanceCalculator => new GoogleRoutesDistanceCalculator(
            $app->make(HttpFactory::class),
            $app['cache.store'],
            $app['log'],
            config('scotland.maps.google_api_key'),
        ));
        $this->app->scoped(PricingEngine::class, fn ($app): PricingEngine => new PricingEngine($app->make(RateBook::class), $app->make(DistanceCalculator::class)));

        $this->app->singleton(PaymentGateway::class, function ($app): PaymentGateway {
            if (config('scotland.payments.gateway') === 'stripe') {
                return new StripeGateway(
                    new StripeClient((string) config('scotland.payments.stripe_secret')),
                    $app['log'],
                    (string) config('scotland.payments.stripe_webhook_secret'),
                    (string) config('scotland.payments.success_url'),
                );
            }

            if ($app->isProduction()) {
                throw new RuntimeException('PAYMENT_GATEWAY must be "stripe" in production.');
            }

            return new FakeGateway;
        });
    }

    public function boot(): void
    {
        // Email provider and keys come from Settings › Email and SMS providers.
        if (! $this->app->runningUnitTests()) {
            $this->app->make(MailConfigurator::class)->apply();
            Queue::before(fn () => $this->app->make(MailConfigurator::class)->apply(refresh: true));
        }

        // Development safety nets: catch N+1 queries, silently discarded attributes and typos.
        Model::shouldBeStrict(! $this->app->isProduction());
        // Only our own models: package models (invoices, wallet) load relations their own way.
        Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
            if (str_starts_with($model::class, 'App\\')) {
                throw new LazyLoadingViolationException($model, $relation);
            }
        });
        // Same for attributes a mass assignment would drop: musonza/chat fills its participation
        // rows with keys it does not list as fillable and relies on the relation to set them.
        Model::handleDiscardedAttributeViolationUsing(static function (Model $model, array $keys): void {
            if (str_starts_with($model::class, 'App\\')) {
                throw new MassAssignmentException(sprintf('Add fillable property [%s] to allow mass assignment on [%s].', implode(', ', $keys), $model::class));
            }
        });

        // Stable morph names in the database instead of class names.
        Relation::enforceMorphMap([
            'user' => User::class,
            'driver' => Driver::class,
            'vehicle' => Vehicle::class,
            'customer' => Customer::class,
            'booking' => Booking::class,
            'partner' => Partner::class,
            'lead' => Lead::class,
            'document' => Document::class,
            'transfer_route' => TransferRoute::class,
            'route_fare' => RouteFare::class,
            'vehicle_rate' => VehicleRate::class,
            'vehicle_type' => VehicleType::class,
            'zone' => Zone::class,
            'location' => Location::class,
            'surcharge' => Surcharge::class,
            'extra' => Extra::class,
            'promo_code' => PromoCode::class,
            'partner_route_fare' => PartnerRouteFare::class,
            'partner_commission_rule' => PartnerCommissionRule::class,
            'partner_statement' => PartnerStatement::class,
            'payment' => Payment::class,
            'quotation' => Quotation::class,
            'message_template' => MessageTemplate::class,
            'page' => Page::class,
            'invoice' => Invoice::class,
            'wallet' => WalletModel::class,
            'chat_thread' => ChatThread::class,
            'ticket' => Ticket::class,
        ]);

        // Factories live in database/factories with the model's short name.
        Factory::guessFactoryNamesUsing(static fn (string $model): string => 'Database\\Factories\\'.class_basename($model).'Factory');

        $this->registerAuthorization();
        $this->registerEvents();
        $this->registerRateLimits();
    }

    private function registerAuthorization(): void
    {
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Driver::class, DriverPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Partner::class, PartnerPolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        foreach ([TransferRoute::class, RouteFare::class, VehicleRate::class, VehicleType::class, Location::class, Zone::class, Surcharge::class, Extra::class] as $model) {
            Gate::policy($model, PricingRecordPolicy::class);
        }
        Gate::policy(PromoCode::class, PromoCodePolicy::class);
        Gate::policy(PartnerStatement::class, PartnerStatementPolicy::class);
        Gate::policy(MessageTemplate::class, MessageTemplatePolicy::class);
        Gate::policy(Page::class, ContentPolicy::class);
        Gate::policy(Review::class, ContentPolicy::class);
        Gate::policy(Banner::class, ContentPolicy::class);
        Gate::policy(SpatieRole::class, RolePolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(Quotation::class, QuotationPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(ChatThread::class, ChatThreadPolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);

        // Super Admin can do everything, including permissions added later.
        // Hard rules still apply to them: nothing is force-deleted, and staff accounts are
        // switched off rather than deleted so the activity log keeps its history.
        Gate::before(static function (User $user, string $ability, array $arguments): ?bool {
            if (! $user->is_active || ! $user->hasRole(Role::SuperAdmin->value)) {
                return null;
            }

            // Hard rules the policy decides even for a Super Admin: nothing is force-deleted, staff
            // accounts are never deleted, and nobody can switch off their own account.
            if ($ability === 'forceDelete' || (in_array($ability, ['delete', 'deactivate'], true) && ($arguments[0] ?? null) instanceof User)) {
                return null;
            }

            // A question about a particular record ("assign a driver to this booking") also depends
            // on the record's state: no driver for a cancelled booking, no refund when nothing was
            // paid. Let the policy answer; its permission checks pass for a Super Admin anyway.
            $subject = $arguments[0] ?? null;
            if ($subject instanceof Model && method_exists(Gate::getPolicyFor($subject) ?? new \stdClass, $ability)) {
                return null;
            }

            return true;
        });

        // Simple permission gates used by settings pages, reports and exports.
        foreach ([Permission::SettingsManage, Permission::ReportsFinancial, Permission::ReportsOperational, Permission::DataExport, Permission::ActivityLogView, Permission::PricingManage, Permission::PricingView, Permission::ContentManage, Permission::MessagingManage, Permission::StaffManage] as $permission) {
            Gate::define($permission, static fn (User $user): bool => $user->is_active && $user->hasPermissionTo($permission));
        }

        Gate::define('viewApiDocs', static fn (User $user): bool => $user->is_active && $user->isStaff());
    }

    private function registerEvents(): void
    {
        Event::subscribe(BookingMessages::class);

        // A completed trip: for pay-the-driver trips the fare counts as paid (and the cash comes
        // off the driver's balance); the driver's pay for the trip goes on their ledger for approval.
        Event::listen(BookingCompleted::class, static function (BookingCompleted $event): void {
            app(RecordDriverCollection::class)->handle($event->booking);
            app(RecordDriverEarning::class)->handle($event->booking);
        });

        // A trip chat follows the booking's driver: when the driver changes or is taken off the
        // job, the chat's participants change too.
        $syncTripChat = static function (DriverAssigned|BookingStatusChanged $event): void {
            if (ChatThread::query()->where('kind', ThreadKind::Trip)->where('booking_id', $event->booking->id)->exists()) {
                app(OpenTripThread::class)->handle($event->booking);
            }
        };
        Event::listen(DriverAssigned::class, $syncTripChat);
        Event::listen(BookingStatusChanged::class, $syncTripChat);

        // Customer emails about a booking or quotation go in the message log, like SMS.
        Event::listen(NotificationSent::class, [LogMailNotifications::class, 'sent']);
        Event::listen(NotificationFailed::class, [LogMailNotifications::class, 'failed']);

        // Any change to a pricing record or vehicle image refreshes the cached catalogue and website fleet images.
        foreach ([TransferRoute::class, RouteFare::class, VehicleRate::class, VehicleType::class, Vehicle::class, Surcharge::class, Extra::class, Location::class, Zone::class] as $model) {
            $model::saved(static fn () => app(PricingCache::class)->bump());
            $model::deleted(static fn () => app(PricingCache::class)->bump());
        }

        $bumpOnVehicleMedia = static function (Media $media): void {
            if (in_array($media->model_type, ['vehicle', Vehicle::class], true)) {
                app(PricingCache::class)->bump();
            }
        };
        Media::saved($bumpOnVehicleMedia);
        Media::deleted($bumpOnVehicleMedia);

        // Logins and failed login attempts go to the activity log (admin guide section 15).
        Event::listen(Login::class, static function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->saveQuietly();
                activity('security')->causedBy($event->user)->withProperties(['ip' => request()->ip()])->log('Signed in');
            }
        });

        Event::listen(Failed::class, static function (Failed $event): void {
            activity('security')->withProperties(['email' => $event->credentials['email'] ?? null, 'ip' => request()->ip()])->log('Failed sign-in attempt');
        });
    }

    private function registerRateLimits(): void
    {
        RateLimiter::for('quotes', static fn (Request $request) => Limit::perMinute(config('scotland.api.quote_rate_limit_per_minute'))->by($request->ip()));
        RateLimiter::for('bookings', static fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('auth', static fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(10)->by('email:'.strtolower((string) $request->input('email'))),
        ]);
        RateLimiter::for('lookups', static fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('driver', static fn (Request $request) => Limit::perMinute(120)->by((string) $request->user()?->id));
        // Chats and tickets: by account when signed in, otherwise by address (guests with a manage token).
        RateLimiter::for('helpdesk', static fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id !== null ? 'user:'.$request->user()->id : 'ip:'.$request->ip()));
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Auth;

/**
 * Every permission the platform checks. Names are stable strings stored in the
 * permissions table; the constants keep them typo-proof in code.
 */
final class Permission
{
    public const DashboardView = 'dashboard.view';

    public const DashboardRevenue = 'dashboard.revenue';

    public const BookingsView = 'bookings.view';

    public const BookingsCreate = 'bookings.create';

    public const BookingsUpdate = 'bookings.update';

    public const BookingsUpdateLimited = 'bookings.update_limited'; // notes and contact details only

    public const BookingsCancel = 'bookings.cancel';

    public const BookingsRequestCancellation = 'bookings.request_cancellation';

    public const BookingsRefund = 'bookings.refund';

    public const BookingsAssignDriver = 'bookings.assign_driver';

    public const BookingsChangeFare = 'bookings.change_fare';

    public const BookingsApproveChanges = 'bookings.approve_changes';

    public const BookingsDelete = 'bookings.delete';

    public const PricingView = 'pricing.view';

    public const PricingManage = 'pricing.manage';

    public const PromoManage = 'promo.manage';

    public const FleetView = 'fleet.view';

    public const FleetManage = 'fleet.manage';

    public const FleetPayView = 'fleet.view_pay'; // driver earnings and ledger

    public const FleetPayManage = 'fleet.manage_pay'; // set pay, approve earnings, record payouts

    public const CustomersView = 'customers.view';

    public const CustomersManage = 'customers.manage';

    public const CustomersMerge = 'customers.merge';

    public const PartnersView = 'partners.view';

    public const PartnersManage = 'partners.manage';

    public const PartnerTermsManage = 'partners.manage_terms'; // rates and commission: Super Admin only by default

    public const PartnerStatementsManage = 'partners.manage_statements';

    public const CrmView = 'crm.view';

    public const CrmViewAll = 'crm.view_all';

    public const CrmManage = 'crm.manage';

    public const ReportsFinancial = 'reports.financial';

    public const ReportsOperational = 'reports.operational';

    public const ReportsCrmOwn = 'reports.crm_own';

    public const ContentManage = 'content.manage';

    public const MessagingManage = 'messaging.manage';

    public const StaffManage = 'staff.manage';

    public const SettingsManage = 'settings.manage';

    public const ActivityLogView = 'activity_log.view';

    public const DataExport = 'data.export';

    public const DriverApp = 'driver_app.use';

    public const HelpdeskView = 'helpdesk.view'; // chats inbox and tickets

    public const HelpdeskReply = 'helpdesk.reply'; // reply, add notes, raise tickets

    public const HelpdeskManage = 'helpdesk.manage'; // assign, close and reopen chats and tickets

    /** @return list<string> */
    public static function all(): array
    {
        return array_values((new \ReflectionClass(self::class))->getConstants());
    }

    /** Human-readable group for the role editor. */
    public static function group(string $permission): string
    {
        return match (explode('.', $permission)[0]) {
            'dashboard' => 'Dashboard',
            'bookings' => 'Bookings',
            'pricing', 'promo' => 'Pricing',
            'fleet' => 'Drivers and vehicles',
            'customers' => 'Customers',
            'partners' => 'Hotels and partners',
            'crm' => 'CRM and leads',
            'reports' => 'Reports',
            'content' => 'Website pages',
            'messaging' => 'Emails and SMS',
            'staff' => 'Staff and roles',
            'settings' => 'Settings',
            'activity_log' => 'Activity log',
            'data' => 'Data exports',
            'helpdesk' => 'Chats and tickets',
            default => 'Other',
        };
    }

    /** Plain-English label for the role editor, e.g. "bookings.assign_driver" → "Assign driver". */
    public static function label(string $permission): string
    {
        return match ($permission) {
            self::DashboardRevenue => 'See revenue figures',
            self::BookingsUpdateLimited => 'Edit notes and contact details only',
            self::BookingsRequestCancellation => 'Ask a manager to cancel',
            self::PartnerTermsManage => 'Manage partner rates and commission',
            self::CrmViewAll => 'See everyone\'s leads',
            self::CrmView => 'See own leads',
            self::ReportsCrmOwn => 'See own sales report',
            self::DriverApp => 'Use the driver app',
            self::FleetPayView => 'See driver pay and ledger',
            self::FleetPayManage => 'Set driver pay, approve earnings and record payouts',
            self::HelpdeskView => 'See chats and tickets',
            self::HelpdeskReply => 'Reply to chats and tickets, add notes',
            self::HelpdeskManage => 'Assign, close and reopen chats and tickets',
            default => ucfirst(str_replace('_', ' ', explode('.', $permission)[1] ?? $permission)),
        };
    }
}

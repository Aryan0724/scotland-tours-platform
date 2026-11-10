<?php

declare(strict_types=1);

namespace App\Support\Auth;

/**
 * Default roles from the admin guide (section 2). The owner can edit any role's
 * permissions, or create custom roles such as "Night Dispatcher", in Staff and Roles.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case OperationsManager = 'operations_manager';
    case BookingAgent = 'booking_agent';
    case SalesExecutive = 'sales_executive';
    case SupportStaff = 'support_staff';

    // Non-staff accounts
    case Driver = 'driver';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::OperationsManager => 'Operations Manager',
            self::BookingAgent => 'Booking Agent',
            self::SalesExecutive => 'Sales Executive',
            self::SupportStaff => 'Support Staff',
            self::Driver => 'Driver',
            self::Customer => 'Customer',
        };
    }

    /** @return list<string> role names that may sign in to the admin panel */
    public static function staffRoles(): array
    {
        return array_values(array_map(
            static fn (self $r): string => $r->value,
            array_filter(self::cases(), static fn (self $r): bool => ! in_array($r, [self::Driver, self::Customer], true)),
        ));
    }

    /**
     * The default permission set per role, mirroring the access table in the admin guide.
     *
     * @return list<string>
     */
    public function defaultPermissions(): array
    {
        $all = Permission::all();

        return match ($this) {
            self::SuperAdmin => $all,
            self::OperationsManager => [
                Permission::DashboardView, Permission::DashboardRevenue,
                Permission::BookingsView, Permission::BookingsCreate, Permission::BookingsUpdate, Permission::BookingsCancel, Permission::BookingsRefund,
                Permission::BookingsAssignDriver, Permission::BookingsChangeFare, Permission::BookingsApproveChanges,
                Permission::PricingView, Permission::PromoManage,
                Permission::FleetView, Permission::FleetManage, Permission::FleetPayView, Permission::FleetPayManage,
                Permission::CustomersView, Permission::CustomersManage,
                Permission::PartnersView, Permission::PartnersManage, Permission::PartnerStatementsManage,
                Permission::CrmView, Permission::CrmViewAll,
                Permission::ReportsFinancial, Permission::ReportsOperational,
                Permission::ContentManage, Permission::MessagingManage,
                Permission::ActivityLogView, Permission::DataExport,
                Permission::HelpdeskView, Permission::HelpdeskReply, Permission::HelpdeskManage,
            ],
            self::BookingAgent => [
                Permission::DashboardView,
                Permission::BookingsView, Permission::BookingsCreate, Permission::BookingsUpdate, Permission::BookingsRequestCancellation,
                Permission::BookingsAssignDriver,
                Permission::FleetView,
                Permission::CustomersView, Permission::CustomersManage,
                Permission::PartnersView,
                Permission::HelpdeskView, Permission::HelpdeskReply,
            ],
            self::SalesExecutive => [
                Permission::DashboardView,
                Permission::BookingsView,
                Permission::CustomersView, Permission::CustomersManage,
                Permission::PartnersView, Permission::PartnersManage,
                Permission::CrmView, Permission::CrmManage,
                Permission::ReportsCrmOwn,
            ],
            self::SupportStaff => [
                Permission::BookingsView, Permission::BookingsUpdateLimited, Permission::BookingsRequestCancellation,
                Permission::CustomersView, Permission::CustomersManage,
                Permission::PartnersView,
                Permission::CrmView, Permission::CrmViewAll,
                Permission::HelpdeskView, Permission::HelpdeskReply, Permission::HelpdeskManage,
            ],
            self::Driver => [Permission::DriverApp],
            self::Customer => [],
        };
    }
}

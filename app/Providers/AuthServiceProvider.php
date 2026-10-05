<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Policies\AppointmentPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BranchPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PlatformAdminPolicy;
use App\Policies\ServicePolicy;
use App\Policies\SettingPolicy;
use App\Policies\StaffPolicy;
use App\Policies\WebsiteSettingPolicy;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('viewAnyBranch', [BranchPolicy::class, 'viewAny']);
        Gate::define('viewBranch', [BranchPolicy::class, 'view']);
        Gate::define('createBranch', [BranchPolicy::class, 'create']);
        Gate::define('updateBranch', [BranchPolicy::class, 'update']);
        Gate::define('deleteBranch', [BranchPolicy::class, 'delete']);
        Gate::define('restoreBranch', [BranchPolicy::class, 'restore']);
        Gate::define('forceDeleteBranch', [BranchPolicy::class, 'forceDelete']);
        Gate::define('toggleBranch', [BranchPolicy::class, 'toggle']);

        Gate::define('viewAnyCustomer', [CustomerPolicy::class, 'viewAny']);
        Gate::define('viewCustomer', [CustomerPolicy::class, 'view']);
        Gate::define('createCustomer', [CustomerPolicy::class, 'create']);
        Gate::define('updateCustomer', [CustomerPolicy::class, 'update']);
        Gate::define('deleteCustomer', [CustomerPolicy::class, 'delete']);
        Gate::define('restoreCustomer', [CustomerPolicy::class, 'restore']);

        Gate::define('viewAnyService', [ServicePolicy::class, 'viewAny']);
        Gate::define('viewService', [ServicePolicy::class, 'view']);
        Gate::define('createService', [ServicePolicy::class, 'create']);
        Gate::define('updateService', [ServicePolicy::class, 'update']);
        Gate::define('deleteService', [ServicePolicy::class, 'delete']);
        Gate::define('toggleService', [ServicePolicy::class, 'toggle']);
        Gate::define('restoreService', [ServicePolicy::class, 'restore']);

        Gate::define('viewAnyAppointment', [AppointmentPolicy::class, 'viewAny']);
        Gate::define('viewAppointment', [AppointmentPolicy::class, 'view']);
        Gate::define('createAppointment', [AppointmentPolicy::class, 'create']);
        Gate::define('updateAppointment', [AppointmentPolicy::class, 'update']);
        Gate::define('deleteAppointment', [AppointmentPolicy::class, 'delete']);
        Gate::define('restoreAppointment', [AppointmentPolicy::class, 'restore']);

        Gate::define('viewAnyPayment', [PaymentPolicy::class, 'viewAny']);
        Gate::define('viewPayment', [PaymentPolicy::class, 'view']);
        Gate::define('createPayment', [PaymentPolicy::class, 'create']);
        Gate::define('updatePayment', [PaymentPolicy::class, 'update']);
        Gate::define('deletePayment', [PaymentPolicy::class, 'delete']);

        Gate::define('viewAnyStaff', [StaffPolicy::class, 'viewAny']);
        Gate::define('viewStaff', [StaffPolicy::class, 'view']);
        Gate::define('createStaff', [StaffPolicy::class, 'create']);
        Gate::define('updateStaff', [StaffPolicy::class, 'update']);
        Gate::define('deleteStaff', [StaffPolicy::class, 'delete']);
        Gate::define('restoreStaff', [StaffPolicy::class, 'restore']);

        Gate::define('viewSettings', [SettingPolicy::class, 'viewAny']);
        Gate::define('updateSettings', [SettingPolicy::class, 'update']);

        Gate::define('viewAnyWebsiteSetting', [WebsiteSettingPolicy::class, 'viewAny']);
        Gate::define('updateWebsiteSetting', [WebsiteSettingPolicy::class, 'update']);

        Gate::define('viewSecurityCenter', [PlatformAdminPolicy::class, 'viewSecurityCenter']);
        Gate::define('viewSystemHealth', [PlatformAdminPolicy::class, 'viewSystemHealth']);
    }
}

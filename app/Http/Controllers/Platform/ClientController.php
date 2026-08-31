<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\WebsiteSetting;
use App\Services\TenantProvisioningService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    private const AVAILABLE_FEATURES = [
        'branches' => 'Branches',
        'customers' => 'Customers',
        'services' => 'Services',
        'staff' => 'Staff',
        'appointments' => 'Appointments',
        'online_booking' => 'Online Booking',
        'payments' => 'Payments',
        'reports' => 'Reports',
        'website' => 'Website',
        'notifications' => 'Notifications',
    ];

    private const DEFAULT_FEATURES = [
        'branches',
        'customers',
        'services',
        'staff',
        'appointments',
        'payments',
        'reports',
        'website',
    ];

    public function __construct(
        protected TenantProvisioningService $provisioner
    ) {}

    public function index(Request $request): View
    {
        $query = Tenant::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('users', function ($q2) use ($search) {
                      $q2->where('role', 'manager')
                         ->where(function ($q3) use ($search) {
                             $q3->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                         });
                  });
            });
        }

        $status = $request->input('status');

        if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
            $query->where('status', $status);
        }

        $clients = $query->latest()->paginate(20)->withQueryString();

        return view('platform.clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('platform.clients.create', [
            'timezones' => DateTimeZone::listIdentifiers(),
            'availableFeatures' => self::AVAILABLE_FEATURES,
            'defaultFeatures' => self::DEFAULT_FEATURES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:tenants,slug'],
            'manager_name' => ['required', 'string', 'max:255'],
            'manager_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'manager_password' => ['required', 'string', 'min:8', 'confirmed'],
            'branch_name' => ['required', 'string', 'max:255'],
            'branch_address' => ['nullable', 'string', 'max:500'],
            'branch_phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['nullable', 'string', 'max:100', Rule::in(DateTimeZone::listIdentifiers())],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['nullable', 'string', 'max:7'],
            'secondary_color' => ['nullable', 'string', 'max:7'],
            'features' => ['required', 'array'],
            'features.*' => ['string', Rule::in(array_keys(self::AVAILABLE_FEATURES))],
        ]);

        $tenant = $this->provisioner->provision([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'manager_name' => $validated['manager_name'],
            'manager_email' => $validated['manager_email'],
            'manager_password' => $validated['manager_password'],
            'branch_name' => $validated['branch_name'],
            'branch_address' => $validated['branch_address'] ?? null,
            'branch_phone' => $validated['branch_phone'] ?? null,
            'timezone' => $validated['timezone'] ?? null,
            'brand_name' => $validated['brand_name'] ?? $validated['name'],
            'primary_color' => $validated['primary_color'] ?? '#5b4bff',
            'secondary_color' => $validated['secondary_color'] ?? '#4939e8',
            'enabled_features' => array_fill_keys($validated['features'], true),
        ]);

        return redirect()
            ->route('platform.clients.show', $tenant)
            ->with('success', 'Client provisioned successfully.');
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load(['users', 'branches']);

        $features = TenantFeature::where('tenant_id', $tenant->id)->get()->keyBy('feature');
        $websiteSettings = WebsiteSetting::where('tenant_id', $tenant->id)->pluck('value', 'key');
        $manager = $tenant->users()->where('role', 'manager')->first();
        $branch = $tenant->branches->sortBy('id')->first();

        return view('platform.clients.show', [
            'tenant' => $tenant,
            'features' => $features,
            'websiteSettings' => $websiteSettings,
            'manager' => $manager,
            'branch' => $branch,
            'availableFeatures' => self::AVAILABLE_FEATURES,
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        $manager = $tenant->users()->where('role', 'manager')->first();
        $branch = $tenant->branches()->oldest('id')->first();
        $websiteSettings = WebsiteSetting::where('tenant_id', $tenant->id)->pluck('value', 'key');
        $features = TenantFeature::where('tenant_id', $tenant->id)->get()->keyBy('feature');

        return view('platform.clients.edit', [
            'tenant' => $tenant,
            'manager' => $manager,
            'branch' => $branch,
            'websiteSettings' => $websiteSettings,
            'features' => $features,
            'availableFeatures' => self::AVAILABLE_FEATURES,
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $manager = $tenant->users()->where('role', 'manager')->first();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('tenants', 'slug')->ignore($tenant->id),
            ],
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
            'timezone' => ['required', 'string', 'max:100', Rule::in(DateTimeZone::listIdentifiers())],
            'manager_name' => ['sometimes', 'required', 'string', 'max:255'],
            'manager_email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($manager?->id),
            ],
            'manager_password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'manager_password_confirmation' => ['sometimes', 'nullable', 'string'],
            'branch_name' => ['sometimes', 'required', 'string', 'max:255'],
            'branch_address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'branch_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'brand_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'primary_color' => ['sometimes', 'nullable', 'string', 'max:7'],
            'secondary_color' => ['sometimes', 'nullable', 'string', 'max:7'],
            'features_present' => ['sometimes', 'accepted'],
            'features' => ['sometimes', 'nullable', 'array'],
            'features.*' => ['string', Rule::in(array_keys(self::AVAILABLE_FEATURES))],
        ]);

        DB::transaction(function () use ($tenant, $manager, $validated) {
            $settings = array_merge($tenant->settings ?? [], [
                'timezone' => $validated['timezone'],
            ]);

            if (array_key_exists('brand_name', $validated)) {
                $settings['brand_name'] = $validated['brand_name'];
            }

            $tenantData = [
                'name' => $validated['name'],
                'status' => $validated['status'],
                'settings' => $settings,
            ];

            if (array_key_exists('slug', $validated)) {
                $tenantData['slug'] = $validated['slug'];
            }

            $tenant->update($tenantData);

            Setting::updateOrCreate(
                ['tenant_id' => $tenant->id, 'key' => 'business_name'],
                ['value' => $validated['name']]
            );

            if ($manager) {
                $managerData = [];

                foreach (['manager_name' => 'name', 'manager_email' => 'email'] as $input => $column) {
                    if (array_key_exists($input, $validated)) {
                        $managerData[$column] = $validated[$input];
                    }
                }

                if (! empty($validated['manager_password'] ?? null)) {
                    $managerData['password'] = Hash::make($validated['manager_password']);
                }

                if ($managerData) {
                    $manager->update($managerData);
                }
            }

            $branch = $tenant->branches()->oldest('id')->first();

            if ($branch) {
                $branchData = [];

                foreach (['branch_name' => 'name', 'branch_address' => 'address', 'branch_phone' => 'phone'] as $input => $column) {
                    if (array_key_exists($input, $validated)) {
                        $branchData[$column] = $validated[$input];
                    }
                }

                if ($branchData) {
                    $branch->update($branchData);
                }
            }

            foreach (['brand_name', 'primary_color', 'secondary_color'] as $key) {
                if (array_key_exists($key, $validated)) {
                    WebsiteSetting::updateOrCreate(
                        ['tenant_id' => $tenant->id, 'key' => $key],
                        ['value' => $validated[$key]]
                    );
                }
            }

            if (array_key_exists('features_present', $validated)) {
                $selectedFeatures = array_unique($validated['features'] ?? []);

                foreach (array_keys(self::AVAILABLE_FEATURES) as $feature) {
                    TenantFeature::updateOrCreate(
                        ['tenant_id' => $tenant->id, 'feature' => $feature],
                        ['enabled' => in_array($feature, $selectedFeatures, true)]
                    );
                }
            }
        });

        return redirect()
            ->route('platform.clients.show', $tenant)
            ->with('success', 'Client updated successfully.');
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'active']);

        return back()->with('success', 'Client activated.');
    }

    public function deactivate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'inactive']);

        return back()->with('success', 'Client deactivated.');
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'suspended']);

        return back()->with('success', 'Client suspended.');
    }
}

<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Services\FeatureCatalog;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeatureController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $dashboardData = $this->dashboardData($request);

        return view('platform.features.index', $dashboardData);
    }

    public function show(string $feature): View
    {
        abort_unless(FeatureCatalog::has($feature), 404);

        $featureDef = FeatureCatalog::get($feature);
        $isDefaultEnabled = FeatureCatalog::isDefaultEnabled($feature);
        $adoptionStats = FeatureCatalog::getAdoptionStats($feature);
        $lastAudit = FeatureCatalog::getLastAuditInfo($feature);

        $tenants = Tenant::query()->latest()->get()->map(function (Tenant $tenant) use ($feature) {
            $featureRecord = TenantFeature::where('tenant_id', $tenant->id)
                ->where('feature', $feature)
                ->first();

            $tenant->feature_enabled = $featureRecord?->enabled ?? FeatureCatalog::isDefaultEnabled($feature);
            $tenant->feature_updated_at = $featureRecord?->updated_at;

            return $tenant;
        });

        $auditLogs = AuditLog::with('user')
            ->where(function ($q) use ($feature) {
                $q->where('metadata', 'like', '%"feature":"' . $feature . '"%')
                  ->orWhere('metadata', 'like', '%"feature": "' . $feature . '"%')
                  ->orWhere('metadata', 'like', '%"' . $feature . '"%');
            })
            ->latest()
            ->paginate(15);

        return view('platform.features.show', [
            'feature' => $featureDef,
            'isDefaultEnabled' => $isDefaultEnabled,
            'adoptionStats' => $adoptionStats,
            'lastAudit' => $lastAudit,
            'tenants' => $tenants,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function toggleDefault(Request $request, string $feature): RedirectResponse
    {
        abort_unless(FeatureCatalog::has($feature), 404);

        $previous = FeatureCatalog::isDefaultEnabled($feature);
        $new = $request->has('enabled')
            ? $request->boolean('enabled')
            : ! $previous;

        FeatureCatalog::setDefault($feature, $new);

        $featureDef = FeatureCatalog::get($feature);

        $this->logAudit('root_feature_default_updated', null, [
            'feature' => $feature,
            'feature_name' => $featureDef['name'],
            'previous_default' => $previous,
            'new_default' => $new,
        ], 'platform_administration');

        return back()->with('success', "Platform default for {$featureDef['name']} has been " . ($new ? 'enabled' : 'disabled') . '.');
    }

    public function toggleTenant(Request $request, string $feature, Tenant $tenant): RedirectResponse
    {
        abort_unless(FeatureCatalog::has($feature), 404);

        $featureDef = FeatureCatalog::get($feature);

        $record = TenantFeature::where('tenant_id', $tenant->id)
            ->where('feature', $feature)
            ->first();

        $previous = $record ? $record->enabled : FeatureCatalog::isDefaultEnabled($feature);
        $new = $request->has('enabled')
            ? $request->boolean('enabled')
            : ! $previous;

        TenantFeature::updateOrCreate(
            ['tenant_id' => $tenant->id, 'feature' => $feature],
            ['enabled' => $new]
        );

        $this->logAudit('tenant_feature_toggled', $tenant, [
            'feature' => $feature,
            'feature_name' => $featureDef['name'],
            'tenant_id' => $tenant->id,
            'tenant_name' => $tenant->name,
            'previous_state' => $previous,
            'new_state' => $new,
        ], 'platform_administration');

        return back()->with('success', "Feature {$featureDef['name']} for {$tenant->name} has been " . ($new ? 'enabled' : 'disabled') . '.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'features' => ['nullable', 'array'],
            'features.*' => ['string', FeatureCatalog::validationRule()],
        ]);

        $selectedFeatures = $validated['features'] ?? [];

        foreach (FeatureCatalog::keys() as $feature) {
            TenantFeature::updateOrCreate(
                ['tenant_id' => $tenant->id, 'feature' => $feature],
                ['enabled' => in_array($feature, $selectedFeatures, true)]
            );
        }

        $this->logAudit('tenant_features_updated', $tenant, [
            'tenant_id' => $tenant->id,
            'tenant_name' => $tenant->name,
            'features' => $selectedFeatures,
        ], 'platform_administration');

        return back()->with('success', "Features updated successfully for {$tenant->name}.");
    }

    public function dashboardData(Request $request): array
    {
        $summary = FeatureCatalog::getDashboardSummary();
        $featuresList = [];

        foreach (FeatureCatalog::all() as $key => $feature) {
            $adoption = FeatureCatalog::getAdoptionStats($key);
            $lastAudit = FeatureCatalog::getLastAuditInfo($key);

            $featuresList[$key] = array_merge($feature, [
                'default_enabled' => FeatureCatalog::isDefaultEnabled($key),
                'adoption' => $adoption,
                'last_updated_at' => $lastAudit['at'],
                'last_updated_by' => $lastAudit['by'],
            ]);
        }

        $tenantsQuery = Tenant::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $tenantsQuery->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%");
        }

        $tenants = $tenantsQuery->latest()->paginate(10)->withQueryString();

        $tenantFeatures = [];
        foreach ($tenants as $tenant) {
            $tenantFeatures[$tenant->id] = TenantFeature::where('tenant_id', $tenant->id)
                ->get()
                ->keyBy('feature');
        }

        $recentAudits = AuditLog::with('user')
            ->where(function ($q) {
                $q->where('event', 'like', '%feature%')
                  ->orWhere('category', 'platform_administration');
            })
            ->where(function ($q) {
                $q->where('metadata', 'like', '%feature%')
                  ->orWhere('event', 'root_feature_default_updated')
                  ->orWhere('event', 'tenant_feature_toggled')
                  ->orWhere('event', 'tenant_features_updated');
            })
            ->latest()
            ->limit(10)
            ->get();

        return [
            'summary' => $summary,
            'features' => $featuresList,
            'tenants' => $tenants,
            'tenantFeatures' => $tenantFeatures,
            'availableFeatures' => FeatureCatalog::names(),
            'recentAudits' => $recentAudits,
        ];
    }
}

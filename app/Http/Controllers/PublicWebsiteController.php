<?php

namespace App\Http\Controllers;

use App\Models\BusinessHour;
use App\Models\Review;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\ReservedSlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicWebsiteController extends Controller
{
    public function show(Request $request, string $tenant): View|RedirectResponse
    {
        if (ReservedSlugService::isReserved($tenant)) {
            abort(404);
        }

        $tenantModel = Tenant::query()
            ->where(function ($q) use ($tenant) {
                $q->where('slug', $tenant)
                  ->orWhere('domain', $tenant);
            })
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();

        if (! $tenantModel) {
            abort(404);
        }

        $domainTenant = \App\Services\TenantDomainService::resolveTenantFromHost($request);
        if ($domainTenant && (int) $domainTenant->id !== (int) $tenantModel->id) {
            abort(404);
        }

        if (! $tenantModel->hasFeature('website')) {
            if ($tenantModel->hasFeature('online_booking')) {
                return redirect()->route('booking.index', $tenantModel->slug);
            }

            abort(404);
        }

        $settings = WebsiteSetting::where('tenant_id', $tenantModel->id)->pluck('value', 'key');
        $branches = $tenantModel->branches()->where('is_active', true)->get();
        $services = Service::query()
            ->where('tenant_id', $tenantModel->id)
            ->where('status', 'active')
            ->with('branch')
            ->get();
        $staff = User::query()
            ->where('tenant_id', $tenantModel->id)
            ->where('is_active', true)
            ->whereIn('role', ['staff', 'manager'])
            ->get();
        $businessHours = BusinessHour::query()
            ->where('tenant_id', $tenantModel->id)
            ->orderBy('day_of_week')
            ->get();

        $reviews = Review::query()
            ->where('tenant_id', $tenantModel->id)
            ->where('status', 'approved')
            ->latest()
            ->get();

        $galleryMedia = \App\Models\TenantMedia::query()
            ->where('tenant_id', $tenantModel->id)
            ->where('collection', 'gallery')
            ->orderBy('sort_order')
            ->latest()
            ->get();

        $liveStatus = $this->calculateLiveBusinessStatus($tenantModel, $businessHours);

        return view('website.show', [
            'tenant' => $tenantModel,
            'settings' => $settings,
            'branches' => $branches,
            'services' => $services,
            'staff' => $staff,
            'businessHours' => $businessHours,
            'reviews' => $reviews,
            'galleryMedia' => $galleryMedia,
            'liveStatus' => $liveStatus,
            'hasBooking' => $tenantModel->hasFeature('online_booking'),
        ]);
    }

    public function storeReview(Request $request, string $tenant): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        if (ReservedSlugService::isReserved($tenant)) {
            abort(404);
        }

        $tenantModel = Tenant::query()
            ->where(function ($q) use ($tenant) {
                $q->where('slug', $tenant)
                  ->orWhere('domain', $tenant);
            })
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();

        if (! $tenantModel) {
            abort(404);
        }

        // Lightweight Bot Protection: 1. Honeypot Field Check
        // If the trap field is filled out, silently discard the submission and fake success so bots don't adapt
        if (!empty($request->input('website_url'))) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Thank you! Your review has been submitted for verification.',
                ]);
            }

            return redirect()
                ->to(route('tenant.website', $tenantModel->slug) . '#reviews')
                ->with('review_success', 'Thank you! Your review has been published.');
        }

        // Lightweight Bot Protection: 2. Time-Based Submission Check
        // Submissions faster than 3 seconds are flagged/rejected as bot activity
        $renderedAtToken = $request->input('_form_rendered_at');
        if (!empty($renderedAtToken)) {
            try {
                $renderedAt = (int) decrypt($renderedAtToken);
                if ((time() - $renderedAt) < 3) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'message' => 'Submission received too quickly. Please take your time when submitting a review.',
                            'errors' => ['comment' => ['Submission received too quickly. Please take a moment before submitting.']],
                        ], 422);
                    }

                    return redirect()
                        ->to(route('tenant.website', $tenantModel->slug) . '#reviews')
                        ->withInput()
                        ->withErrors(['comment' => 'Submission received too quickly. Please take a moment before submitting.']);
                }
            } catch (\Throwable $e) {
                // If encrypted timestamp was tampered with
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'message' => 'Invalid submission token.',
                    ], 422);
                }

                return redirect()
                    ->to(route('tenant.website', $tenantModel->slug) . '#reviews')
                    ->withInput()
                    ->withErrors(['comment' => 'Security validation failed. Please try again.']);
            }
        }

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'author_email' => ['nullable', 'email', 'max:255'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'service_name' => ['nullable', 'string', 'max:150'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $currentUser = auth()->user();
        $customerId = null;
        if ($currentUser && $currentUser->customer && (int) $currentUser->tenant_id === (int) $tenantModel->id) {
            $customerId = $currentUser->customer->id;
        }

        // Generate a cryptographically secure, collision-resistant unique edit token for this anonymous review
        $editToken = bin2hex(random_bytes(32)); // 64 hex characters

        $review = Review::create([
            'tenant_id' => $tenantModel->id,
            'customer_id' => $customerId,
            'author_name' => trim($validated['author_name']),
            'author_email' => !empty($validated['author_email']) ? trim($validated['author_email']) : null,
            'rating' => (int) $validated['rating'],
            'service_name' => !empty($validated['service_name']) ? trim($validated['service_name']) : null,
            'comment' => trim($validated['comment'] ?? ''),
            'status' => 'approved',
            'is_verified' => true,
            'edit_token' => $editToken,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Thank you! Your review has been published.',
                'review_id' => $review->id,
                'edit_token' => $editToken,
                'review' => [
                    'id' => $review->id,
                    'author_name' => $review->author_name,
                    'rating' => $review->rating,
                    'service_name' => $review->service_name,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at->format('M d, Y'),
                ],
            ]);
        }

        return redirect()
            ->to(route('tenant.website', $tenantModel->slug) . '#reviews')
            ->with('review_success', 'Thank you! Your review has been published.')
            ->with('last_created_review_id', $review->id)
            ->with('last_created_edit_token', $editToken);
    }

    public function updateReview(Request $request, string $tenant, Review $review): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        if (ReservedSlugService::isReserved($tenant)) {
            abort(404);
        }

        $tenantModel = Tenant::query()
            ->where(function ($q) use ($tenant) {
                $q->where('slug', $tenant)
                  ->orWhere('domain', $tenant);
            })
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();

        if (! $tenantModel || (int) $review->tenant_id !== (int) $tenantModel->id) {
            abort(404);
        }

        // Authorize via unique secret edit_token or matching customer account
        $token = $request->input('edit_token') ?: $request->header('X-Review-Token');
        $currentUser = auth()->user();
        $isOwnerAccount = $currentUser && $currentUser->customer && (int) $currentUser->customer->id === (int) $review->customer_id;

        if (! $isOwnerAccount && (! $token || empty($review->edit_token) || ! hash_equals($review->edit_token, (string) $token))) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized or invalid edit token.'], 403);
            }
            abort(403, 'Unauthorized. Invalid or missing edit token.');
        }

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'service_name' => ['nullable', 'string', 'max:150'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review->update([
            'author_name' => trim($validated['author_name']),
            'rating' => (int) $validated['rating'],
            'service_name' => !empty($validated['service_name']) ? trim($validated['service_name']) : null,
            'comment' => trim($validated['comment'] ?? ''),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Your review has been updated successfully.',
                'review' => [
                    'id' => $review->id,
                    'author_name' => $review->author_name,
                    'rating' => $review->rating,
                    'service_name' => $review->service_name,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at->format('M d, Y'),
                ],
            ]);
        }

        return redirect()
            ->to(route('tenant.website', $tenantModel->slug) . '#reviews')
            ->with('review_success', 'Your review has been updated successfully.');
    }

    public function destroyReview(Request $request, string $tenant, Review $review): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        if (ReservedSlugService::isReserved($tenant)) {
            abort(404);
        }

        $tenantModel = Tenant::query()
            ->where(function ($q) use ($tenant) {
                $q->where('slug', $tenant)
                  ->orWhere('domain', $tenant);
            })
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();

        if (! $tenantModel || (int) $review->tenant_id !== (int) $tenantModel->id) {
            abort(404);
        }

        // Authorize via unique secret edit_token or matching customer account
        $token = $request->input('edit_token') ?: $request->header('X-Review-Token');
        $currentUser = auth()->user();
        $isOwnerAccount = $currentUser && $currentUser->customer && (int) $currentUser->customer->id === (int) $review->customer_id;

        if (! $isOwnerAccount && (! $token || empty($review->edit_token) || ! hash_equals($review->edit_token, (string) $token))) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized or invalid token.'], 403);
            }
            abort(403, 'Unauthorized. Invalid or missing token.');
        }

        $reviewId = $review->id;
        $review->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Your review has been removed.',
                'review_id' => $reviewId,
            ]);
        }

        return redirect()
            ->to(route('tenant.website', $tenantModel->slug) . '#reviews')
            ->with('review_success', 'Your review has been removed.');
    }

    /**
     * Compute real-time open/closed business status based on shop timezone and business hours.
     */
    public function calculateLiveBusinessStatus(Tenant $tenant, \Illuminate\Support\Collection $businessHours): ?array
    {
        if ($businessHours->isEmpty()) {
            return null;
        }

        $tz = $tenant->getSetting('timezone', config('app.timezone', 'UTC'));
        if (! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = config('app.timezone', 'UTC');
        }

        $now = \Carbon\Carbon::now($tz);
        $currentDay = strtolower($now->format('l'));
        $dayOfWeekInt = $now->dayOfWeek;

        $todayHour = $businessHours->first(function ($h) use ($currentDay, $dayOfWeekInt) {
            $val = strtolower((string) $h->day_of_week);
            return $val === $currentDay || $val === (string) $dayOfWeekInt;
        });

        if ($todayHour && ! $todayHour->is_closed && $todayHour->open_time && $todayHour->close_time) {
            $openStr = is_object($todayHour->open_time) ? $todayHour->open_time->format('H:i') : substr($todayHour->open_time, 0, 5);
            $closeStr = is_object($todayHour->close_time) ? $todayHour->close_time->format('H:i') : substr($todayHour->close_time, 0, 5);

            $openCarbon = \Carbon\Carbon::createFromTimeString($openStr, $tz)->setDate($now->year, $now->month, $now->day);
            $closeCarbon = \Carbon\Carbon::createFromTimeString($closeStr, $tz)->setDate($now->year, $now->month, $now->day);

            if ($now->between($openCarbon, $closeCarbon)) {
                return [
                    'is_open' => true,
                    'status_text' => 'Open Now',
                    'detail_text' => 'Closes at ' . $closeCarbon->format('g:i A'),
                    'badge_class' => 'open',
                ];
            }

            if ($now->lt($openCarbon)) {
                return [
                    'is_open' => false,
                    'status_text' => 'Closed',
                    'detail_text' => 'Opens today at ' . $openCarbon->format('g:i A'),
                    'badge_class' => 'closed',
                ];
            }
        }

        // Closed today or after closing time: look ahead up to 7 days
        for ($i = 1; $i <= 7; $i++) {
            $nextDate = $now->copy()->addDays($i);
            $nextDay = strtolower($nextDate->format('l'));
            $nextDayInt = $nextDate->dayOfWeek;

            $nextHour = $businessHours->first(function ($h) use ($nextDay, $nextDayInt) {
                $val = strtolower((string) $h->day_of_week);
                return $val === $nextDay || $val === (string) $nextDayInt;
            });

            if ($nextHour && ! $nextHour->is_closed && $nextHour->open_time) {
                $openStr = is_object($nextHour->open_time) ? $nextHour->open_time->format('H:i') : substr($nextHour->open_time, 0, 5);
                $openCarbon = \Carbon\Carbon::createFromTimeString($openStr, $tz);
                $dayLabel = ($i === 1) ? 'tomorrow' : $nextDate->format('l');

                return [
                    'is_open' => false,
                    'status_text' => 'Closed',
                    'detail_text' => 'Opens ' . $dayLabel . ' at ' . $openCarbon->format('g:i A'),
                    'badge_class' => 'closed',
                ];
            }
        }

        return [
            'is_open' => false,
            'status_text' => 'Closed',
            'detail_text' => 'Check schedule for openings',
            'badge_class' => 'closed',
        ];
    }
}

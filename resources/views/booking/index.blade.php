@extends('layouts.booking')

@section('title', 'Select Service')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill" title="2. Select Staff & Branch"></div>
        <div class="step-pill" title="3. Select Date & Time"></div>
        <div class="step-pill" title="4. Your Details"></div>
    </div>

    <h1>Select a Service</h1>
    <p>Choose the grooming service you would like to book.</p>

    @if ($branches->count() > 1 && $tenant->hasFeature('branches'))
        <div class="field" style="max-width:320px;margin-bottom:24px">
            <label for="branch_filter">Filter by Branch</label>
            <select id="branch_filter" onchange="window.location.href='{{ route('booking.index', $tenant->slug) }}?branch_id=' + this.value">
                <option value="">All Branches</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    @if ($services->count() > 2)
        <div class="service-filter-bar">
            <div class="service-search-wrap">
                <span class="service-search-icon">🔍</span>
                <input type="text" id="service-search-input" class="service-search-input" placeholder="Search services (e.g. fade, beard, wash, combo)..." oninput="handleServiceSearch(this.value)">
                <button type="button" id="service-search-clear" class="service-search-clear" onclick="clearServiceSearch()" title="Clear search">&times;</button>
            </div>

            @php
                $hasHair = $services->contains(fn($s) => preg_match('/hair|cut|fade|crop|buzz|style|taper/i', $s->name));
                $hasBeard = $services->contains(fn($s) => preg_match('/beard|shave|mustache|trim/i', $s->name));
                $hasCombos = $services->contains(fn($s) => preg_match('/combo|package|full|deluxe|vip|treatment|wash/i', $s->name));
            @endphp

            @if ($hasHair || $hasBeard || $hasCombos)
                <div class="category-chips">
                    <button type="button" class="category-chip active" data-filter="all" onclick="setCategoryFilter('all', this)">All Services</button>
                    @if ($hasHair)
                        <button type="button" class="category-chip" data-filter="hair" onclick="setCategoryFilter('hair', this)">Haircuts &amp; Styling</button>
                    @endif
                    @if ($hasBeard)
                        <button type="button" class="category-chip" data-filter="beard" onclick="setCategoryFilter('beard', this)">Beard &amp; Shave</button>
                    @endif
                    @if ($hasCombos)
                        <button type="button" class="category-chip" data-filter="combo" onclick="setCategoryFilter('combo', this)">Combos &amp; Packages</button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <form id="service-form" method="POST" action="{{ route('booking.select-service', $tenant->slug) }}">
        @csrf
        @if ($selectedBranchId)
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
        @endif

        <div id="service-error-msg" class="alert-error" style="display:none;margin-bottom:16px">
            Please select a service to continue.
        </div>

        <div class="service-grid" id="service-grid">
            @foreach ($services as $service)
                @php
                    $isSelected = (string) old('service_id', session('booking.service_id')) === (string) $service->id;
                    $sName = strtolower($service->name);
                    $sDesc = strtolower($service->description ?? '');
                    $catType = 'other';
                    if (preg_match('/combo|package|full|deluxe|vip|treatment|wash/', $sName)) {
                        $catType = 'combo';
                    } elseif (preg_match('/beard|shave|mustache|trim/', $sName)) {
                        $catType = 'beard';
                    } elseif (preg_match('/hair|cut|fade|crop|buzz|style|taper/', $sName)) {
                        $catType = 'hair';
                    }
                @endphp
                <label class="service-card {{ $isSelected ? 'selected' : '' }}" 
                       data-name="{{ $sName }}" 
                       data-desc="{{ $sDesc }}" 
                       data-category="{{ $catType }}" 
                       onclick="selectService(this)">
                    <input type="radio" name="service_id" value="{{ $service->id }}" required {{ $isSelected ? 'checked' : '' }}>
                    <div>
                        <strong>{{ $service->name }}</strong>
                        <small>{{ $service->description ? Str::limit($service->description, 100) : 'Standard grooming service.' }}</small>
                    </div>
                    <div class="price-row">
                        <span class="price">{{ $tenant->getSetting('currency_symbol', '$') }}{{ number_format($service->price_cents / 100, 2) }}</span>
                        <span class="duration">{{ $service->duration_minutes }} min</span>
                    </div>
                </label>
            @endforeach
        </div>

        <div id="no-services-found" style="display:none;text-align:center;padding:36px 16px;background:#f8fafc;border-radius:12px;border:1px dashed var(--border);margin-bottom:20px">
            <div style="font-size:28px;margin-bottom:8px">🔍</div>
            <strong style="font-size:15px;display:block;margin-bottom:4px;color:var(--text)">No Matching Services</strong>
            <p style="margin:0 0 14px;font-size:13px;color:var(--muted)">We couldn't find any services matching your criteria.</p>
            <button type="button" onclick="clearServiceSearch()" class="btn btn-secondary" style="font-size:12px;padding:6px 14px">Reset Filters</button>
        </div>

        @if ($services->isEmpty())
            <div style="text-align:center;padding:48px 20px;background:#f8fafc;border-radius:12px;border:1px dashed var(--border)">
                <div style="font-size:36px;margin-bottom:12px">✂</div>
                <h3 style="margin-bottom:6px;font-size:16px;font-weight:700">No Services Available</h3>
                <p style="margin:0;font-size:13px;color:var(--muted)">There are currently no active services configured for booking.</p>
            </div>
        @endif

        <div class="booking-actions">
            <a href="{{ route('tenant.website', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Website</a>
            <button type="submit" id="continue-service-btn" class="btn btn-primary" {{ ($services->isEmpty() || (!old('service_id') && !session('booking.service_id'))) ? 'disabled' : '' }}>Continue &rarr;</button>
        </div>
    </form>
</div>

<script>
var activeCategory = 'all';
var activeSearch = '';

function selectService(el) {
    document.querySelectorAll('.service-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    var radio = el.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
    }
    var btn = document.getElementById('continue-service-btn');
    if (btn) btn.disabled = false;
    var err = document.getElementById('service-error-msg');
    if (err) err.style.display = 'none';
}

function handleServiceSearch(val) {
    activeSearch = (val || '').toLowerCase().trim();
    var clearBtn = document.getElementById('service-search-clear');
    if (clearBtn) {
        clearBtn.style.display = activeSearch.length > 0 ? 'block' : 'none';
    }
    applyServiceFilters();
}

function clearServiceSearch() {
    var input = document.getElementById('service-search-input');
    if (input) input.value = '';
    activeSearch = '';
    var clearBtn = document.getElementById('service-search-clear');
    if (clearBtn) clearBtn.style.display = 'none';
    activeCategory = 'all';
    document.querySelectorAll('.category-chip').forEach(c => {
        c.classList.toggle('active', c.getAttribute('data-filter') === 'all');
    });
    applyServiceFilters();
}

function setCategoryFilter(filter, btn) {
    activeCategory = filter;
    document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
    if (btn) btn.classList.add('active');
    applyServiceFilters();
}

function applyServiceFilters() {
    var cards = document.querySelectorAll('.service-card');
    var visibleCount = 0;

    cards.forEach(function(card) {
        var name = card.getAttribute('data-name') || '';
        var desc = card.getAttribute('data-desc') || '';
        var category = card.getAttribute('data-category') || '';

        var matchesSearch = !activeSearch || name.includes(activeSearch) || desc.includes(activeSearch);
        var matchesCategory = (activeCategory === 'all') || (category === activeCategory) || (activeCategory === 'combo' && category === 'combo');

        if (matchesSearch && matchesCategory) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    var emptyState = document.getElementById('no-services-found');
    if (emptyState) {
        emptyState.style.display = (cards.length > 0 && visibleCount === 0) ? 'block' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('service-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            var selected = form.querySelector('input[name="service_id"]:checked');
            if (!selected) {
                e.preventDefault();
                var err = document.getElementById('service-error-msg');
                if (err) {
                    err.style.display = 'block';
                    err.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return false;
            }
        });
    }

    document.querySelectorAll('input[name="service_id"]').forEach(function(r) {
        r.addEventListener('invalid', function(e) {
            e.preventDefault();
            var err = document.getElementById('service-error-msg');
            if (err) {
                err.style.display = 'block';
                err.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    // If an item is already selected, ensure it's in view
    var selectedItem = document.querySelector('.service-card.selected');
    if (selectedItem) {
        selectedItem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
});
</script>
@endsection

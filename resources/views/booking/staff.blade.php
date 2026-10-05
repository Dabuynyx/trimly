@extends('layouts.booking')

@section('title', 'Select Staff & Location')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill active" title="2. Select Staff & Branch"></div>
        <div class="step-pill" title="3. Select Date & Time"></div>
        <div class="step-pill" title="4. Your Details"></div>
    </div>

    <div class="booking-summary-pill">
        <div>
            <div class="title">{{ $service->name }}</div>
            <div class="meta">{{ $service->duration_minutes }} min service duration</div>
        </div>
        <div class="price">{{ $tenant->getSetting('currency_symbol', '$') }}{{ number_format($service->price_cents / 100, 2) }}</div>
    </div>

    <h1>Select Location &amp; Barber</h1>
    <p>Choose where and with whom you'd like your appointment.</p>

    <form method="POST" action="{{ route('booking.store-staff', $tenant->slug) }}">
        @csrf

        @if($tenant->hasFeature('branches') && $branches->count() > 1)
            <div class="field">
                <label for="branch_id">Location / Branch</label>
                <select id="branch_id" name="branch_id" required>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }} @if($branch->address) &mdash; {{ $branch->address }} @endif
                        </option>
                    @endforeach
                </select>
            </div>
        @else
            <input type="hidden" name="branch_id" value="{{ $branchId ?? $branches->first()?->id }}">
        @endif

        <div class="field">
            <label for="staff_id">Barber / Stylist</label>

            <!-- Visual Staff Grid Cards -->
            <div class="staff-selection-grid" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(180px, 1fr));gap:12px;margin-bottom:12px;">
                <div class="staff-select-card {{ empty(old('staff_id', session('booking.staff_id'))) ? 'selected' : '' }}"
                     onclick="chooseStaff('')"
                     data-staff-id=""
                     style="border:1.5px solid var(--border);border-radius:var(--radius-md);padding:14px;cursor:pointer;background:var(--surface);display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;transition:all 0.18s ease;">
                    <div style="width:48px;height:48px;border-radius:50%;background:var(--surface-hover);color:var(--text-secondary);display:grid;place-items:center;font-size:20px;border:1px dashed var(--border);">
                        ⚡
                    </div>
                    <div>
                        <strong style="display:block;font-size:14px;color:var(--text);">Any Available Barber</strong>
                        <span style="font-size:11px;color:var(--muted);display:block;margin-top:2px;">Fastest Availability</span>
                    </div>
                </div>

                @foreach ($staff as $member)
                    @php
                        $isSelectedStaff = (string) old('staff_id', session('booking.staff_id')) === (string) $member->id;
                    @endphp
                    <div class="staff-select-card {{ $isSelectedStaff ? 'selected' : '' }}"
                         onclick="chooseStaff('{{ $member->id }}')"
                         data-staff-id="{{ $member->id }}"
                         style="border:1.5px solid var(--border);border-radius:var(--radius-md);padding:14px;cursor:pointer;background:var(--surface);display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;transition:all 0.18s ease;">
                        <x-avatar :user="$member" :size="48" :fontSize="16" />
                        <div>
                            <strong style="display:block;font-size:14px;color:var(--text);">{{ $member->name }}</strong>
                            <span style="font-size:11px;color:var(--muted);display:block;margin-top:2px;">{{ $member->roleLabel() }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Hidden/Accessible Native Select -->
            <select id="staff_id" name="staff_id" style="display:none;" onchange="syncStaffSelection(this.value)">
                <option value="">Any Available Barber (Fastest Availability)</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" {{ (string) old('staff_id', session('booking.staff_id')) === (string) $member->id ? 'selected' : '' }}>
                        {{ $member->name }}
                    </option>
                @endforeach
            </select>
            <small style="color:var(--muted);font-size:12px;margin-top:6px;display:block">
                Choose a specific barber or let us find anyone on duty at your selected time.
            </small>
        </div>

        <script>
            function chooseStaff(id) {
                var select = document.getElementById('staff_id');
                if (select) {
                    select.value = id;
                }
                document.querySelectorAll('.staff-select-card').forEach(function(card) {
                    if (card.getAttribute('data-staff-id') === String(id)) {
                        card.classList.add('selected');
                        card.style.borderColor = 'var(--primary)';
                        card.style.background = 'var(--primary-soft)';
                        card.style.boxShadow = '0 0 0 3px rgba(var(--primary-rgb), 0.14)';
                    } else {
                        card.classList.remove('selected');
                        card.style.borderColor = 'var(--border)';
                        card.style.background = 'var(--surface)';
                        card.style.boxShadow = 'none';
                    }
                });
            }

            function syncStaffSelection(id) {
                chooseStaff(id);
            }

            // Highlight initial selection
            document.addEventListener('DOMContentLoaded', function() {
                var currentVal = document.getElementById('staff_id').value;
                chooseStaff(currentVal);
            });
        </script>

        <div class="booking-actions">
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Services</a>
            <button type="submit" class="btn btn-primary">Continue to Date &amp; Time &rarr;</button>
        </div>
    </form>
</div>
@endsection

@extends('layouts.booking')

@section('title', 'Select Date & Time')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill active" title="2. Select Staff & Branch"></div>
        <div class="step-pill active" title="3. Select Date & Time"></div>
        <div class="step-pill" title="4. Your Details"></div>
    </div>

    <div class="booking-summary-pill">
        <div>
            <div class="title">{{ $service->name }} ({{ $service->duration_minutes }} min)</div>
            <div class="meta">{{ $branch->name }} @if($selectedStaff) &middot; with {{ $selectedStaff->name }} @else &middot; Any Available Barber @endif</div>
        </div>
        <div class="price">{{ $tenant->getSetting('currency_symbol', '$') }}{{ number_format($service->price_cents / 100, 2) }}</div>
    </div>

    <h1>Select Date &amp; Time</h1>
    <p>Choose an available appointment slot.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="field" style="margin-bottom:24px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <label style="margin:0;font-weight:700">Select Date</label>
            <div style="font-size:12px;color:var(--muted)">
                <label for="date_select" style="margin:0;font-size:12px;cursor:pointer;color:var(--primary);text-decoration:underline" onclick="document.getElementById('date_select').style.display = document.getElementById('date_select').style.display === 'none' ? 'block' : 'none'">
                    📅 Jump to date
                </label>
            </div>
        </div>

        {{-- Horizontal Scrollable Date Strip --}}
        <div class="date-strip-wrapper">
            <button type="button" class="date-strip-nav prev" onclick="scrollDateStrip(-1)" aria-label="Previous dates">&lsaquo;</button>
            <div class="date-strip" id="date-strip">
                @foreach ($dates as $d)
                    @php $isSelected = $selectedDate === $d['value']; @endphp
                    <button type="button" 
                            class="date-pill {{ $isSelected ? 'active' : '' }}" 
                            data-date="{{ $d['value'] }}"
                            onclick="changeDate('{{ $d['value'] }}')">
                        <span class="date-pill-day">{{ $d['day_name'] ?? \Carbon\Carbon::parse($d['value'])->format('D') }}</span>
                        <span class="date-pill-num">{{ $d['day_number'] ?? \Carbon\Carbon::parse($d['value'])->format('j') }}</span>
                        <span class="date-pill-month">{{ $d['month_name'] ?? \Carbon\Carbon::parse($d['value'])->format('M') }}</span>
                    </button>
                @endforeach
            </div>
            <button type="button" class="date-strip-nav next" onclick="scrollDateStrip(1)" aria-label="Next dates">&rsaquo;</button>
        </div>

        {{-- Optional Dropdown Selector --}}
        <select id="date_select" onchange="changeDate(this.value)" style="display:none;margin-top:6px">
            @foreach ($dates as $d)
                <option value="{{ $d['value'] }}" {{ $selectedDate === $d['value'] ? 'selected' : '' }}>
                    {{ $d['label'] }}
                </option>
            @endforeach
        </select>
    </div>

    <form id="datetime-form" method="POST" action="{{ route('booking.store-datetime', $tenant->slug) }}">
        @csrf
        <input type="hidden" name="date" value="{{ $selectedDate }}">
        <input type="hidden" name="end_time" id="end_time_input" value="{{ old('end_time') }}">
        <input type="hidden" name="timezone" id="timezone_input" value="{{ $timezone ?? '' }}">

        <div id="slot-error-msg" class="alert-error" style="display:none;margin-bottom:16px">
            Please select an appointment time slot to continue.
        </div>

        <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px">
                <label style="margin:0">Available Times for {{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</label>
                <span id="tz-info-label" style="font-size:11px;color:var(--muted)">Times shown in shop local time ({{ $timezone ?? $tenant->getSetting('timezone', config('app.timezone', 'UTC')) }})</span>
            </div>

            @php
                $morningSlots = [];
                $afternoonSlots = [];
                $eveningSlots = [];
                foreach ($availableSlots as $slot) {
                    $hour = (int) substr($slot['start'], 0, 2);
                    if ($hour < 12) {
                        $morningSlots[] = $slot;
                    } elseif ($hour < 17) {
                        $afternoonSlots[] = $slot;
                    } else {
                        $eveningSlots[] = $slot;
                    }
                }
            @endphp

            @if (!empty($availableSlots))
                {{-- Period Filter Tabs --}}
                <div class="time-period-tabs" id="period-tabs">
                    <button type="button" class="time-period-tab active" data-period="all" onclick="filterPeriod('all', this)">All Times (<span id="count-all">{{ count($availableSlots) }}</span>)</button>
                    @if(count($morningSlots) > 0)
                        <button type="button" class="time-period-tab" data-period="morning" onclick="filterPeriod('morning', this)">🌅 Morning (<span id="count-morning">{{ count($morningSlots) }}</span>)</button>
                    @endif
                    @if(count($afternoonSlots) > 0)
                        <button type="button" class="time-period-tab" data-period="afternoon" onclick="filterPeriod('afternoon', this)">☀️ Afternoon (<span id="count-afternoon">{{ count($afternoonSlots) }}</span>)</button>
                    @endif
                    @if(count($eveningSlots) > 0)
                        <button type="button" class="time-period-tab" data-period="evening" onclick="filterPeriod('evening', this)">🌙 Evening (<span id="count-evening">{{ count($eveningSlots) }}</span>)</button>
                    @endif
                </div>

                {{-- Morning Section --}}
                @if(count($morningSlots) > 0)
                    <div class="period-group" data-group="morning">
                        <div class="period-header">
                            <span>🌅 Morning</span>
                            <span class="period-badge">Before 12:00 PM</span>
                        </div>
                        <div class="time-grid">
                            @foreach($morningSlots as $slot)
                                @php $isOld = old('start_time') === $slot['start']; @endphp
                                <label class="time-slot {{ $isOld ? 'selected' : '' }}" data-period="morning" onclick="selectSlot(this, '{{ $slot['start'] }}', '{{ $slot['end'] }}')">
                                    <input type="radio" name="start_time" value="{{ $slot['start'] }}" required {{ $isOld ? 'checked' : '' }}>
                                    <span>{{ $slot['start'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Afternoon Section --}}
                @if(count($afternoonSlots) > 0)
                    <div class="period-group" data-group="afternoon">
                        <div class="period-header">
                            <span>☀️ Afternoon</span>
                            <span class="period-badge">12:00 PM – 5:00 PM</span>
                        </div>
                        <div class="time-grid">
                            @foreach($afternoonSlots as $slot)
                                @php $isOld = old('start_time') === $slot['start']; @endphp
                                <label class="time-slot {{ $isOld ? 'selected' : '' }}" data-period="afternoon" onclick="selectSlot(this, '{{ $slot['start'] }}', '{{ $slot['end'] }}')">
                                    <input type="radio" name="start_time" value="{{ $slot['start'] }}" required {{ $isOld ? 'checked' : '' }}>
                                    <span>{{ $slot['start'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Evening Section --}}
                @if(count($eveningSlots) > 0)
                    <div class="period-group" data-group="evening">
                        <div class="period-header">
                            <span>🌙 Evening</span>
                            <span class="period-badge">5:00 PM onwards</span>
                        </div>
                        <div class="time-grid">
                            @foreach($eveningSlots as $slot)
                                @php $isOld = old('start_time') === $slot['start']; @endphp
                                <label class="time-slot {{ $isOld ? 'selected' : '' }}" data-period="evening" onclick="selectSlot(this, '{{ $slot['start'] }}', '{{ $slot['end'] }}')">
                                    <input type="radio" name="start_time" value="{{ $slot['start'] }}" required {{ $isOld ? 'checked' : '' }}>
                                    <span>{{ $slot['start'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <div style="text-align:center;padding:36px 16px;background:#f8fafc;border-radius:10px;border:1px dashed var(--border)">
                    <div style="font-size:24px;margin-bottom:8px">📅</div>
                    <strong style="font-size:14px;display:block;margin-bottom:4px">No Available Times for this Date</strong>
                    <p style="margin:0 0 16px;font-size:13px;color:var(--muted)">All slots are currently booked or the shop is closed. You can pick another date or join the waitlist below.</p>
                    
                    <button type="button" onclick="document.getElementById('waitlist-modal').style.display='flex'" class="btn btn-secondary" style="font-size:12px;padding:6px 14px">
                        ⏳ Join Date Waitlist
                    </button>
                </div>
            @endif
        </div>

        <div class="booking-actions">
            <a href="{{ route('booking.select-staff', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Barber &amp; Branch</a>
            <button type="submit" id="continue-btn" class="btn btn-primary" {{ (empty($availableSlots) || !old('start_time')) ? 'disabled' : '' }}>Continue to Details &rarr;</button>
        </div>
    </form>
</div>

{{-- Waitlist Modal --}}
<div id="waitlist-modal" class="waitlist-modal-overlay">
    <div class="waitlist-modal-dialog">
        <h2 style="font-size:18px;font-weight:750;margin-bottom:6px">Join the Waitlist</h2>
        <p style="font-size:13px;color:var(--muted);margin-bottom:18px">
            If an appointment slot opens up on <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</strong> for <strong>{{ $service->name }}</strong>, we will notify you immediately.
        </p>

        <form method="POST" action="{{ route('booking.waitlist.join', $tenant->slug) }}">
            @csrf
            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
            <input type="hidden" name="service_id" value="{{ $service->id }}">
            @if($selectedStaff)
                <input type="hidden" name="staff_id" value="{{ $selectedStaff->id }}">
            @endif
            <input type="hidden" name="preferred_date" value="{{ $selectedDate }}">

            <div class="field" style="margin-bottom:12px">
                <label style="font-size:12px">Your Name</label>
                <input type="text" name="customer_name" required value="{{ auth()->user()?->name }}" placeholder="Full Name">
            </div>

            <div class="field" style="margin-bottom:12px">
                <label style="font-size:12px">Phone Number</label>
                <input type="tel" name="customer_phone" required placeholder="+1 555-0199">
            </div>

            <div class="field" style="margin-bottom:12px">
                <label style="font-size:12px">Email Address (optional)</label>
                <input type="email" name="customer_email" value="{{ auth()->user()?->email }}" placeholder="email@example.com">
            </div>

            <div class="field" style="margin-bottom:16px">
                <label style="font-size:12px">Notes / Preferred Time Range</label>
                <textarea name="notes" rows="2" placeholder="e.g. Afternoon preferred, anytime after 2pm..."></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px">
                <button type="button" onclick="document.getElementById('waitlist-modal').style.display='none'" class="btn btn-secondary" style="font-size:12px;padding:6px 12px">Cancel</button>
                <button type="submit" class="btn btn-primary" style="font-size:12px;padding:6px 14px">Submit to Waitlist</button>
            </div>
        </form>
    </div>
</div>

<script>
function selectSlot(element, start, end) {
    document.querySelectorAll('.time-slot').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');
    var radio = element.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
    }
    document.getElementById('end_time_input').value = end;
    var btn = document.getElementById('continue-btn');
    if (btn) btn.disabled = false;
    var errorMsg = document.getElementById('slot-error-msg');
    if (errorMsg) errorMsg.style.display = 'none';
}

function changeDate(val) {
    const tz = (window.Intl && Intl.DateTimeFormat) ? Intl.DateTimeFormat().resolvedOptions().timeZone : '';
    let url = '{{ route('booking.datetime', $tenant->slug) }}?date=' + encodeURIComponent(val);
    if (tz) {
        url += '&tz=' + encodeURIComponent(tz);
    }
    window.location.href = url;
}

function scrollDateStrip(dir) {
    var strip = document.getElementById('date-strip');
    if (strip) {
        strip.scrollBy({ left: dir * 200, behavior: 'smooth' });
    }
}

var currentActivePeriod = 'all';

function filterPeriod(period, btn) {
    currentActivePeriod = period;
    document.querySelectorAll('.time-period-tab').forEach(t => t.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('.period-group').forEach(group => {
        if (period === 'all' || group.getAttribute('data-group') === period) {
            group.style.display = '';
        } else {
            group.style.display = 'none';
        }
    });
}

function updatePeriodCounts() {
    var periods = ['morning', 'afternoon', 'evening'];
    var totalVisible = 0;

    periods.forEach(function(p) {
        var group = document.querySelector('.period-group[data-group="' + p + '"]');
        var tab = document.querySelector('.time-period-tab[data-period="' + p + '"]');
        var countEl = document.getElementById('count-' + p);
        if (group) {
            var visibleSlots = group.querySelectorAll('.time-slot:not([style*="display: none"])').length;
            totalVisible += visibleSlots;
            if (countEl) countEl.innerText = visibleSlots;
            if (visibleSlots === 0) {
                group.style.display = 'none';
                if (tab) tab.style.display = 'none';
            } else {
                if (currentActivePeriod === 'all' || currentActivePeriod === p) {
                    group.style.display = '';
                }
                if (tab) tab.style.display = '';
            }
        }
    });

    var countAll = document.getElementById('count-all');
    if (countAll) countAll.innerText = totalVisible;

    var tabsBar = document.getElementById('period-tabs');
    if (tabsBar && totalVisible === 0) {
        tabsBar.style.display = 'none';
    }
}

function filterPastSlotsForToday() {
    var clientTz = '';
    try {
        if (window.Intl && Intl.DateTimeFormat) {
            clientTz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        }
    } catch (e) {}

    if (clientTz) {
        document.cookie = 'client_timezone=' + encodeURIComponent(clientTz) + '; path=/; max-age=31536000; SameSite=Lax';
        var tzInput = document.getElementById('timezone_input');
        if (tzInput && !tzInput.value) {
            tzInput.value = clientTz;
        }
    }

    var selectedDate = "{{ $selectedDate }}";

    // Determine today's local date YYYY-MM-DD
    var now = new Date();
    var year = now.getFullYear();
    var month = String(now.getMonth() + 1).padStart(2, '0');
    var day = String(now.getDate()).padStart(2, '0');
    var localToday = year + '-' + month + '-' + day;

    // Current local time HH:mm
    var currentHours = String(now.getHours()).padStart(2, '0');
    var currentMinutes = String(now.getMinutes()).padStart(2, '0');
    var currentTime = currentHours + ':' + currentMinutes;

    var isToday = (selectedDate === localToday) || {{ !empty($dates[0]['is_today']) && $dates[0]['value'] === $selectedDate ? 'true' : 'false' }};

    if (isToday) {
        var slots = document.querySelectorAll('.time-slot');
        var visibleCount = 0;

        slots.forEach(function(slot) {
            var radio = slot.querySelector('input[name="start_time"]');
            if (radio) {
                var slotTime = radio.value;
                // Hide any slot whose start time has already passed today
                if (slotTime <= currentTime) {
                    slot.style.display = 'none';
                    radio.disabled = true;
                    if (slot.classList.contains('selected')) {
                        slot.classList.remove('selected');
                        var endInput = document.getElementById('end_time_input');
                        if (endInput) endInput.value = '';
                    }
                } else {
                    slot.style.display = '';
                    radio.disabled = false;
                    visibleCount++;
                }
            }
        });

        var continueBtn = document.getElementById('continue-btn');
        var emptyNotice = document.getElementById('client-empty-notice');

        if (slots.length > 0 && visibleCount === 0) {
            if (!emptyNotice) {
                emptyNotice = document.createElement('div');
                emptyNotice.id = 'client-empty-notice';
                emptyNotice.style.cssText = 'grid-column:1/-1;text-align:center;padding:32px 16px;background:#f8fafc;border-radius:10px;border:1px dashed var(--border)';
                emptyNotice.innerHTML = '<div style="font-size:24px;margin-bottom:8px">📅</div>' +
                    '<strong style="font-size:14px;display:block;margin-bottom:4px">No Available Times for this Date</strong>' +
                    '<p style="margin:0 0 16px;font-size:13px;color:var(--muted)">All slots have passed or are currently booked. You can pick another date or join the waitlist below.</p>' +
                    '<button type="button" onclick="document.getElementById(\'waitlist-modal\').style.display=\'flex\'" class="btn btn-secondary" style="font-size:12px;padding:6px 14px">⏳ Join Date Waitlist</button>';
                var formField = document.querySelector('#datetime-form .field');
                if (formField) formField.appendChild(emptyNotice);
            } else {
                emptyNotice.style.display = 'block';
            }
            if (continueBtn) continueBtn.disabled = true;
        } else if (emptyNotice) {
            emptyNotice.style.display = 'none';
        }
    } else {
        // Future dates: ensure all valid available slots are visible normally
        var allSlots = document.querySelectorAll('.time-slot');
        allSlots.forEach(function(slot) {
            slot.style.display = '';
            var radio = slot.querySelector('input[name="start_time"]');
            if (radio) radio.disabled = false;
        });
        var oldNotice = document.getElementById('client-empty-notice');
        if (oldNotice) oldNotice.style.display = 'none';
    }

    updatePeriodCounts();
}

document.addEventListener('DOMContentLoaded', function() {
    filterPastSlotsForToday();

    // Auto-scroll active date pill into view
    var activePill = document.querySelector('.date-pill.active');
    if (activePill) {
        activePill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }

    var dtForm = document.getElementById('datetime-form');
    if (dtForm) {
        dtForm.addEventListener('submit', function(e) {
            var selected = dtForm.querySelector('input[name="start_time"]:checked');
            if (!selected) {
                e.preventDefault();
                var errorMsg = document.getElementById('slot-error-msg');
                if (errorMsg) {
                    errorMsg.style.display = 'block';
                    errorMsg.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return false;
            }
        });
    }

    document.querySelectorAll('input[name="start_time"]').forEach(function(r) {
        r.addEventListener('invalid', function(e) {
            e.preventDefault();
            var errorMsg = document.getElementById('slot-error-msg');
            if (errorMsg) {
                errorMsg.style.display = 'block';
                errorMsg.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });
});
if (document.readyState === 'interactive' || document.readyState === 'complete') {
    filterPastSlotsForToday();
}
</script>
@endsection

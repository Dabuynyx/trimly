@php
    $updateAction = request()->is('workspace/*') ? url('/workspace/settings/business-hours') : route('settings.business-hours.update');
    $redirectUrl = request()->is('workspace/*') ? url('/workspace/settings/business-hours') : route('settings.business-hours.index');
@endphp

<form method="POST" action="{{ $updateAction }}" id="business-hours-form" style="margin-top:20px">
    @csrf
    @method('PUT')
    <input type="hidden" name="_redirect" value="{{ $redirectUrl }}">

    {{-- Consolidated Business Hours Bento Card --}}
    <section class="settings-bento-card" id="business-hours">
        <div class="settings-card-header" style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px">
            <div>
                <h2>Operating Hours &amp; Weekly Schedule</h2>
                <p>Configure business hours, opening/closing times, and weekly day-off closures for your branches.</p>
            </div>

            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                @if(count($branches) > 1)
                    <div style="display:flex;align-items:center;gap:10px">
                        <label for="branch_id" style="font-weight:600;font-size:12.5px;color:#475569;white-space:nowrap">Location:</label>
                        <select id="branch_id" name="branch_id" onchange="this.form.submit()" style="border-radius:8px;height:38px;padding:0 12px;font-size:12.5px;border-color:#cbd5e1;background:#ffffff;font-weight:600;color:#0f172a">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif(count($branches) === 1)
                    <input type="hidden" name="branch_id" value="{{ $branches->first()->id }}">
                @endif

                <button type="submit" form="business-hours-form" class="primary-button" style="padding:8px 18px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 1px 2px rgba(0,0,0,0.05)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span>Save Hours</span>
                </button>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:10px;margin-top:16px">
            @foreach ($days as $key => $label)
                @php
                    $hour = $hours->get($key);
                    $isClosed = $hour?->is_closed ?? false;
                    $openTime = $hour?->open_time ? \Carbon\Carbon::parse($hour->open_time)->format('H:i') : '';
                    $closeTime = $hour?->close_time ? \Carbon\Carbon::parse($hour->close_time)->format('H:i') : '';
                @endphp
                <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#f8fafc;border-radius:12px;border:1px solid #eef2f6;flex-wrap:wrap;gap:12px">
                    <div style="min-width:120px;font-size:13px;font-weight:700;color:#0f172a">
                        {{ $label }}
                    </div>

                    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
                        {{-- iOS Toggle for Closed Status --}}
                        <div style="display:flex;align-items:center;gap:10px">
                            <span style="font-size:12px;font-weight:600;color:#64748b">Closed</span>
                            <label class="settings-ios-toggle">
                                <input type="hidden" name="hours[{{ $key }}][is_closed]" value="0">
                                <input type="checkbox" name="hours[{{ $key }}][is_closed]" value="1" {{ $isClosed ? 'checked' : '' }} onchange="toggleDayTimes(this, '{{ $key }}')">
                                <span class="toggle-track">
                                    <span class="toggle-thumb"></span>
                                </span>
                            </label>
                        </div>

                        {{-- Time Input Slots --}}
                        <div class="day-time-row" id="day-times-{{ $key }}" style="display:flex;align-items:center;gap:10px;opacity:{{ $isClosed ? '0.5' : '1' }};transition:opacity 0.2s ease">
                            <input
                                type="time"
                                id="open-time-{{ $key }}"
                                name="hours[{{ $key }}][open_time]"
                                value="{{ $openTime }}"
                                style="height:42px;padding:0 12px;border:1px solid #cbd5e1;border-radius:10px;background:{{ $isClosed ? '#f1f5f9' : 'white' }};font-size:13px;color:#0f172a;outline:none"
                            >
                            <span style="color:#94a3b8;font-size:12px;font-weight:500">to</span>
                            <input
                                type="time"
                                id="close-time-{{ $key }}"
                                name="hours[{{ $key }}][close_time]"
                                value="{{ $closeTime }}"
                                style="height:42px;padding:0 12px;border:1px solid #cbd5e1;border-radius:10px;background:{{ $isClosed ? '#f1f5f9' : 'white' }};font-size:13px;color:#0f172a;outline:none"
                            >
                        </div>
                    </div>

                    <input type="hidden" name="hours[{{ $key }}][day_of_week]" value="{{ $key }}">
                </div>
            @endforeach
        </div>

        <div class="form-actions" style="margin-top:24px;padding-top:18px;border-top:1px solid #f1f3f7">
            <button type="submit" class="primary-button" style="padding:10px 24px;font-size:13px;font-weight:600;border-radius:10px;box-shadow:0 1px 2px 0 rgba(0,0,0,0.05)">Save Business Hours</button>
        </div>
    </section>
</form>

<script>
function toggleDayTimes(checkbox, key) {
    var row = document.getElementById('day-times-' + key);
    if (!row) return;

    var openInput = document.getElementById('open-time-' + key);
    var closeInput = document.getElementById('close-time-' + key);

    if (checkbox.checked) {
        row.style.opacity = '0.5';
        if (openInput) openInput.style.background = '#f1f5f9';
        if (closeInput) closeInput.style.background = '#f1f5f9';
    } else {
        row.style.opacity = '1';
        if (openInput) openInput.style.background = 'white';
        if (closeInput) closeInput.style.background = 'white';
    }
}
</script>

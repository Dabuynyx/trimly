@extends('layouts.app')

@section('title', 'Recycle Bin')
@section('heading', 'Recycle Bin')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Restore deleted items or remove them permanently.</p>
    </div>
    @if ($counts['all'] > 0)
        <form method="POST" action="{{ route('workspace.recycle-bin.empty') }}" onsubmit="return confirm('Permanently empty the {{ $tab === 'all' ? 'entire Recycle Bin' : ($tab . ' bin') }}? This action cannot be undone.');" style="margin:0">
            @csrf
            @method('DELETE')
            <input type="hidden" name="tab" value="{{ $tab }}">
            <button type="submit" class="danger-action" style="padding:8px 16px;border-radius:10px;border:1px solid #fee2e2;background:#fef2f2;color:#dc2626;font-size:13px;font-weight:600;display:inline-flex;align-items:center;gap:6px;cursor:pointer">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    <line x1="10" y1="11" x2="10" y2="17"></line>
                    <line x1="14" y1="11" x2="14" y2="17"></line>
                </svg>
                Empty {{ $tab === 'all' ? 'Bin' : ucfirst($tab) }}
            </button>
        </form>
    @endif
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="error">{{ session('error') }}</div>
@endif

{{-- Segmented Navigation Tabs --}}
<div style="display:flex;align-items:center;gap:6px;margin-bottom:16px;overflow-x:auto;padding-bottom:4px">
    @php
        $navTabs = [
            'all' => ['label' => 'All Items', 'icon' => '🗑️'],
            'appointments' => ['label' => 'Appointments', 'icon' => '◷'],
            'customers' => ['label' => 'Customers', 'icon' => '♙'],
            'services' => ['label' => 'Services', 'icon' => '✂'],
            'staff' => ['label' => 'Staff', 'icon' => '▣'],
            'branches' => ['label' => 'Branches', 'icon' => '▤'],
        ];
    @endphp

    @foreach ($navTabs as $tabKey => $tabConfig)
        @php
            $isActive = $tab === $tabKey;
            $count = $counts[$tabKey] ?? 0;
        @endphp
        <a href="{{ route('workspace.recycle-bin.index', ['tab' => $tabKey]) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;transition:all 0.15s;{{ $isActive ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            <span style="font-size:13px">{{ $tabConfig['icon'] }}</span>
            <span>{{ $tabConfig['label'] }}</span>
            <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ $isActive ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">
                {{ $count }}
            </span>
        </a>
    @endforeach
</div>

<section class="panel branch-panel">
    {{-- Search Filter --}}
    <form method="GET" action="{{ route('workspace.recycle-bin.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:20px">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div style="flex:1;min-width:220px">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search deleted items..."
                style="width:100%;height:40px;padding:0 14px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
            >
        </div>
        <button type="submit" class="primary-button" style="min-height:40px;padding:0 18px">Filter</button>
        @if ($search !== '')
            <a href="{{ route('workspace.recycle-bin.index', ['tab' => $tab]) }}" class="secondary-button" style="min-height:40px;padding:0 14px">Clear</a>
        @endif
    </form>

    @if ($items->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        @if ($tab === 'all')
                            <th style="width:120px">Category</th>
                            <th>Item Name / Details</th>
                            <th>Original Context</th>
                        @elseif ($tab === 'appointments')
                            <th>Date & Time</th>
                            <th>Customer</th>
                            <th>Staff & Service</th>
                            <th>Branch</th>
                        @elseif ($tab === 'customers')
                            <th>Customer</th>
                            <th>Email & Phone</th>
                            <th>Branch</th>
                        @elseif ($tab === 'services')
                            <th>Service</th>
                            <th>Duration & Price</th>
                            <th>Branch</th>
                        @elseif ($tab === 'staff')
                            <th>Member</th>
                            <th>Email</th>
                            <th>Role & Branch</th>
                        @elseif ($tab === 'branches')
                            <th>Branch Name</th>
                            <th>Address & Phone</th>
                            <th>Slug</th>
                        @endif
                        <th>Deleted Date</th>
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($tab === 'all')
                        @foreach ($items as $entry)
                            <tr>
                                <td>
                                    <span style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;text-transform:uppercase;padding:3px 8px;border-radius:6px;background:#f1f5f9;color:#475569">
                                        <span>{{ $entry->type_icon }}</span>
                                        {{ $entry->type_label }}
                                    </span>
                                </td>
                                <td>
                                    <strong>{{ $entry->title }}</strong>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ $entry->subtitle }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $entry->deleted_at ? \Carbon\Carbon::parse($entry->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', [$entry->type, $entry->id]) }}" style="display:inline" onsubmit="return confirm('Restore this {{ strtolower($entry->type_label) }} back to active?');">
                                            @csrf
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('workspace.recycle-bin.force-destroy', [$entry->type, $entry->id]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this item? This action CANNOT be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Delete Permanently
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @elseif ($tab === 'appointments')
                        @foreach ($items as $appointment)
                            <tr>
                                <td>
                                    <strong>{{ $appointment->date ? \Carbon\Carbon::parse($appointment->date)->format('M j, Y') : '—' }}</strong>
                                    <div class="branch-contact">
                                        {{ $appointment->start_time ? \Carbon\Carbon::parse($appointment->start_time)->format('H:i') : '' }}
                                        @if ($appointment->end_time) - {{ \Carbon\Carbon::parse($appointment->end_time)->format('H:i') }} @endif
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $appointment->customer?->name ?? 'Deleted Customer' }}</strong>
                                    <div class="branch-contact">{{ $appointment->customer?->phone ?? $appointment->customer?->email ?? '' }}</div>
                                </td>
                                <td>
                                    <strong>{{ $appointment->service?->name ?? 'Deleted Service' }}</strong>
                                    <div class="branch-contact">with {{ $appointment->staff?->name ?? 'Any Staff' }}</div>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ $appointment->branch?->name ?? 'Default' }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $appointment->deleted_at ? \Carbon\Carbon::parse($appointment->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', ['appointments', $appointment->id]) }}" style="display:inline" onsubmit="return confirm('Restore this appointment back to your active schedule?');">
                                            @csrf
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('workspace.recycle-bin.force-destroy', ['appointments', $appointment->id]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this appointment? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Delete Permanently
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @elseif ($tab === 'customers')
                        @foreach ($items as $customer)
                            <tr>
                                <td>
                                    <strong>{{ $customer->name }}</strong>
                                </td>
                                <td>
                                    <div class="branch-contact">{{ $customer->email ?: 'No email' }}</div>
                                    <small>{{ $customer->phone ?: 'No phone' }}</small>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ $customer->branch?->name ?? 'All Branches' }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $customer->deleted_at ? \Carbon\Carbon::parse($customer->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', ['customers', $customer->id]) }}" style="display:inline" onsubmit="return confirm('Restore this customer back to active?');">
                                            @csrf
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('workspace.recycle-bin.force-destroy', ['customers', $customer->id]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this customer? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Delete Permanently
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @elseif ($tab === 'services')
                        @foreach ($items as $service)
                            <tr>
                                <td>
                                    <strong>{{ $service->name }}</strong>
                                    @if ($service->description)
                                        <div class="branch-contact" style="font-size:12px;color:#64748b">{{ \Illuminate\Support\Str::limit($service->description, 50) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        ${{ number_format($service->price_cents / 100, 2) }} · {{ $service->duration_minutes }} mins
                                    </span>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ $service->branch?->name ?? 'All Branches' }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $service->deleted_at ? \Carbon\Carbon::parse($service->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', ['services', $service->id]) }}" style="display:inline" onsubmit="return confirm('Restore this service back to your catalog?');">
                                            @csrf
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('workspace.recycle-bin.force-destroy', ['services', $service->id]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this service? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Delete Permanently
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @elseif ($tab === 'staff')
                        @foreach ($items as $member)
                            <tr>
                                <td>
                                    <strong>{{ $member->name }}</strong>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ $member->email }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ ucfirst($member->role) }} · {{ $member->branch?->name ?? 'Unassigned' }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $member->deleted_at ? \Carbon\Carbon::parse($member->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', ['staff', $member->id]) }}" style="display:inline" onsubmit="return confirm('Restore this team member back to your active staff?');">
                                            @csrf
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('workspace.recycle-bin.force-destroy', ['staff', $member->id]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this team member? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Delete Permanently
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @elseif ($tab === 'branches')
                        @foreach ($items as $branch)
                            <tr>
                                <td>
                                    <strong>{{ $branch->name }}</strong>
                                </td>
                                <td>
                                    <span class="branch-contact">{{ $branch->address ?: 'No address' }}</span>
                                    <small>{{ $branch->phone ?: 'No phone' }}</small>
                                </td>
                                <td>
                                    <span class="branch-contact">/{{ $branch->slug }}</span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $branch->deleted_at ? \Carbon\Carbon::parse($branch->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', ['branches', $branch->id]) }}" style="display:inline" onsubmit="return confirm('Restore this branch back to your locations?');">
                                            @csrf
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('workspace.recycle-bin.force-destroy', ['branches', $branch->id]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this branch? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab }}">
                                            <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">
                                                Delete Permanently
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $items->links() }}
        </div>
    @elseif ($search !== '')
        <div class="branch-empty">
            <div class="empty-icon">🔍</div>
            <h3>No matching items found</h3>
            <p>No deleted items matched "{{ $search }}".</p>
            <a href="{{ route('workspace.recycle-bin.index', ['tab' => $tab]) }}" class="secondary-button">Clear Search</a>
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">🗑️</div>
            <h3>Recycle Bin is empty</h3>
            <p>There are no deleted {{ $tab === 'all' ? 'items' : $tab }} in the bin. Normal deletes will move items here so you can safely restore them whenever needed.</p>
        </div>
    @endif
</section>
@endsection

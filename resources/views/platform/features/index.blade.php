@extends('platform.layouts.app')

@section('title', 'Features')
@section('heading', 'Feature Management')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage feature availability across Trimly clients.</p>
    </div>
</div>

<section class="panel branch-panel">
    @if ($tenants->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        @foreach ($availableFeatures as $key => $label)
                            <th style="text-align:center">{{ $label }}</th>
                        @endforeach
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $tenant->name }}</strong>
                                        <span>{{ $tenant->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            @foreach ($availableFeatures as $key => $label)
                                @php
                                    $enabled = $tenantFeatures[$tenant->id][$key]?->enabled ?? true;
                                @endphp
                                <td style="text-align:center">
                                    <span class="status-badge {{ $enabled ? 'active' : 'inactive' }}">
                                        <span></span>
                                        {{ $enabled ? 'On' : 'Off' }}
                                    </span>
                                </td>
                            @endforeach
                            <td>
                                <div class="branch-actions">
                                    <form method="POST" action="{{ route('platform.features.update', $tenant) }}" style="display:inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="secondary-button" style="font-size:9px;padding:4px 10px">Manage</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $tenants->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">⚙</div>
            <h3>No clients yet</h3>
            <p>Provision a client to manage features.</p>
            <a href="{{ route('platform.clients.create') }}" class="primary-button">Provision Client</a>
        </div>
    @endif
</section>
@endsection

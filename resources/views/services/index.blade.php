@extends('layouts.app')

@section('title', 'Services')
@section('heading', 'Services')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your service catalog.</p>
    </div>
    <a href="{{ route('services.create') }}" class="primary-button">
        <span>+</span> New Service
    </a>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
    @if ($services->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($service->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $service->name }}</strong>
                                        <span>{{ $service->description ? Str::limit($service->description, 40) : '' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $service->duration_minutes }} min
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    ${{ number_format($service->price_cents / 100, 2) }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $service->branch?->name ?? 'All branches' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $service->status === 'active' ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ ucfirst($service->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="branch-actions">
                                    <form method="POST" action="{{ route('services.toggle', $service) }}" style="display:inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit">
                                            {{ $service->status === 'active' ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('services.edit', $service) }}">Edit</a>
                                    <form method="POST" action="{{ route('services.destroy', $service) }}" style="display:inline" onsubmit="return confirm('Archive this service?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger-action">Archive</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $services->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">✂</div>
            <h3>No services yet</h3>
            <p>Create your first service to get started.</p>
            <a href="{{ route('services.create') }}" class="primary-button">New Service</a>
        </div>
    @endif
</section>
@endsection

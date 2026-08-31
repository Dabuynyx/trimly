@extends('layouts.app')

@section('title', 'Reports')
@section('heading', 'Reports')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Business insights and performance.</p>
    </div>
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('reports.index') }}" class="form-section">
        <div class="form-grid" style="margin-bottom:20px">
            <div class="field">
                <label for="date_from">From</label>
                <input
                    id="date_from"
                    type="date"
                    name="date_from"
                    value="{{ $dateFrom }}"
                >
            </div>
            <div class="field">
                <label for="date_to">To</label>
                <input
                    id="date_to"
                    type="date"
                    name="date_to"
                    value="{{ $dateTo }}"
                >
            </div>
        </div>
        <button type="submit" class="primary-button">Update report</button>
    </form>

    <div class="stats-grid" style="margin-top:20px">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Branches</span>
                <span class="stat-icon purple">▣</span>
            </div>
            <div class="stat-value">{{ $branchCount }}</div>
            <div class="stat-foot">Active locations</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Team members</span>
                <span class="stat-icon blue">♙</span>
            </div>
            <div class="stat-value">{{ $staffCount }}</div>
            <div class="stat-foot">Active staff</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Customers</span>
                <span class="stat-icon green">♙</span>
            </div>
            <div class="stat-value">{{ $customerCount }}</div>
            <div class="stat-foot">Total customers</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Appointments</span>
                <span class="stat-icon orange">◷</span>
            </div>
            <div class="stat-value">{{ $appointmentCount }}</div>
            <div class="stat-foot">In selected period</div>
        </div>
    </div>

    <div class="dashboard-grid" style="margin-top:16px">
        <section class="panel">
            <div class="panel-header">
                <div>
                    <h2>Revenue</h2>
                    <p>Total paid revenue in selected period.</p>
                </div>
            </div>
            <div style="padding:20px 0">
                <div class="stat-value" style="font-size:36px;color:#258352">
                    ${{ number_format($revenue / 100, 2) }}
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header">
                <div>
                    <h2>Branch performance</h2>
                    <p>Appointments and revenue by branch.</p>
                </div>
            </div>
            <div class="branch-table-wrap">
                <table class="branch-table">
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Appointments</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($branchPerformance as $branch)
                            <tr>
                                <td><strong>{{ $branch->name }}</strong></td>
                                <td>{{ $branch->appointment_count }}</td>
                                <td>${{ number_format(($branch->revenue ?? 0) / 100, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</section>
@endsection

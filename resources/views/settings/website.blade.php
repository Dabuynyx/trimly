@extends('layouts.app')

@section('title', 'Website Settings & Visual Builder')
@section('heading', 'Settings')

@section('content')
<div class="form-page" style="max-width:1160px;margin:0 auto">
    @include('settings._nav')

    @if ($errors->any())
        <div class="error" style="margin-bottom:20px;border-radius:12px;padding:16px 20px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="success-message" style="margin-bottom:20px;border-radius:12px;padding:16px 20px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:600">
            {{ session('success') }}
        </div>
    @endif

    @php
        $isWorkspace = request()->is('workspace/*');
        $updateAction = $isWorkspace ? url('/workspace/settings/website') : route('settings.website.update');
        $uploadMediaAction = $isWorkspace ? url('/workspace/settings/website/media') : route('settings.website.media.upload');
        $publicWebsiteUrl = route('tenant.website', $tenant->slug);
    @endphp

    @include('settings._website-form')
</div>

@include('settings._website-script')
@endsection

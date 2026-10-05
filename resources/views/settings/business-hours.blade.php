@extends('layouts.app')

@section('title', 'Business Hours')
@section('heading', 'Settings')

@section('content')
<div class="form-page" style="max-width:1100px;margin:0 auto">
    @include('settings._nav')

    @if ($errors->any())
        <div class="error" style="margin-bottom:20px;border-radius:12px;padding:16px 20px">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="success-message" style="margin-bottom:20px;border-radius:12px;padding:16px 20px">{{ session('success') }}</div>
    @endif

    @include('settings._business-hours-form')
</div>
@endsection

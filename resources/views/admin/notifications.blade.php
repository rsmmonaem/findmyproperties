@php
    $isAdmin = auth()->user()?->is_platform_admin === true;
@endphp

@if ($isAdmin)
    @extends('layouts.admin')
    @section('title', 'Notification Center — findmyproperties.xyz')
    @section('page_title', 'Notification Center')
    @section('page_subtitle', 'In-app governance, CRM lead alerts, KYC updates, and commission notices.')
    @section('content')
        @include('admin.partials_notifications_body')
    @endsection
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Notifications — findmyproperties.xyz</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body { background: #F8F9FC; color: #191C1E; font-family: 'Inter', sans-serif; }
            .shadcn-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 0.75rem; }
            .shadcn-btn { display: inline-flex; align-items: center; gap: 0.375rem; border-radius: 0.5rem; padding: 0.5rem 0.875rem; font-size: 0.8125rem; font-weight: 600; cursor: pointer; }
            .shadcn-btn-primary { background: #00A859; color: #fff; border: 1px solid #00A859; }
            .shadcn-btn-secondary { background: #fff; color: #191C1E; border: 1px solid #CBD5E1; }
            .shadcn-badge { display: inline-flex; align-items: center; border-radius: 9999px; padding: 0.1875rem 0.625rem; font-size: 0.75rem; font-weight: 600; }
            .badge-emerald { background: #DCFCE7; color: #006D38; }
            .badge-slate { background: #F1F5F9; color: #334155; }
        </style>
    </head>
    <body class="min-h-screen">
        <header class="border-b border-slate-200 bg-white">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.jpg') }}" alt="FindMyProperties.xyz" class="h-9 w-9 rounded-lg object-cover border border-slate-200">
                    <span class="font-bold text-base tracking-tight">findmyproperties<span class="text-[#00A859]">.xyz</span></span>
                </a>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <a href="{{ route('ads.campaigns.index') }}" class="text-slate-600 hover:text-[#006D38]">Ad Studio</a>
                    <a href="{{ url('/') }}" class="shadcn-btn shadcn-btn-secondary">Portal Home</a>
                </div>
            </div>
        </header>
        <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Notification Center</h1>
                <p class="text-sm text-slate-500">Stay up to date on leads, verification reviews, native ads, and commissions.</p>
            </div>
            @if (session('success'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#006D38]">{{ session('success') }}</div>
            @endif
            @include('admin.partials_notifications_body')
        </main>
    </body>
    </html>
@endif

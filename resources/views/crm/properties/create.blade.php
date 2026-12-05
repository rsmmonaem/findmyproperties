@extends('layouts.workspace')

@section('title', 'Create Property — Seller CRM')
@section('page_title', 'Publish New Property')
@section('page_subtitle', $organization->name.' · Add verified specs, media & attributes')

@section('header_actions')
    <a href="{{ route('crm.properties.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
        ← Back to Listings
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('crm.properties.store') }}" enctype="multipart/form-data">
        @csrf
        @include('crm.properties._form')
    </form>
@endsection

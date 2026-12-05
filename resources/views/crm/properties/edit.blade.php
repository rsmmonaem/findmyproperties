@extends('layouts.workspace')

@section('title', 'Edit '.$property->reference_code.' — Seller CRM')
@section('page_title', 'Edit Property · '.$property->reference_code)
@section('page_subtitle', $property->title)

@section('header_actions')
    <a href="{{ route('crm.properties.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
        ← Back to Listings
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('crm.properties.update', $property) }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        @include('crm.properties._form')
    </form>
@endsection

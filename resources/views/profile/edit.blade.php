@extends('layouts.app')

@section('page_title', 'Profil Saya')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="p-6 bg-white border border-slate-200 shadow-sm rounded-2xl">
        <div class="max-w-xl">
            @include('profile.partials.update-profile-information-form')
        </div>
    </div>

    <div class="p-6 bg-white border border-slate-200 shadow-sm rounded-2xl">
        <div class="max-w-xl">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    <div class="p-6 bg-white border border-slate-200 shadow-sm rounded-2xl">
        <div class="max-w-xl">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Register Driver — GeoTrack Cargo Fleet')

@section('content')
<div class="flex min-h-[calc(100vh-64px)] items-center justify-center px-4 py-8">
    <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 class="text-xl font-bold text-slate-900">Register Fleet Driver</h1>
        <p class="mt-1 mb-6 text-sm text-slate-500">
            Create your driver account to transmit dash-cam telemetry and place/receive Fleet Dispatch &amp; peer driver calls.
        </p>

        @if($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('driver.register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="name">Driver Full Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus placeholder="e.g. Alex Mercer"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="vehicle_code">Assigned Vehicle / Truck ID</label>
                <input type="text" id="vehicle_code" name="vehicle_code" value="{{ old('vehicle_code') }}" required placeholder="e.g. TRK-412"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="email">Driver Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="driver@fleet.local"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="password">Password (min 6 chars)</label>
                <input type="password" id="password" name="password" required minlength="6"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="password_confirmation">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <button type="submit" class="w-full cursor-pointer rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                Create Driver Account
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">
            Already registered?
            <a href="{{ route('driver.login') }}" class="font-semibold text-blue-600 hover:underline">Sign In</a>
        </p>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Admin Login — GeoTrack Cargo Fleet')

@section('content')
<div class="flex min-h-[calc(100vh-64px)] items-center justify-center px-4 py-8">
    <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 class="text-xl font-bold text-slate-900">Admin Fleet Console</h1>
        <p class="mt-1 mb-6 text-sm text-slate-500">
            Sign in to monitor live cargo locations, routes, and dash-cam feeds.
        </p>

        @if($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="email">Admin Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', 'admin@fleet.local') }}" required autofocus
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="password">Password</label>
                <input type="password" id="password" name="password" required
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-2 text-xs font-medium text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                    Keep me signed in
                </label>
            </div>

            <button type="submit" class="w-full cursor-pointer rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                Sign In to Fleet Panel
            </button>
        </form>

        <div class="mt-5 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-600">
            Default Admin: <code class="rounded bg-slate-200/70 px-1.5 py-0.5 font-mono text-slate-800">admin@fleet.local</code> /
            <code class="rounded bg-slate-200/70 px-1.5 py-0.5 font-mono text-slate-800">admin12345</code>
        </div>
    </div>
</div>
@endsection

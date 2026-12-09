@extends('layouts.auth')

@section('title', 'Masuk - ' . config('app.name', 'SmartHRIS'))

@section('content')
{{-- Soft ambient gradient di latar belakang --}}
<div class="pointer-events-none fixed -top-32 -left-32 h-[420px] w-[420px] rounded-full bg-sky-200/50 blur-3xl"></div>
<div class="pointer-events-none fixed -bottom-32 -right-24 h-[460px] w-[460px] rounded-full bg-blue-300/45 blur-3xl"></div>
<div class="pointer-events-none fixed bottom-10 right-28 h-[320px] w-[320px] rounded-full bg-cyan-200/40 blur-3xl"></div>

<div class="relative z-10 w-full max-w-[440px]">
    <div class="rounded-2xl border border-slate-200/80 bg-white px-8 py-9 shadow-[0_20px_50px_rgba(15,23,42,0.06)]">
        {{-- Header Brand --}}
        <div class="text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#0038a8] text-white shadow-sm">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="4" width="6" height="6" rx="1"></rect>
                    <rect x="14" y="14" width="6" height="6" rx="1"></rect>
                    <path d="M10 7h4v7"></path>
                    <path d="M7 10v4h7"></path>
                </svg>
            </div>

            <h1 class="mt-3.5 text-2xl font-bold tracking-tight text-slate-900">SmartHRIS</h1>
            <p class="mt-1 text-xs text-slate-500">Portal Manajemen Kinerja &amp; Bottleneck Tracking Pegawai</p>
        </div>

        <div class="my-6 border-t border-slate-100"></div>

        {{-- Judul Form --}}
        <div class="mb-5">
            <h2 class="text-base font-bold text-slate-900">Masuk ke Akun Anda</h2>
            <p class="mt-0.5 text-xs text-slate-500">Masukkan NIK pegawai atau email institusi resmi Anda untuk melanjutkan.</p>
        </div>

        {{-- Pesan Status / Error Validasi / Auth --}}
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Form Login --}}
        @php
            $loginAction = \Illuminate\Support\Facades\Route::has('login.store')
                ? route('login.store')
                : route('login');
        @endphp

        <form method="POST" action="{{ $loginAction }}" class="space-y-4">
            @csrf

            {{-- NIK / Email --}}
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-800">
                    NIK Pegawai atau Email Institusi Resmi
                </label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                        </svg>
                    </span>
                    <input
                        id="email"
                        name="email"
                        type="text"
                        required
                        autofocus
                        autocomplete="username"
                        value="{{ old('email') }}"
                        placeholder="budi.santoso@smartcorp.id"
                        class="block w-full rounded-lg border border-slate-200 bg-slate-50/70 py-2.5 pr-3.5 pl-10 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-[#0038a8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/15"
                    />
                </div>
            </div>

            {{-- Kata Sandi --}}
            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold text-slate-800">
                        Kata Sandi
                    </label>
                    @if (\Illuminate\Support\Facades\Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#0038a8] hover:underline">
                            Lupa Kata Sandi?
                        </a>
                    @else
                        <a href="#" class="text-xs font-medium text-[#0038a8] hover:underline">
                            Lupa Kata Sandi?
                        </a>
                    @endif
                </div>

                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </span>

                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••••••••"
                        class="block w-full rounded-lg border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-10 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-[#0038a8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/15"
                    />

                    <button
                        type="button"
                        id="togglePassword"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none"
                    >
                        <svg id="eyeIcon" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Remember Me --}}
            <div class="pt-0.5">
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600 select-none">
                    <input
                        id="remember"
                        type="checkbox"
                        name="remember"
                        {{ old('remember') ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-slate-300 text-[#0038a8] focus:ring-[#0038a8]"
                    />
                    <span>Ingat sesi perangkat ini (30 hari kerja)</span>
                </label>
            </div>

            {{-- Tombol Submit --}}
            <button
                type="submit"
                class="mt-2 flex w-full items-center justify-center gap-2 rounded-lg bg-[#0038a8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#002c85] focus:outline-none focus:ring-2 focus:ring-[#0038a8] focus:ring-offset-2"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                <span>Masuk ke Sistem</span>
            </button>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            });
        }
    });
</script>
@endsection
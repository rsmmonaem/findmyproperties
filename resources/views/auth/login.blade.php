<!DOCTYPE html>
<html class="scroll-smooth" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign In — findmyproperties.xyz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8F9FC] font-sans text-[#191C1E] antialiased flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-5xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        {{-- Brand & Trust Column --}}
        <div class="lg:col-span-6 space-y-6" data-motion-hero>
            <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                <img src="/images/logo.jpg" alt="findmyproperties.xyz" class="w-11 h-11 rounded-xl object-cover ring-1 ring-slate-200 shadow-sm">
                <div>
                    <span class="font-display text-xl font-bold tracking-tight text-[#191C1E]">findmyproperties<span class="text-[#00A859]">.xyz</span></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Bangladesh Property & CRM Cloud</p>
                </div>
            </a>

            <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#191C1E] leading-tight">
                One account across <span class="text-[#00A859]">Buyer</span>, <span class="text-[#7F5700]">Seller CRM</span>, and <span class="text-[#E01E26]">Agent Network</span>.
            </h1>

            <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                Sign in with your email or Bangladesh mobile number to manage saved properties, multi-tenant seller pipelines, or verified broker commissions.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[#00A859] text-[20px]">verified_user</span>
                    <p class="mt-1.5 text-xs font-semibold text-[#191C1E]">Tenant Isolated</p>
                    <p class="text-[11px] text-slate-500">Strict per-organization RBAC</p>
                </div>
                <div class="rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[#F2A900] text-[20px]">swap_horiz</span>
                    <p class="mt-1.5 text-xs font-semibold text-[#191C1E]">Instant Mode Switch</p>
                    <p class="text-[11px] text-slate-500">Buyer · Seller · Agent</p>
                </div>
                <div class="rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[#E01E26] text-[20px]">receipt_long</span>
                    <p class="mt-1.5 text-xs font-semibold text-[#191C1E]">Append-Only Ledger</p>
                    <p class="text-[11px] text-slate-500">Auditable deals & payouts</p>
                </div>
            </div>
        </div>

        {{-- Sign In Card --}}
        <div class="lg:col-span-6" data-motion-hero>
            <div class="rounded-2xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-sm" x-data="{ loginVal: '{{ old('login') }}', passVal: '' }">
                <div class="mb-6">
                    <h2 class="font-display text-xl font-bold text-[#191C1E]">Sign in to your workspace</h2>
                    <p class="text-xs text-slate-500 mt-1">Enter your registered email address or phone number.</p>
                </div>

                @if(session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-[#006D38]">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-[#B8141B]">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="login" class="block text-xs font-semibold text-slate-700 mb-1.5">Email or Phone Number</label>
                        <input
                            id="login"
                            name="login"
                            type="text"
                            x-model="loginVal"
                            required
                            autofocus
                            placeholder="seller@findmyproperties.xyz or +88017..."
                            class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#191C1E] placeholder:text-slate-400 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            x-model="passVal"
                            required
                            placeholder="••••••••"
                            class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#191C1E] placeholder:text-slate-400 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#00A859] focus:ring-[#00A859]">
                            <span>Keep me signed in</span>
                        </label>
                        <a href="{{ route('register') }}" class="font-semibold text-[#00A859] hover:text-[#006D38]">Create account →</a>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <span>Sign In</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                </form>

                {{-- Demo Persona Quick-Fill Helpers --}}
                @if(app()->environment('local', 'testing'))
                    <div class="mt-6 pt-5 border-t border-slate-100">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Quick Fill Demo Accounts</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="loginVal='seller@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 text-left text-[11px] transition-colors">
                                <span class="font-semibold text-[#191C1E] block">Seller Owner</span>
                                <span class="text-slate-500">Concord CRM</span>
                            </button>
                            <button type="button" @click="loginVal='employee@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 text-left text-[11px] transition-colors">
                                <span class="font-semibold text-[#191C1E] block">Sales Executive</span>
                                <span class="text-slate-500">Assigned Leads</span>
                            </button>
                            <button type="button" @click="loginVal='agent@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-amber-50 hover:border-amber-200 text-left text-[11px] transition-colors">
                                <span class="font-semibold text-[#191C1E] block">Licensed Agent</span>
                                <span class="text-slate-500">Broker Network</span>
                            </button>
                            <button type="button" @click="loginVal='buyer@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-rose-50 hover:border-rose-200 text-left text-[11px] transition-colors">
                                <span class="font-semibold text-[#191C1E] block">Verified Buyer</span>
                                <span class="text-slate-500">Saved & Reqs</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>

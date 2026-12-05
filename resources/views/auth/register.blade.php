<!DOCTYPE html>
<html class="scroll-smooth" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create Account — findmyproperties.xyz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8F9FC] font-sans text-[#191C1E] antialiased py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl w-full mx-auto space-y-6" data-motion-hero>
        <div class="flex items-center justify-between">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                <img src="/images/logo.jpg" alt="findmyproperties.xyz" class="w-10 h-10 rounded-xl object-cover ring-1 ring-slate-200 shadow-xs">
                <div>
                    <span class="font-display text-lg font-bold tracking-tight text-[#191C1E]">findmyproperties<span class="text-[#00A859]">.xyz</span></span>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Verified Real Estate Portal</p>
                </div>
            </a>
            <a href="{{ route('login') }}" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38]">
                Already registered? Sign in →
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-sm" x-data="{ persona: '{{ old('signup_persona', request('persona', 'buyer')) }}' }">
            <div class="mb-6">
                <h1 class="font-display text-2xl font-bold text-[#191C1E]">Create your FindMyProperties account</h1>
                <p class="text-xs text-slate-500 mt-1">Select your starting persona. You can activate and switch between Buyer, Seller, and Agent anytime.</p>
            </div>

            @if($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-[#B8141B]">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
                @csrf

                {{-- Signup Persona Selector --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Starting Persona (`signup_persona`)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label
                            @click="persona = 'buyer'"
                            :class="persona === 'buyer' ? 'border-[#00A859] bg-emerald-50/60 ring-2 ring-[#00A859]/20' : 'border-slate-200 hover:bg-slate-50'"
                            class="cursor-pointer rounded-xl border p-3.5 transition-all"
                        >
                            <input type="radio" name="signup_persona" value="buyer" x-model="persona" class="sr-only">
                            <span class="material-symbols-outlined text-[#00A859] text-[22px]">home</span>
                            <p class="mt-1.5 text-sm font-bold text-[#191C1E]">Buyer</p>
                            <p class="text-[11px] text-slate-500">Save properties & post requirements</p>
                        </label>

                        <label
                            @click="persona = 'seller'"
                            :class="persona === 'seller' ? 'border-[#00A859] bg-emerald-50/60 ring-2 ring-[#00A859]/20' : 'border-slate-200 hover:bg-slate-50'"
                            class="cursor-pointer rounded-xl border p-3.5 transition-all"
                        >
                            <input type="radio" name="signup_persona" value="seller" x-model="persona" class="sr-only">
                            <span class="material-symbols-outlined text-[#F2A900] text-[22px]">domain</span>
                            <p class="mt-1.5 text-sm font-bold text-[#191C1E]">Seller / Developer</p>
                            <p class="text-[11px] text-slate-500">Creates your CRM organization</p>
                        </label>

                        <label
                            @click="persona = 'agent'"
                            :class="persona === 'agent' ? 'border-[#00A859] bg-emerald-50/60 ring-2 ring-[#00A859]/20' : 'border-slate-200 hover:bg-slate-50'"
                            class="cursor-pointer rounded-xl border p-3.5 transition-all"
                        >
                            <input type="radio" name="signup_persona" value="agent" x-model="persona" class="sr-only">
                            <span class="material-symbols-outlined text-[#E01E26] text-[22px]">badge</span>
                            <p class="mt-1.5 text-sm font-bold text-[#191C1E]">Agent / Broker</p>
                            <p class="text-[11px] text-slate-500">Client matching & commissions</p>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@example.com" class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Phone Number (BD)</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+88017XXXXXXXX" class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                    </div>
                </div>

                {{-- Seller Organization Onboarding Fields --}}
                <div x-show="persona === 'seller'" x-transition class="rounded-xl border border-amber-200 bg-amber-50/40 p-4 space-y-3" style="display: none;">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#7F5700]">Default Seller CRM Organization</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="organization_name" class="block text-xs font-semibold text-slate-700 mb-1">Organization / Company Name</label>
                            <input id="organization_name" name="organization_name" type="text" value="{{ old('organization_name') }}" placeholder="e.g. Dhaka Heights Ltd." class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        </div>
                        <div>
                            <label for="organization_type" class="block text-xs font-semibold text-slate-700 mb-1">Organization Type</label>
                            <select id="organization_type" name="organization_type" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                                <option value="individual" @selected(old('organization_type') === 'individual')>Individual Direct Owner</option>
                                <option value="agency" @selected(old('organization_type') === 'agency')>Real Estate Agency</option>
                                <option value="developer" @selected(old('organization_type') === 'developer')>Developer / Builder</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Agent Onboarding Fields --}}
                <div x-show="persona === 'agent'" x-transition class="rounded-xl border border-rose-200 bg-rose-50/40 p-4 space-y-3" style="display: none;">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#B8141B]">Broker Profile Setup</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="agency_name" class="block text-xs font-semibold text-slate-700 mb-1">Brokerage / Advisory Name</label>
                            <input id="agency_name" name="agency_name" type="text" value="{{ old('agency_name') }}" placeholder="e.g. Premier Property Advisory" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        </div>
                        <div>
                            <label for="license_number" class="block text-xs font-semibold text-slate-700 mb-1">License / Trade Ref (Optional)</label>
                            <input id="license_number" name="license_number" type="text" value="{{ old('license_number') }}" placeholder="FMP-BRK-2026-..." class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password (min 8 chars)</label>
                        <input id="password" name="password" type="password" required class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                    </div>
                </div>

                <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                    <span>Create Account & Open Workspace</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
            </form>
        </div>
    </div>
</body>
</html>

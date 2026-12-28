@extends('layouts.app')

@section('title', 'Create Account — findmyproperties.xyz')
@section('meta_description', 'Create your FindMyProperties.xyz account to buy, sell, or broker verified properties across Bangladesh.')

@section('content')
<x-layout.header variant="home" active-nav="" />

<main class="relative w-full pt-24 pb-12 px-4 sm:px-6 lg:px-8 min-h-[calc(100vh-5rem)] flex items-center bg-surface overflow-hidden fmp-grid-bg">
    {{-- Animated Ambient Orbs --}}
    <div class="pointer-events-none absolute -top-28 -left-24 w-[460px] h-[460px] rounded-full bg-gradient-to-br from-[#00A859]/20 to-[#FEB316]/20 blur-3xl animate-fmp-orb"></div>
    <div class="pointer-events-none absolute -bottom-28 -right-24 w-[420px] h-[420px] rounded-full bg-gradient-to-tr from-[#006D38]/15 to-[#E01E26]/10 blur-3xl animate-fmp-orb-reverse"></div>

    <div class="relative z-10 max-w-6xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-center py-6">
        {{-- Left Brand & Business Story Card --}}
        <div class="lg:col-span-5" data-motion-hero>
            <div class="rounded-2xl border border-slate-200/90 bg-white/95 backdrop-blur-md p-6 sm:p-8 shadow-[0_12px_36px_rgba(25,28,30,0.07)] space-y-5">
                <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200/80 px-3.5 py-1.5 rounded-full">
                    <span class="w-2 h-2 rounded-full bg-[#00A859] animate-pulse"></span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#006D38]">Bangladesh Property &amp; CRM Cloud</span>
                </div>

                <h1 class="font-display text-2xl sm:text-[30px] font-bold tracking-tight text-[#191C1E] leading-[1.3]">
                    শুরু করুন <span class="text-[#00A859]">ক্রেতা</span>, <span class="text-[#7F5700]">সেলার CRM</span> অথবা <span class="text-[#E01E26]">এজেন্ট</span> হিসেবে
                </h1>

                <p class="text-sm text-slate-600 leading-relaxed">
                    একবার রেজিস্ট্রেশন করলেই পাচ্ছেন বাংলাদেশের সবচেয়ে বিশ্বস্ত রিয়েল এস্টেট মার্কেটপ্লেস, পূর্ণাঙ্গ সেলার CRM এবং এজেন্ট কমিশন নেটওয়ার্ক—সবকিছু এক অ্যাকাউন্টেই।
                </p>

                <div class="space-y-2.5 pt-1">
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3.5 flex items-start gap-3">
                        <span class="material-symbols-outlined text-[#00A859] text-[22px] shrink-0 mt-0.5">swap_horiz</span>
                        <div>
                            <p class="text-xs font-bold text-[#191C1E]">যেকোনো সময় প্রোফাইল সুইচ করুন</p>
                            <p class="text-[11.5px] text-slate-500 mt-0.5">ক্রেতা হিসেবে শুরু করেও পরে সেলার বা এজেন্ট মোড চালু করতে পারবেন—আগের কোনো ডেটা হারাবে না।</p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3.5 flex items-start gap-3">
                        <span class="material-symbols-outlined text-[#F2A900] text-[22px] shrink-0 mt-0.5">hub</span>
                        <div>
                            <p class="text-xs font-bold text-[#191C1E]">অটোমেটিক ইনকোয়ারি → CRM লিড</p>
                            <p class="text-[11.5px] text-slate-500 mt-0.5">প্রপার্টিতে আসা প্রতিটি কল ও মেসেজ অটোমেটিক আপনার CRM ও কল কনসোলে সেভ হবে।</p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3.5 flex items-start gap-3">
                        <span class="material-symbols-outlined text-[#E01E26] text-[22px] shrink-0 mt-0.5">shield</span>
                        <div>
                            <p class="text-xs font-bold text-[#191C1E]">থার্ড-পার্টি অ্যাড-মুক্ত ও ভেরিফায়েড</p>
                            <p class="text-[11.5px] text-slate-500 mt-0.5">RAJUK/দলিল ভেরিফিকেশন এবং ডেটা প্রাইভেসি সহ শতভাগ নিরাপদ প্ল্যাটফর্ম।</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Registration Card --}}
        <div class="lg:col-span-7" data-motion-hero>
            <div class="rounded-2xl border border-slate-200/90 bg-white/95 backdrop-blur-md p-6 sm:p-8 shadow-[0_12px_36px_rgba(25,28,30,0.07)]" x-data="{ persona: '{{ old('signup_persona', request('persona', 'buyer')) }}' }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <div>
                        <h2 class="font-display text-xl font-bold text-[#191C1E]">নতুন অ্যাকাউন্ট তৈরি করুন</h2>
                        <p class="text-xs text-slate-500 mt-1">আপনার শুরুর ভূমিকা (Persona) নির্বাচন করুন এবং ফর্মটি পূরণ করুন।</p>
                    </div>
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38] shrink-0">
                        আগেই অ্যাকাউন্ট আছে? লগইন →
                    </a>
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

                    {{-- Signup Persona Selector (3 Columns on Mobile & Desktop) --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">আপনি কী হিসেবে শুরু করতে চান? (Starting Persona)</label>
                        <div class="grid grid-cols-3 gap-2 sm:gap-3">
                            <label
                                @click="persona = 'buyer'"
                                :class="persona === 'buyer' ? 'border-[#00A859] bg-emerald-50/60 ring-2 ring-[#00A859]/20' : 'border-slate-200 hover:bg-slate-50'"
                                class="cursor-pointer rounded-xl border p-2.5 sm:p-3.5 text-center sm:text-left transition-all"
                            >
                                <input type="radio" name="signup_persona" value="buyer" x-model="persona" class="sr-only">
                                <span class="material-symbols-outlined text-[#00A859] text-[20px] sm:text-[22px]">home</span>
                                <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm font-bold text-[#191C1E] leading-tight">Buyer</p>
                                <p class="mt-0.5 text-[10px] sm:text-[11px] text-slate-500 leading-snug hidden sm:block">Save properties &amp; post requirements</p>
                            </label>

                            <label
                                @click="persona = 'seller'"
                                :class="persona === 'seller' ? 'border-[#00A859] bg-emerald-50/60 ring-2 ring-[#00A859]/20' : 'border-slate-200 hover:bg-slate-50'"
                                class="cursor-pointer rounded-xl border p-2.5 sm:p-3.5 text-center sm:text-left transition-all"
                            >
                                <input type="radio" name="signup_persona" value="seller" x-model="persona" class="sr-only">
                                <span class="material-symbols-outlined text-[#F2A900] text-[20px] sm:text-[22px]">domain</span>
                                <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm font-bold text-[#191C1E] leading-tight">Seller</p>
                                <p class="mt-0.5 text-[10px] sm:text-[11px] text-slate-500 leading-snug hidden sm:block">Creates your CRM organization</p>
                            </label>

                            <label
                                @click="persona = 'agent'"
                                :class="persona === 'agent' ? 'border-[#00A859] bg-emerald-50/60 ring-2 ring-[#00A859]/20' : 'border-slate-200 hover:bg-slate-50'"
                                class="cursor-pointer rounded-xl border p-2.5 sm:p-3.5 text-center sm:text-left transition-all"
                            >
                                <input type="radio" name="signup_persona" value="agent" x-model="persona" class="sr-only">
                                <span class="material-symbols-outlined text-[#E01E26] text-[20px] sm:text-[22px]">badge</span>
                                <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm font-bold text-[#191C1E] leading-tight">Agent</p>
                                <p class="mt-0.5 text-[10px] sm:text-[11px] text-slate-500 leading-snug hidden sm:block">Client matching &amp; commissions</p>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">পূর্ণ নাম (Full Name)</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="e.g. Rafiqul Islam" class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">ইমেইল (Email Address)</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@example.com" class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">মোবাইল নম্বর (Phone BD)</label>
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
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">পাসওয়ার্ড (Password — min 8 chars)</label>
                            <input id="password" name="password" type="password" required placeholder="••••••••" class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">পাসওয়ার্ড নিশ্চিত করুন (Confirm)</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required placeholder="••••••••" class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none">
                        </div>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <span>অ্যাকাউন্ট তৈরি করুন (Create Account)</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<x-layout.footer variant="home" />
@endsection

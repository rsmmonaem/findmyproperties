@extends('layouts.app')

@section('title', 'Sign In — findmyproperties.xyz')
@section('meta_description', 'Sign in to your FindMyProperties.xyz account across Buyer, Seller CRM, and Agent Network workspaces.')

@section('content')
<x-layout.header variant="home" active-nav="" />

<main class="relative w-full pt-24 pb-12 px-4 sm:px-6 lg:px-8 min-h-[calc(100vh-5rem)] flex items-center bg-surface overflow-hidden fmp-grid-bg">
    {{-- Animated Ambient Orbs --}}
    <div class="pointer-events-none absolute -top-28 -right-24 w-[460px] h-[460px] rounded-full bg-gradient-to-br from-[#00A859]/20 to-[#FEB316]/20 blur-3xl animate-fmp-orb"></div>
    <div class="pointer-events-none absolute -bottom-28 -left-24 w-[420px] h-[420px] rounded-full bg-gradient-to-tr from-[#006D38]/15 to-[#E01E26]/10 blur-3xl animate-fmp-orb-reverse"></div>

    <div class="relative z-10 max-w-6xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-center py-6">
        {{-- Brand & Business Story Card --}}
        <div class="lg:col-span-6" data-motion-hero>
            <div class="rounded-2xl border border-slate-200/90 bg-white/95 backdrop-blur-md p-6 sm:p-8 shadow-[0_12px_36px_rgba(25,28,30,0.07)] space-y-5">
                <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200/80 px-3.5 py-1.5 rounded-full">
                    <span class="w-2 h-2 rounded-full bg-[#00A859] animate-pulse"></span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#006D38]">Bangladesh Property &amp; CRM Cloud</span>
                </div>

                <h1 class="font-display text-2xl sm:text-[32px] font-bold tracking-tight text-[#191C1E] leading-[1.3]">
                    একই অ্যাকাউন্টে <span class="text-[#00A859]">প্রপার্টি মার্কেটপ্লেস</span>, <span class="text-[#7F5700]">সেলার CRM</span> ও <span class="text-[#E01E26]">এজেন্ট নেটওয়ার্ক</span>
                </h1>

                <p class="text-sm sm:text-[15px] text-slate-600 leading-relaxed">
                    <strong>FindMyProperties.xyz</strong> শুধুমাত্র একটি লিস্টিং সাইট নয়—এটি বাংলাদেশের রিয়েল এস্টেট ক্রেতা, প্রপার্টি মালিক, ডেভেলপার ও ব্রোকারদের জন্য তৈরি একটি পূর্ণাঙ্গ বিজনেস ইকোসিস্টেম।
                </p>

                <div class="space-y-2.5 pt-1">
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3.5 flex items-start gap-3 hover:border-[#00A859]/40 transition-colors">
                        <span class="material-symbols-outlined text-[#00A859] text-[22px] shrink-0 mt-0.5">verified_user</span>
                        <div>
                            <p class="text-xs font-bold text-[#191C1E]">১০০% ভেরিফায়েড প্রপার্টি ও ডাইরেক্ট ওনার</p>
                            <p class="text-[11.5px] text-slate-500 mt-0.5">থার্ড-পার্টি অ্যাড ছাড়াই ঢাকা, চট্টগ্রাম ও সারা দেশের ফ্ল্যাট, প্লট ও অফিস খুঁজুন বা পোস্ট করুন।</p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3.5 flex items-start gap-3 hover:border-[#F2A900]/50 transition-colors">
                        <span class="material-symbols-outlined text-[#F2A900] text-[22px] shrink-0 mt-0.5">hub</span>
                        <div>
                            <p class="text-xs font-bold text-[#191C1E]">অটোমেটিক লিড ও সেলার CRM সিস্টেম</p>
                            <p class="text-[11.5px] text-slate-500 mt-0.5">প্রতিটি ক্রেতার ইনকোয়ারি সরাসরি আপনার CRM লিডে যুক্ত হয়—সাথে কল শিডিউল, ফলো-আপ ও টিম ম্যানেজমেন্ট।</p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3.5 flex items-start gap-3 hover:border-[#E01E26]/40 transition-colors">
                        <span class="material-symbols-outlined text-[#E01E26] text-[22px] shrink-0 mt-0.5">receipt_long</span>
                        <div>
                            <p class="text-xs font-bold text-[#191C1E]">এজেন্ট ম্যাচিং ও স্বচ্ছ কমিশন লেজার</p>
                            <p class="text-[11.5px] text-slate-500 mt-0.5">এজেন্ট ও ডেভেলপারদের মধ্যে ডিজিটাল চুক্তি, ক্রেতা ম্যাচিং এবং অডিটযোগ্য কমিশন হিসাব।</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sign In Card --}}
        <div class="lg:col-span-6" data-motion-hero>
            <div class="rounded-2xl border border-slate-200/90 bg-white/95 backdrop-blur-md p-6 sm:p-8 shadow-[0_12px_36px_rgba(25,28,30,0.07)]" x-data="{ loginVal: '{{ old('login') }}', passVal: '' }">
                <div class="mb-6">
                    <h2 class="font-display text-xl font-bold text-[#191C1E]">আপনার ওয়ার্কস্পেসে লগইন করুন</h2>
                    <p class="text-xs text-slate-500 mt-1">নিবন্ধিত ইমেইল অথবা মোবাইল নম্বর দিয়ে প্রবেশ করুন।</p>
                </div>

                @if(session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-[#006D38] flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] shrink-0">check_circle</span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-[#B8141B]">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="login" class="block text-xs font-semibold text-slate-700 mb-1.5">ইমেইল অথবা ফোন নম্বর (Email or Phone)</label>
                        <input
                            id="login"
                            name="login"
                            type="text"
                            x-model="loginVal"
                            required
                            autofocus
                            placeholder="name@findmyproperties.xyz or +88017..."
                            class="w-full h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#191C1E] placeholder:text-slate-400 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">পাসওয়ার্ড (Password)</label>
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
                            <span>লগইন মনে রাখুন (Remember me)</span>
                        </label>
                        <a href="{{ route('register') }}" class="font-semibold text-[#00A859] hover:text-[#006D38]">নতুন অ্যাকাউন্ট খুলুন →</a>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <span>সাইন ইন করুন (Sign In)</span>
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
                                <span class="text-slate-500">Saved &amp; Reqs</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</main>

<x-layout.footer variant="home" />
@endsection

@extends('layouts.app')

@section('title', 'Sign In — findmyproperties.xyz')
@section('meta_description', 'Sign in to your FindMyProperties.xyz account across Buyer, Seller CRM, and Agent Network workspaces.')

@section('content')
<x-layout.header variant="home" active-nav="" />

<main
    x-data="{
        mx: 50,
        my: 50,
        ox: 0,
        oy: 0,
        tiltCard(el, e) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || window.innerWidth < 1024) return;
            const r = el.getBoundingClientRect();
            const x = e.clientX - r.left;
            const y = e.clientY - r.top;
            el.style.setProperty('--card-mx', x + 'px');
            el.style.setProperty('--card-my', y + 'px');
            const rx = ((y / r.height) - 0.5) * -5;
            const ry = ((x / r.width) - 0.5) * 5;
            el.style.transform = `perspective(1100px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-4px)`;
        },
        resetCard(el) {
            el.style.transform = '';
        }
    }"
    @mousemove="
        const rect = $el.getBoundingClientRect();
        mx = ((($event.clientX - rect.left) / rect.width) * 100).toFixed(2);
        my = ((($event.clientY - rect.top) / rect.height) * 100).toFixed(2);
        ox = ((($event.clientX - rect.left) / rect.width - 0.5) * 32).toFixed(1);
        oy = ((($event.clientY - rect.top) / rect.height - 0.5) * 32).toFixed(1);
    "
    class="relative w-full pt-24 pb-14 px-4 sm:px-6 lg:px-8 min-h-[calc(100vh-5rem)] flex items-center bg-[#F8F9FC] overflow-hidden fmp-grid-bg"
>
    {{-- Interactive Cursor Spotlight --}}
    <div
        class="pointer-events-none absolute inset-0 transition-opacity duration-300"
        :style="`background: radial-gradient(620px circle at ${mx}% ${my}%, rgba(0, 168, 89, 0.16), rgba(242, 169, 0, 0.08) 42%, transparent 72%)`"
    ></div>

    {{-- Animated Ambient Orbs with Subtle Cursor Parallax --}}
    <div
        class="pointer-events-none absolute -top-28 -right-24 w-[480px] h-[480px] rounded-full bg-gradient-to-br from-[#00A859]/25 to-[#FEB316]/20 blur-3xl animate-fmp-orb"
        :style="`translate: ${ox * -0.8}px ${oy * -0.8}px`"
    ></div>
    <div
        class="pointer-events-none absolute -bottom-28 -left-24 w-[440px] h-[440px] rounded-full bg-gradient-to-tr from-[#006D38]/20 to-[#E01E26]/12 blur-3xl animate-fmp-orb-reverse"
        :style="`translate: ${ox}px ${oy}px`"
    ></div>

    <div class="relative z-10 max-w-6xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch py-6">
        {{-- Brand & Business Story 3D Glass Card --}}
        <div class="lg:col-span-6 flex" data-motion-hero>
            <div
                @mousemove="tiltCard($el, $event)"
                @mouseleave="resetCard($el)"
                class="fmp-glass-3d rounded-2xl p-6 sm:p-8 w-full h-full flex flex-col justify-between gap-6"
            >
                <div class="fmp-glass-sheen"></div>

                <div class="relative z-10 space-y-5">
                    <div class="inline-flex items-center gap-2 bg-emerald-50/90 border border-emerald-200/80 px-3.5 py-1.5 rounded-full shadow-2xs">
                        <span class="text-sm leading-none">✨</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#006D38]">Bangladesh Property &amp; CRM Cloud</span>
                    </div>

                    <h1 class="font-display text-2xl sm:text-[31px] font-bold tracking-tight text-[#191C1E] leading-[1.3]">
                        একই অ্যাকাউন্টে <span class="text-[#00A859]">প্রপার্টি মার্কেটপ্লেস</span>, <span class="text-[#7F5700]">সেলার CRM</span> ও <span class="text-[#E01E26]">এজেন্ট নেটওয়ার্ক</span>
                    </h1>

                    <p class="text-sm sm:text-[15px] text-slate-600 leading-relaxed">
                        <strong>FindMyProperties.xyz</strong> শুধুমাত্র একটি লিস্টিং সাইট নয়—এটি বাংলাদেশের রিয়েল এস্টেট ক্রেতা, প্রপার্টি মালিক, ডেভেলপার ও ব্রোকারদের জন্য তৈরি একটি পূর্ণাঙ্গ বিজনেস ইকোসিস্টেম।
                    </p>

                    <div class="space-y-3 pt-1">
                        <div class="group rounded-xl border border-slate-200/80 bg-white/75 backdrop-blur-sm p-3.5 flex items-start gap-3 hover:border-[#00A859]/50 hover:bg-white hover:shadow-sm transition-all">
                            <span class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center text-lg shrink-0 group-hover:scale-110 transition-transform">🏠</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-[#191C1E]">১০০% ভেরিফায়েড প্রপার্টি ও ডাইরেক্ট ওনার</p>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38] shrink-0">Verified</span>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">থার্ড-পার্টি অ্যাড ছাড়াই ঢাকা, চট্টগ্রাম ও সারা দেশের ফ্ল্যাট, প্লট ও অফিস খুঁজুন বা পোস্ট করুন।</p>
                            </div>
                        </div>

                        <div class="group rounded-xl border border-slate-200/80 bg-white/75 backdrop-blur-sm p-3.5 flex items-start gap-3 hover:border-[#F2A900]/60 hover:bg-white hover:shadow-sm transition-all">
                            <span class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center text-lg shrink-0 group-hover:scale-110 transition-transform">📊</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-[#191C1E]">অটোমেটিক লিড ও সেলার CRM সিস্টেম</p>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-[#7F5700] shrink-0">Auto-CRM</span>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">প্রতিটি ক্রেতার ইনকোয়ারি সরাসরি আপনার CRM লিডে যুক্ত হয়—সাথে কল শিডিউল, ফলো-আপ ও টিম ম্যানেজমেন্ট।</p>
                            </div>
                        </div>

                        <div class="group rounded-xl border border-slate-200/80 bg-white/75 backdrop-blur-sm p-3.5 flex items-start gap-3 hover:border-[#E01E26]/50 hover:bg-white hover:shadow-sm transition-all">
                            <span class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-100 flex items-center justify-center text-lg shrink-0 group-hover:scale-110 transition-transform">🤝</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-[#191C1E]">এজেন্ট ম্যাচিং ও স্বচ্ছ কমিশন লেজার</p>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rose-50 text-[#B8141B] shrink-0">Commission</span>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">এজেন্ট ও ডেভেলপারদের মধ্যে ডিজিটাল চুক্তি, ক্রেতা ম্যাচিং এবং অডিটযোগ্য কমিশন হিসাব।</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 pt-4 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                    <div class="flex items-center gap-2 font-medium">
                        <span class="px-2 py-1 rounded-md bg-white/80 border border-slate-200/80">🏡 ক্রেতা</span>
                        <span class="px-2 py-1 rounded-md bg-white/80 border border-slate-200/80">🏗️ সেলার</span>
                        <span class="px-2 py-1 rounded-md bg-white/80 border border-slate-200/80">💼 এজেন্ট</span>
                    </div>
                    <span class="inline-flex items-center gap-1 font-semibold text-[#006D38]">
                        <span>🔒</span>
                        <span>নিরাপদ ও এনক্রিপ্টেড</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Sign In 3D Glass Card --}}
        <div class="lg:col-span-6 flex" data-motion-hero>
            <div
                @mousemove="tiltCard($el, $event)"
                @mouseleave="resetCard($el)"
                class="fmp-glass-3d rounded-2xl p-6 sm:p-8 w-full h-full flex flex-col justify-between"
                x-data="{ loginVal: '{{ old('login') }}', passVal: '' }"
            >
                <div class="fmp-glass-sheen"></div>

                <div class="relative z-10">
                    <div class="inline-flex items-center gap-2 bg-slate-100/90 border border-slate-200/80 px-3 py-1 rounded-full mb-4">
                        <span class="text-sm leading-none">🔐</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">নিরাপদ ওয়ার্কস্পেস প্রবেশ</span>
                    </div>

                    <div class="mb-6">
                        <h2 class="font-display text-xl sm:text-2xl font-bold text-[#191C1E]">আপনার ওয়ার্কস্পেসে লগইন করুন</h2>
                        <p class="text-xs text-slate-500 mt-1">নিবন্ধিত ইমেইল অথবা মোবাইল নম্বর দিয়ে প্রবেশ করুন।</p>
                    </div>

                    @if(session('status'))
                        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-2.5 text-xs font-medium text-[#006D38] flex items-center gap-2">
                            <span class="text-base leading-none">👋</span>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50/90 px-3.5 py-2.5 text-xs text-[#B8141B]">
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
                                class="w-full h-11 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm text-[#191C1E] placeholder:text-slate-400 hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors"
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
                                class="w-full h-11 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm text-[#191C1E] placeholder:text-slate-400 hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors"
                            >
                        </div>

                        <div class="flex items-center justify-between text-xs pt-1">
                            <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer hover:text-[#191C1E]">
                                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#00A859] focus:ring-[#00A859]">
                                <span>লগইন মনে রাখুন (Remember me)</span>
                            </label>
                            <a href="{{ route('register') }}" class="font-semibold text-[#00A859] hover:text-[#006D38] transition-colors">নতুন অ্যাকাউন্ট খুলুন →</a>
                        </div>

                        <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-[0_8px_20px_rgba(0,168,89,0.28)] hover:shadow-[0_12px_24px_rgba(0,168,89,0.38)] transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                            <span>সাইন ইন করুন (Sign In)</span>
                            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                        </button>
                    </form>
                </div>

                {{-- Demo Persona Quick-Fill Helpers (or Live Workspace Tip) --}}
                <div class="relative z-10 mt-6 pt-5 border-t border-slate-200/70">
                    @if(app()->environment('local', 'testing'))
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Quick Fill Demo Accounts</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="loginVal='seller@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white/80 hover:bg-emerald-50 hover:border-emerald-300 text-left text-[11px] transition-all">
                                <span class="font-semibold text-[#191C1E] block">🏢 Seller Owner</span>
                                <span class="text-slate-500">Concord CRM</span>
                            </button>
                            <button type="button" @click="loginVal='employee@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white/80 hover:bg-emerald-50 hover:border-emerald-300 text-left text-[11px] transition-all">
                                <span class="font-semibold text-[#191C1E] block">👨‍💼 Sales Executive</span>
                                <span class="text-slate-500">Assigned Leads</span>
                            </button>
                            <button type="button" @click="loginVal='agent@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white/80 hover:bg-amber-50 hover:border-amber-300 text-left text-[11px] transition-all">
                                <span class="font-semibold text-[#191C1E] block">🤝 Licensed Agent</span>
                                <span class="text-slate-500">Broker Network</span>
                            </button>
                            <button type="button" @click="loginVal='buyer@findmyproperties.xyz'; passVal='password'" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white/80 hover:bg-rose-50 hover:border-rose-300 text-left text-[11px] transition-all">
                                <span class="font-semibold text-[#191C1E] block">🏠 Verified Buyer</span>
                                <span class="text-slate-500">Saved &amp; Reqs</span>
                            </button>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 text-[11.5px] text-slate-600">
                            <span>⚡ লগইনের পর ড্যাশবোর্ড থেকে Buyer, Seller ও Agent মোড সুইচ করতে পারবেন।</span>
                            <a href="{{ route('listings.index') }}" class="font-semibold text-[#00A859] hover:underline shrink-0">প্রপার্টি দেখুন →</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</main>

<x-layout.footer variant="home" :no-margin="true" />
@endsection

@extends('layouts.app')

@section('title', 'Create Account — findmyproperties.xyz')
@section('meta_description', 'Create your FindMyProperties.xyz account to buy, sell, or broker verified properties across Bangladesh.')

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
            const rx = ((y / r.height) - 0.5) * -4.5;
            const ry = ((x / r.width) - 0.5) * 4.5;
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
        class="pointer-events-none absolute -top-28 -left-24 w-[480px] h-[480px] rounded-full bg-gradient-to-br from-[#00A859]/25 to-[#FEB316]/20 blur-3xl animate-fmp-orb"
        :style="`translate: ${ox * -0.8}px ${oy * -0.8}px`"
    ></div>
    <div
        class="pointer-events-none absolute -bottom-28 -right-24 w-[440px] h-[440px] rounded-full bg-gradient-to-tr from-[#006D38]/20 to-[#E01E26]/12 blur-3xl animate-fmp-orb-reverse"
        :style="`translate: ${ox}px ${oy}px`"
    ></div>

    <div class="relative z-10 max-w-6xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch py-6">
        {{-- Left Brand & Business Story 3D Glass Card --}}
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
                        শুরু করুন <span class="text-[#00A859]">ক্রেতা</span>, <span class="text-[#7F5700]">সেলার CRM</span> অথবা <span class="text-[#E01E26]">এজেন্ট</span> হিসেবে
                    </h1>

                    <p class="text-sm sm:text-[15px] text-slate-600 leading-relaxed">
                        একবার রেজিস্ট্রেশন করলেই পাচ্ছেন বাংলাদেশের সবচেয়ে বিশ্বস্ত রিয়েল এস্টেট মার্কেটপ্লেস, পূর্ণাঙ্গ সেলার CRM এবং এজেন্ট কমিশন নেটওয়ার্ক—সবকিছু এক অ্যাকাউন্টেই।
                    </p>

                    <div class="space-y-3 pt-1">
                        <div class="group rounded-xl border border-slate-200/80 bg-white/75 backdrop-blur-sm p-3.5 flex items-start gap-3 hover:border-[#00A859]/50 hover:bg-white hover:shadow-sm transition-all">
                            <span class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center text-lg shrink-0 group-hover:scale-110 transition-transform">🔄</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-[#191C1E]">যেকোনো সময় প্রোফাইল সুইচ করুন</p>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38] shrink-0">Multi-Role</span>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">ক্রেতা হিসেবে শুরু করেও পরে সেলার বা এজেন্ট মোড চালু করতে পারবেন—আগের কোনো ডেটা হারাবে না।</p>
                            </div>
                        </div>

                        <div class="group rounded-xl border border-slate-200/80 bg-white/75 backdrop-blur-sm p-3.5 flex items-start gap-3 hover:border-[#F2A900]/60 hover:bg-white hover:shadow-sm transition-all">
                            <span class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center text-lg shrink-0 group-hover:scale-110 transition-transform">📊</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-[#191C1E]">অটোমেটিক ইনকোয়ারি → CRM লিড</p>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-[#7F5700] shrink-0">Auto-CRM</span>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">প্রপার্টিতে আসা প্রতিটি কল ও মেসেজ অটোমেটিক আপনার CRM ও কল কনসোলে সেভ হবে।</p>
                            </div>
                        </div>

                        <div class="group rounded-xl border border-slate-200/80 bg-white/75 backdrop-blur-sm p-3.5 flex items-start gap-3 hover:border-[#E01E26]/50 hover:bg-white hover:shadow-sm transition-all">
                            <span class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-100 flex items-center justify-center text-lg shrink-0 group-hover:scale-110 transition-transform">🛡️</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-[#191C1E]">থার্ড-পার্টি অ্যাড-মুক্ত ও ভেরিফায়েড</p>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rose-50 text-[#B8141B] shrink-0">Protected</span>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-0.5">RAJUK/দলিল ভেরিফিকেশন এবং ডেটা প্রাইভেসি সহ শতভাগ নিরাপদ প্ল্যাটফর্ম।</p>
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
                        <span>⚡</span>
                        <span>৩০ সেকেন্ডে সেটআপ</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Right Registration 3D Glass Card --}}
        <div class="lg:col-span-6 flex" data-motion-hero>
            <div
                @mousemove="tiltCard($el, $event)"
                @mouseleave="resetCard($el)"
                class="fmp-glass-3d rounded-2xl p-6 sm:p-8 w-full h-full flex flex-col justify-between"
                x-data="{ persona: '{{ old('signup_persona', request('persona', 'buyer')) }}' }"
            >
                <div class="fmp-glass-sheen"></div>

                <div class="relative z-10">
                    <div class="inline-flex items-center gap-2 bg-slate-100/90 border border-slate-200/80 px-3 py-1 rounded-full mb-4">
                        <span class="text-sm leading-none">🚀</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">ফ্রি অ্যাকাউন্ট শুরু করুন</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                        <div>
                            <h2 class="font-display text-xl sm:text-2xl font-bold text-[#191C1E]">নতুন অ্যাকাউন্ট তৈরি করুন</h2>
                            <p class="text-xs text-slate-500 mt-1">আপনার শুরুর ভূমিকা (Persona) নির্বাচন করুন এবং ফর্মটি পূরণ করুন।</p>
                        </div>
                        <a href="{{ route('login') }}" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38] shrink-0">
                            আগেই অ্যাকাউন্ট আছে? লগইন →
                        </a>
                    </div>

                    @if($errors->any())
                        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-[#B8141B]">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                        @csrf

                        {{-- Signup Persona Selector (3 Columns on Mobile & Desktop) --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-2">আপনি কী হিসেবে শুরু করতে চান? (Starting Persona)</label>
                            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                                <label
                                    @click="persona = 'buyer'"
                                    :class="persona === 'buyer' ? 'border-[#00A859] bg-emerald-50/80 ring-2 ring-[#00A859]/20 shadow-xs' : 'border-slate-200 bg-white/80 hover:bg-white hover:border-[#00A859]/40'"
                                    class="cursor-pointer rounded-xl border p-2.5 sm:p-3 text-center sm:text-left transition-all"
                                >
                                    <input type="radio" name="signup_persona" value="buyer" x-model="persona" class="sr-only">
                                    <span class="text-lg sm:text-xl leading-none block">🏠</span>
                                    <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm font-bold text-[#191C1E] leading-tight">Buyer</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500 leading-snug hidden sm:block">Save &amp; post requirements</p>
                                </label>

                                <label
                                    @click="persona = 'seller'"
                                    :class="persona === 'seller' ? 'border-[#00A859] bg-emerald-50/80 ring-2 ring-[#00A859]/20 shadow-xs' : 'border-slate-200 bg-white/80 hover:bg-white hover:border-[#F2A900]/50'"
                                    class="cursor-pointer rounded-xl border p-2.5 sm:p-3 text-center sm:text-left transition-all"
                                >
                                    <input type="radio" name="signup_persona" value="seller" x-model="persona" class="sr-only">
                                    <span class="text-lg sm:text-xl leading-none block">🏢</span>
                                    <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm font-bold text-[#191C1E] leading-tight">Seller</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500 leading-snug hidden sm:block">Creates CRM organization</p>
                                </label>

                                <label
                                    @click="persona = 'agent'"
                                    :class="persona === 'agent' ? 'border-[#00A859] bg-emerald-50/80 ring-2 ring-[#00A859]/20 shadow-xs' : 'border-slate-200 bg-white/80 hover:bg-white hover:border-[#E01E26]/40'"
                                    class="cursor-pointer rounded-xl border p-2.5 sm:p-3 text-center sm:text-left transition-all"
                                >
                                    <input type="radio" name="signup_persona" value="agent" x-model="persona" class="sr-only">
                                    <span class="text-lg sm:text-xl leading-none block">🤝</span>
                                    <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm font-bold text-[#191C1E] leading-tight">Agent</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500 leading-snug hidden sm:block">Client matching &amp; deals</p>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="sm:col-span-2">
                                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">পূর্ণ নাম (Full Name)</label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="e.g. Rafiqul Islam" class="w-full h-10 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors">
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">ইমেইল (Email Address)</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@example.com" class="w-full h-10 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors">
                            </div>

                            <div>
                                <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1">মোবাইল নম্বর (Phone BD)</label>
                                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+88017XXXXXXXX" class="w-full h-10 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors">
                            </div>
                        </div>

                        {{-- Seller Organization Onboarding Fields --}}
                        <div x-show="persona === 'seller'" x-transition class="rounded-xl border border-amber-200 bg-amber-50/60 p-3.5 space-y-2.5" style="display: none;">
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
                        <div x-show="persona === 'agent'" x-transition class="rounded-xl border border-rose-200 bg-rose-50/60 p-3.5 space-y-2.5" style="display: none;">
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

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">পাসওয়ার্ড (Password — min 8 chars)</label>
                                <input id="password" name="password" type="password" required placeholder="••••••••" class="w-full h-10 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors">
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">পাসওয়ার্ড নিশ্চিত করুন (Confirm)</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" required placeholder="••••••••" class="w-full h-10 rounded-lg border border-slate-300/90 bg-white/90 px-3.5 text-sm hover:border-[#00A859]/60 focus:border-[#00A859] focus:ring-2 focus:ring-[#00A859]/20 focus:outline-none transition-colors">
                            </div>
                        </div>

                        <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-[0_8px_20px_rgba(0,168,89,0.28)] hover:shadow-[0_12px_24px_rgba(0,168,89,0.38)] transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                            <span>অ্যাকাউন্ট তৈরি করুন (Create Account)</span>
                            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<x-layout.footer variant="home" :no-margin="true" />
@endsection

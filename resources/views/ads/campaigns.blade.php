<!DOCTYPE html>
<html class="scroll-smooth" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Native Ads Campaign Manager — findmyproperties.xyz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { background: #F8F9FC; color: #191C1E; font-family: 'Inter', sans-serif; }
        .font-display-num { font-family: 'Plus Jakarta Sans', sans-serif; font-variant-numeric: tabular-nums; }
        [x-cloak] { display: none !important; }
        .shadcn-card { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.75rem; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04); }
        .shadcn-input, .shadcn-select, .shadcn-textarea { width: 100%; border: 1px solid #CBD5E1; border-radius: 0.5rem; background: #FFFFFF; padding: 0.5rem 0.75rem; font-size: 0.875rem; }
        .shadcn-input:focus, .shadcn-select:focus, .shadcn-textarea:focus { outline: none; border-color: #00A859; box-shadow: 0 0 0 3px rgba(0, 168, 89, 0.14); }
        .shadcn-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem; border-radius: 0.5rem; padding: 0.5rem 0.875rem; font-size: 0.8125rem; font-weight: 600; cursor: pointer; }
        .shadcn-btn-primary { background: #00A859; color: #FFFFFF; border: 1px solid #00A859; }
        .shadcn-btn-secondary { background: #FFFFFF; color: #191C1E; border: 1px solid #CBD5E1; }
        .shadcn-badge { display: inline-flex; align-items: center; border-radius: 9999px; padding: 0.1875rem 0.625rem; font-size: 0.75rem; font-weight: 600; }
        .badge-emerald { background: #DCFCE7; color: #006D38; }
        .badge-amber { background: #FEF3C7; color: #92400E; }
        .badge-red { background: #FEE2E2; color: #B91C1C; }
        .badge-slate { background: #F1F5F9; color: #334155; }
        .shadcn-table-wrap { overflow-x: auto; border: 1px solid #E2E8F0; border-radius: 0.75rem; background: #FFFFFF; }
        .shadcn-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        .shadcn-table thead th { background: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 0.75rem 1rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: #475569; }
        .shadcn-table tbody td { padding: 0.875rem 1rem; border-bottom: 1px solid #F1F5F9; vertical-align: middle; }
    </style>
</head>
<body class="min-h-screen antialiased" x-data="{ createModalOpen: false }">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.jpg') }}" alt="FindMyProperties.xyz" class="h-9 w-9 rounded-lg object-cover border border-slate-200">
                    <div>
                        <div class="font-display-num text-sm font-bold tracking-tight">findmyproperties<span class="text-[#00A859]">.xyz</span></div>
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Internal Native Ads Studio</div>
                    </div>
                </a>
                <span class="hidden md:inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-[#006D38]">
                    100% First-Party Inventory • Zero Google AdSense
                </span>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('notifications.index') }}" class="shadcn-btn shadcn-btn-secondary text-xs">Notifications</a>
                @if (auth()->user()?->is_platform_admin)
                    <a href="{{ route('admin.ads.index') }}" class="shadcn-btn shadcn-btn-secondary text-xs">Admin Ad Queue</a>
                @endif
                <button type="button" @click="createModalOpen = true" class="shadcn-btn shadcn-btn-primary text-xs">
                    <span class="material-symbols-outlined text-[16px]">add</span>
                    New Native Campaign
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#006D38]">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-[#B91C1C]">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-[#B91C1C]">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Internal Placement Inventory Rate Cards --}}
        <section>
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display-num text-base font-bold text-[#191C1E]">Available Internal Placements</h2>
                <span class="text-xs text-slate-500">All placements display clear Sponsored / Featured labels</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach ($placements as $placement)
                    <div data-motion-hero class="shadcn-card p-4 space-y-1.5">
                        <span class="shadcn-badge badge-emerald">{{ ucwords(str_replace('_', ' ', $placement->ad_type)) }}</span>
                        <div class="font-semibold text-sm text-[#191C1E] leading-snug pt-1">{{ $placement->name }}</div>
                        <div class="font-display-num text-lg font-bold text-[#006D38]">
                            ৳{{ number_format((float) $placement->daily_base_price_bdt, 0) }}<span class="text-xs font-normal text-slate-500">/day</span>
                        </div>
                        <div class="text-[11px] text-slate-500">Max {{ $placement->max_slots }} concurrent slots</div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Advertiser Campaigns Table --}}
        <section class="space-y-3">
            <h2 class="font-display-num text-base font-bold text-[#191C1E]">Your Native Ad Campaigns</h2>
            <div class="shadcn-table-wrap">
                <table class="shadcn-table">
                    <thead>
                        <tr>
                            <th>Campaign & Creative</th>
                            <th>Type & Billing</th>
                            <th>Budget / Spent</th>
                            <th>Fraud-Checked Performance</th>
                            <th>Approval / Status</th>
                            <th class="text-right">Controls</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($campaigns as $campaign)
                            @php
                                $impr = (int) ($campaign->creatives_sum_impressions_count ?? 0);
                                $clicks = (int) ($campaign->creatives_sum_clicks_count ?? 0);
                                $ctr = $impr > 0 ? round(($clicks / $impr) * 100, 2) : 0;
                            @endphp
                            <tr>
                                <td class="max-w-xs">
                                    <div class="font-semibold text-[#191C1E]">{{ $campaign->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $campaign->organization?->name ?? 'Personal Advertiser' }}</div>
                                    @foreach ($campaign->creatives->take(1) as $creative)
                                        <div class="mt-1 text-xs text-[#006D38] truncate">
                                            {{ $creative->badge_label }}: "{{ $creative->headline }}"
                                        </div>
                                        <a href="{{ route('ads.click', $creative) }}" class="text-[11px] text-slate-400 hover:underline">
                                            Test click link (/ads/click/{{ $creative->id }})
                                        </a>
                                    @endforeach
                                </td>
                                <td class="text-xs">
                                    <div class="font-medium">{{ ucwords(str_replace('_', ' ', $campaign->ad_type)) }}</div>
                                    <div class="text-slate-500 uppercase">{{ $campaign->billing_model }}</div>
                                </td>
                                <td class="font-display-num text-xs">
                                    <div class="font-bold">৳{{ number_format((float) $campaign->budget_bdt, 0) }}</div>
                                    <div class="text-slate-500">Spent: ৳{{ number_format((float) $campaign->spent_bdt, 0) }}</div>
                                </td>
                                <td class="font-display-num text-xs">
                                    <div>{{ number_format($impr) }} impressions</div>
                                    <div>{{ number_format($clicks) }} clicks ({{ $ctr }}% CTR)</div>
                                </td>
                                <td>
                                    <div class="flex flex-col gap-1 items-start">
                                        <span class="shadcn-badge {{ $campaign->approval_status === 'approved' ? 'badge-emerald' : ($campaign->approval_status === 'rejected' ? 'badge-red' : 'badge-amber') }}">
                                            {{ ucfirst($campaign->approval_status) }}
                                        </span>
                                        <span class="shadcn-badge badge-slate">{{ ucfirst($campaign->status) }}</span>
                                    </div>
                                </td>
                                <td class="text-right">
                                    @if ($campaign->approval_status === 'approved' && in_array($campaign->status, ['active', 'paused'], true))
                                        <form method="POST" action="{{ route('ads.campaigns.toggle', $campaign) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="shadcn-btn shadcn-btn-secondary text-xs">
                                                {{ $campaign->status === 'active' ? 'Pause' : 'Resume' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Awaiting review</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-slate-500">
                                    No native ad campaigns yet. Click "New Native Campaign" to launch an internal promotion.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $campaigns->links() }}</div>
        </section>
    </main>

    {{-- Create Campaign Modal --}}
    <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div @click.away="createModalOpen = false" class="shadcn-card w-full max-w-2xl p-6 space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="font-display-num text-base font-bold text-[#191C1E]">Launch Internal Native Ad Campaign</h3>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form method="POST" action="{{ route('ads.campaigns.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Campaign Name</label>
                        <input type="text" name="name" required class="shadcn-input" placeholder="e.g. Gulshan Lakeview Duplex Launch Boost">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Native Inventory Type</label>
                        <select name="ad_type" class="shadcn-select" required>
                            @foreach ($adTypes as $type)
                                <option value="{{ $type }}">{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Placement Slot</label>
                        <select name="placement_id" class="shadcn-select" required>
                            @foreach ($placements as $pl)
                                <option value="{{ $pl->id }}">{{ $pl->name }} (৳{{ number_format((float) $pl->daily_base_price_bdt, 0) }}/d)</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Billing Model</label>
                        <select name="billing_model" class="shadcn-select">
                            <option value="fixed_slot">Fixed Slot</option>
                            <option value="cpc">Cost Per Click (CPC)</option>
                            <option value="cpm">Cost Per 1,000 Impressions (CPM)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Total Budget (BDT)</label>
                        <input type="number" name="budget_bdt" min="500" step="100" value="15000" required class="shadcn-input">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Start Date</label>
                        <input type="date" name="starts_at" value="{{ now()->toDateString() }}" required class="shadcn-input">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">End Date</label>
                        <input type="date" name="ends_at" value="{{ now()->addDays(14)->toDateString() }}" required class="shadcn-input">
                    </div>

                    @if ($organizations->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold mb-1">Organization (Optional)</label>
                            <select name="organization_id" class="shadcn-select">
                                <option value="">Personal Account</option>
                                @foreach ($organizations as $org)
                                    <option value="{{ $org->id }}">{{ $org->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($properties->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold mb-1">Promoted Property (Optional)</label>
                            <select name="property_id" class="shadcn-select">
                                <option value="">None / General Brand Promo</option>
                                @foreach ($properties as $prop)
                                    <option value="{{ $prop->id }}">{{ $prop->reference_code }} — {{ $prop->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Ad Creative Headline</label>
                        <input type="text" name="headline" required class="shadcn-input" placeholder="e.g. Ready 4-Bed Corner Apartment in Uttara Sector 7">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Subheadline</label>
                        <input type="text" name="subheadline" class="shadcn-input" placeholder="RAJUK approved • Direct developer price • Book private tour">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Transparency Badge</label>
                        <select name="badge_label" class="shadcn-select">
                            <option value="Sponsored">Sponsored</option>
                            <option value="Featured">Featured</option>
                            <option value="Promoted">Promoted</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Internal Destination Path</label>
                        <input type="text" name="destination_url" value="/listings" class="shadcn-input" placeholder="/properties/your-slug">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="createModalOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                    <button type="submit" class="shadcn-btn shadcn-btn-primary">Submit for Admin Approval</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

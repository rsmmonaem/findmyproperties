@extends('layouts.admin')

@section('title', 'Users & Personas — findmyproperties.xyz')
@section('page_title', 'Users & Multi-Persona Directory')
@section('page_subtitle', 'Edit user profiles, manage account status/blocking, and govern Terms of Use.')

@section('content')
    <div class="space-y-6" x-data="{ editModal: false, termsModal: false, editUser: { id: '', name: '', email: '', phone: '', active_persona: 'buyer', preferred_locale: 'bn' } }">
        <!-- Search & Filter + Terms of Use Trigger -->
        <div class="shadcn-card p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search name, email, phone..." class="shadcn-input sm:col-span-2">
                <select name="persona" class="shadcn-select">
                    <option value="">All Personas</option>
                    @foreach (['buyer', 'seller', 'agent'] as $p)
                        <option value="{{ $p }}" @selected($filters['persona'] === $p)>Persona: {{ ucfirst($p) }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <select name="status" class="shadcn-select">
                        <option value="">All Status</option>
                        @foreach (['active', 'suspended', 'blocked', 'deactivated'] as $st)
                            <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="shadcn-btn shadcn-btn-primary">Filter</button>
                </div>
            </form>
            <button @click="termsModal = true" type="button" class="shadcn-btn border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold shrink-0">
                <span class="material-symbols-outlined text-[16px] mr-1">gavel</span>
                Edit Terms of Use (v{{ $termsSetting->current_version }})
            </button>
        </div>

        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>User Identity</th>
                        <th>Signup Persona</th>
                        <th>Active &amp; Available Personas</th>
                        <th>Activity &amp; Orgs</th>
                        <th>Status</th>
                        <th class="text-right">Controls</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-[#191C1E]">{{ $user->name }}</span>
                                    @if ($user->is_platform_admin)
                                        <span class="shadcn-badge badge-emerald">Admin</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500">{{ $user->email ?? 'No email' }} • {{ $user->phone ?? 'No phone' }}</div>
                            </td>
                            <td>
                                <span class="shadcn-badge badge-slate">{{ ucfirst($user->signup_persona) }}</span>
                            </td>
                            <td>
                                <div class="text-xs font-semibold text-[#006D38]">Active: {{ ucfirst($user->active_persona) }}</div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @foreach ($user->personas as $up)
                                        <span class="shadcn-badge {{ $up->status === 'active' ? 'badge-blue' : 'badge-slate' }}">
                                            {{ ucfirst($up->persona) }} ({{ $up->completion_pct }}%)
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="text-xs text-slate-600">
                                <div>{{ $user->properties_count }} listings • {{ $user->buyer_requirements_count }} reqs</div>
                                <div>{{ $user->ownedOrganizations->count() }} owned orgs</div>
                            </td>
                            <td>
                                <span class="shadcn-badge {{ $user->status === 'active' ? 'badge-emerald' : (in_array($user->status, ['suspended', 'blocked']) ? 'badge-red' : 'badge-slate') }}">
                                    {{ ucfirst($user->status) }}
                                </span>
                            </td>
                            <td class="text-right whitespace-nowrap space-x-1">
                                <button
                                    @click="editUser = { id: '{{ $user->id }}', name: @js($user->name), email: @js($user->email ?? ''), phone: @js($user->phone ?? ''), active_persona: '{{ $user->active_persona }}', preferred_locale: '{{ $user->preferred_locale ?? 'bn' }}' }; editModal = true"
                                    type="button"
                                    class="shadcn-btn border border-slate-200 bg-white hover:bg-slate-50 text-xs">
                                    Edit
                                </button>
                                @if ((string) auth()->id() !== (string) $user->id)
                                    <form method="POST" action="{{ route('admin.users.status', $user) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        @if ($user->status === 'active')
                                            <input type="hidden" name="status" value="blocked">
                                            <input type="hidden" name="reason" value="Blocked via Admin Users Directory">
                                            <button type="submit" class="shadcn-btn shadcn-btn-danger text-xs">Block</button>
                                        @else
                                            <input type="hidden" name="status" value="active">
                                            <input type="hidden" name="reason" value="Activated via Admin Users Directory">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Activate</button>
                                        @endif
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Current</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-slate-500">No users matched your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $users->links() }}</div>

        <!-- Edit User Modal -->
        <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-lg font-bold text-[#191C1E]">Edit User Profile</h3>
                    <button @click="editModal = false" type="button" class="text-slate-400 hover:text-slate-700"><span class="material-symbols-outlined">close</span></button>
                </div>
                <form :action="'/admin/users/' + editUser.id" method="POST" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name *</label>
                        <input type="text" name="name" x-model="editUser.name" required class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                            <input type="email" name="email" x-model="editUser.email" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Phone</label>
                            <input type="text" name="phone" x-model="editUser.phone" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Active Persona</label>
                            <select name="active_persona" x-model="editUser.active_persona" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                                <option value="buyer">Buyer</option>
                                <option value="seller">Seller</option>
                                <option value="agent">Agent</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Preferred Language</label>
                            <select name="preferred_locale" x-model="editUser.preferred_locale" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                                <option value="bn">Bangla (bn)</option>
                                <option value="en">English (en)</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="editModal = false" type="button" class="h-9 px-4 rounded-lg border border-slate-200 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="h-9 px-5 rounded-lg bg-[#00A859] text-white text-xs font-semibold">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Terms of Use Modal -->
        <div x-show="termsModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-lg font-bold text-[#191C1E]">Edit Platform Terms of Use (v{{ $termsSetting->current_version }})</h3>
                    <button @click="termsModal = false" type="button" class="text-slate-400 hover:text-slate-700"><span class="material-symbols-outlined">close</span></button>
                </div>
                <form action="{{ route('admin.users.terms.update') }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Terms of Use Content *</label>
                        <textarea name="terms_of_use" rows="6" required class="w-full p-3 rounded-lg border border-slate-200 text-sm">{{ $termsSetting->value }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Update Reason (Audit Log)</label>
                        <input type="text" name="reason" placeholder="e.g., Updated user privacy & verification terms" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="termsModal = false" type="button" class="h-9 px-4 rounded-lg border border-slate-200 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="h-9 px-5 rounded-lg bg-[#00A859] text-white text-xs font-semibold">Publish New Version</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

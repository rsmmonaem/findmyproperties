@props([
    'property',
])

@php
    $user = auth()->user();
    $org = $property->organization;
@endphp

<div id="contact-seller" class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-[0_4px_24px_-4px_rgba(25,28,30,0.08)]">
    <div class="flex items-center justify-between pb-space-sm mb-space-md border-b border-surface-container">
        <div>
            <span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-bold block">Direct CRM Enquiry</span>
            <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Contact Seller / Agent</h2>
        </div>
        <div class="w-10 h-10 rounded-xl bg-primary-fixed/40 text-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">support_agent</span>
        </div>
    </div>

    @if(session('enquiry_success'))
        <div class="mb-space-md p-3.5 rounded-xl bg-primary-fixed/40 border border-primary/20 text-on-primary-fixed font-label-md text-label-md flex items-start gap-2">
            <span class="material-symbols-outlined text-primary text-[20px] shrink-0">check_circle</span>
            <span>{{ session('enquiry_success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-space-md p-3.5 rounded-xl bg-error-container text-on-error-container font-body-sm text-body-sm">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('listings.enquire', $property) }}" method="POST" class="space-y-space-sm">
        @csrf
        <input type="hidden" name="utm_source" value="{{ request('utm_source') }}">
        <input type="hidden" name="utm_medium" value="{{ request('utm_medium') }}">
        <input type="hidden" name="utm_campaign" value="{{ request('utm_campaign') }}">
        <input type="hidden" name="utm_content" value="{{ request('utm_content') }}">
        <input type="hidden" name="utm_term" value="{{ request('utm_term') }}">

        <div>
            <label for="enquiry_customer_name" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Your Full Name <span class="text-highlight-red">*</span></label>
            <input id="enquiry_customer_name"
                   name="customer_name"
                   type="text"
                   required
                   value="{{ old('customer_name', $user?->name) }}"
                   placeholder="e.g. Farhana Yasmin"
                   class="w-full h-11 px-3 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md border border-outline-variant/50 focus:bg-surface-container-lowest focus:border-primary focus:ring-2 focus:ring-primary-container/20 outline-none transition-all">
        </div>

        <div>
            <label for="enquiry_customer_phone" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Phone / WhatsApp <span class="text-highlight-red">*</span></label>
            <input id="enquiry_customer_phone"
                   name="customer_phone"
                   type="tel"
                   required
                   value="{{ old('customer_phone', $user?->phone) }}"
                   placeholder="+880 1711 000 000"
                   class="w-full h-11 px-3 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md border border-outline-variant/50 focus:bg-surface-container-lowest focus:border-primary focus:ring-2 focus:ring-primary-container/20 outline-none transition-all">
        </div>

        <div>
            <label for="enquiry_customer_email" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Email Address</label>
            <input id="enquiry_customer_email"
                   name="customer_email"
                   type="email"
                   value="{{ old('customer_email', $user?->email) }}"
                   placeholder="you@example.com"
                   class="w-full h-11 px-3 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md border border-outline-variant/50 focus:bg-surface-container-lowest focus:border-primary focus:ring-2 focus:ring-primary-container/20 outline-none transition-all">
        </div>

        <div>
            <label class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Preferred Contact Channel</label>
            <div class="grid grid-cols-3 gap-1.5">
                @foreach(['phone' => 'Phone Call', 'whatsapp' => 'WhatsApp', 'email' => 'Email'] as $channelVal => $channelLabel)
                    <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl bg-surface-container-low hover:bg-surface-container cursor-pointer font-label-sm text-label-sm text-on-surface border border-outline-variant/40">
                        <input type="radio" name="preferred_contact" value="{{ $channelVal }}" @checked(old('preferred_contact', 'phone') === $channelVal) class="accent-primary">
                        <span>{{ $channelLabel }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label for="enquiry_message" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Message / Viewing Request</label>
            <textarea id="enquiry_message"
                      name="message"
                      rows="3"
                      placeholder="I am interested in {{ $property->title }} ({{ $property->reference_code }}). Please share viewing availability."
                      class="w-full p-3 bg-surface-container-low text-on-surface rounded-xl font-body-sm text-body-sm border border-outline-variant/50 focus:bg-surface-container-lowest focus:border-primary focus:ring-2 focus:ring-primary-container/20 outline-none transition-all">{{ old('message') }}</textarea>
        </div>

        <label class="flex items-start gap-2 cursor-pointer text-xs text-on-surface-variant pt-1">
            <input type="checkbox" name="consent_given" value="1" required class="accent-primary rounded mt-0.5 w-4 h-4 shrink-0">
            <span>I consent to share my contact details directly with <strong>{{ $org?->name ?? 'the verified seller' }}</strong> for this property enquiry.</span>
        </label>

        <button type="submit"
                class="w-full h-12 bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold rounded-xl transition-all shadow-[0_4px_12px_rgba(0,168,89,0.28)] flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99]">
            <span class="material-symbols-outlined text-[20px]">send</span>
            <span>Send Direct Enquiry</span>
        </button>
    </form>

    @if($org?->phone)
        @php
            $waDigits = preg_replace('/[^0-9]/', '', (string) $org->phone);
        @endphp
        <div class="mt-space-sm pt-space-sm border-t border-surface-container flex items-center gap-2">
            <a href="tel:{{ $org->phone }}"
               class="flex-1 h-10 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md font-semibold flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[18px] text-primary">call</span>
                <span>Call Desk</span>
            </a>
            @if($waDigits)
                <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Hello, I am interested in '.$property->title.' ('.$property->reference_code.') on FindMyProperties.xyz') }}"
                   target="_blank"
                   rel="noopener"
                   class="flex-1 h-10 rounded-xl bg-[#25D366]/10 hover:bg-[#25D366]/20 text-[#075E54] font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">chat</span>
                    <span>WhatsApp</span>
                </a>
            @endif
        </div>
    @endif
</div>

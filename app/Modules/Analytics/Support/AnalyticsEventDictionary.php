<?php

namespace App\Modules\Analytics\Support;

final class AnalyticsEventDictionary
{
    /**
     * Authoritative first-party event dictionary (docs/analytics/EVENT_DICTIONARY.md).
     *
     * @var list<string>
     */
    public const ALLOWED_EVENTS = [
        'page_view',
        'property_view',
        'property_search',
        'filter_applied',
        'property_saved',
        'buyer_requirement_created',
        'contact_form_opened',
        'contact_form_submitted',
        'lead_created',
        'agent_profile_view',
        'seller_profile_view',
        'listing_created',
        'listing_published',
        'ad_impression',
        'ad_click',
        'registration_completed',
        'login_completed',
        'persona_switched',
    ];

    /**
     * PII keys that must be stripped before persisting analytics payloads.
     *
     * @var list<string>
     */
    public const FORBIDDEN_PII_KEYS = [
        'phone',
        'mobile',
        'whatsapp',
        'whatsapp_number',
        'customer_phone',
        'contact_phone',
        'email',
        'customer_email',
        'contact_email',
        'message',
        'notes',
        'body',
        'name',
        'customer_name',
        'full_name',
        'full_name_bn',
        'nid',
        'nid_number',
        'nid_number_masked',
        'password',
        'token',
        'address',
        'street',
        'ip',
        'ip_address',
        'user_agent',
    ];
}

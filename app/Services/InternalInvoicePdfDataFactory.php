<?php

namespace App\Services;

use App\Models\Internal_Invoices;
use App\Models\Invoice_settings;
use App\Models\User;

class InternalInvoicePdfDataFactory
{
    public static function make(Internal_Invoices $internalInvoice, User $subscriber, User $company): object
    {
        $invoiceSetting = Invoice_settings::forUser((int) $subscriber->id);
        $isSubscriptionInvoice = $internalInvoice->isSubscriptionApInvoice();

        return (object) [
            'invoice_no' => $internalInvoice->invoice_no,
            'invoice_date' => $internalInvoice->created_at,
            'due_date' => $internalInvoice->due_date,
            'status' => $internalInvoice->status,
            'detail' => $internalInvoice->detail,
            'amount' => $internalInvoice->amount,
            // Every line of the invoice (a mid-term upgrade adds the adjustment fee as a second line).
            'items' => app(InvoiceItemService::class)->itemsForMail($internalInvoice),
            'discount' => $internalInvoice->discount,
            'tax' => $internalInvoice->tax,
            'tax_label' => $internalInvoice->tax_label ?? $invoiceSetting?->tax_label,
            // Subscription fees are always paid in advance at checkout, so adwiseri's invoice carries
            // no payment link or QR (and never the subscriber's own, which is meant for their clients).
            'payment_link' => $isSubscriptionInvoice ? null : ($internalInvoice->payment_link ?? $invoiceSetting?->payment_link),
            'payment_qr_code' => $isSubscriptionInvoice ? null : ($internalInvoice->payment_qr_code ?? $invoiceSetting?->payment_qr_code),
            'invoice_note' => $internalInvoice->invoice_note,
            'total' => $internalInvoice->total,
            'currency' => 'USD',
            'name' => trim((string) ($subscriber->organization ?: $subscriber->name)),
            // The invoice keeps the address as it was when it was made; any part left empty then
            // (often, before the profile was filled in) comes from the subscriber's profile now.
            'to_email' => $internalInvoice->to_email ?: $subscriber->email,
            'to_address' => $internalInvoice->to_address ?: $subscriber->address_line,
            'to_city' => $internalInvoice->to_city ?: $subscriber->city,
            'to_state' => $internalInvoice->to_state ?: $subscriber->state,
            'to_country' => $internalInvoice->to_country ?: $subscriber->country,
            'to_pincode' => $internalInvoice->to_pincode ?: $subscriber->pincode,
            'company_name' => $company->organization ?: 'adwiseri',
            'from_email' => $company->email,
            'display_from_email' => $company->email,
            'subscriber_id' => $subscriber->id,
            'user_id' => $subscriber->id,
            'invoice_id' => $internalInvoice->id,
            'token' => $internalInvoice->token,
            // adwiseri's own invoice: the brand's violet logo (as on the site), not the admin upload.
            'logo' => null,
            'logo_path' => file_exists(public_path(\App\Support\InvoiceIssuerLogo::PLATFORM_LOGO))
                ? \App\Support\InvoiceIssuerLogo::PLATFORM_LOGO
                : (!empty($company->organization_logo) ? 'web_assets/users/logos/' . $company->organization_logo : null),
        ];
    }
}

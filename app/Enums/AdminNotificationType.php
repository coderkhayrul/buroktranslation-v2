<?php

declare(strict_types=1);

namespace App\Enums;

/** What the admin topbar bell reports, who receives it (by permission), and how it looks. */
enum AdminNotificationType: string
{
    case OrderPaid = 'order_paid';
    case OrderAwaitingTransfer = 'order_awaiting_transfer';
    case QuoteAccepted = 'quote_accepted';
    case ContactMessage = 'contact_message';
    case LinguistUpload = 'linguist_upload';
    case LinguistApplication = 'linguist_application';
    case ReviewPending = 'review_pending';

    /** Admins holding this permission receive it (Super Admins receive everything). */
    public function permission(): AdminPermission
    {
        return match ($this) {
            self::OrderPaid, self::OrderAwaitingTransfer, self::QuoteAccepted, self::LinguistUpload => AdminPermission::OrdersView,
            self::ContactMessage => AdminPermission::SupportView,
            self::LinguistApplication => AdminPermission::LinguistsView,
            self::ReviewPending => AdminPermission::CustomersView,
        };
    }

    /** Font Awesome icon (fa-solid). */
    public function icon(): string
    {
        return match ($this) {
            self::OrderPaid => 'fa-cart-shopping',
            self::OrderAwaitingTransfer => 'fa-building-columns',
            self::QuoteAccepted => 'fa-file-signature',
            self::ContactMessage => 'fa-envelope',
            self::LinguistUpload => 'fa-file-arrow-up',
            self::LinguistApplication => 'fa-user-pen',
            self::ReviewPending => 'fa-star',
        };
    }

    /** admin.css icon tone: '' (info), 'warn' or 'critical'. */
    public function tone(): string
    {
        return match ($this) {
            self::OrderAwaitingTransfer => 'warn',
            default => '',
        };
    }
}

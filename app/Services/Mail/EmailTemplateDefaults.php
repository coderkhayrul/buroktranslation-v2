<?php

declare(strict_types=1);

namespace App\Services\Mail;

/**
 * The built-in email templates. Seeded once; "Restore default" in the admin copies these back.
 * Placeholders are written {like_this} and filled in by EmailTemplateService.
 */
final class EmailTemplateDefaults
{
    /** @return array<string, array<string, mixed>> keyed by template key */
    public static function all(): array
    {
        return [
            'auth.password_reset' => [
                'name' => 'Password reset',
                'audience' => 'customer',
                'description' => 'Sent when a customer, admin or linguist asks to reset their password.',
                'subject' => 'Reset your {site_name} password',
                'greeting' => 'Hi {name},',
                'body' => "We received a request to reset the password for your account.\n\nThis link expires in {expire_minutes} minutes.",
                'action_text' => 'Choose a new password',
                'outro' => "If you didn't ask for this, you can ignore this email. Your password won't change.",
                'placeholders' => ['site_name', 'name', 'expire_minutes'],
            ],
            'auth.verify_email' => [
                'name' => 'Confirm email address',
                'audience' => 'customer',
                'description' => 'Sent after a customer creates an account.',
                'subject' => 'Confirm your email for {site_name}',
                'greeting' => 'Welcome to {site_name}, {name}!',
                'body' => 'Please confirm your email address to finish setting up your account.',
                'action_text' => 'Confirm email address',
                'outro' => "If you didn't create an account, you can ignore this email.",
                'placeholders' => ['site_name', 'name'],
            ],
            'order.placed' => [
                'name' => 'Order placed',
                'audience' => 'customer',
                'description' => 'Order confirmation: sent when the payment goes through, or when a bank transfer order is placed.',
                'subject' => 'Order {order_number} confirmed',
                'greeting' => 'Hi {name},',
                'body' => "Thanks for your order. We've received your documents and a linguist will start shortly.\n\nOrder: {order_number}\nTotal: {order_total}\nEstimated delivery: {delivery_date}",
                'action_text' => 'Track your order',
                'outro' => 'Questions? Reply to this email or call {support_phone}.',
                'placeholders' => ['site_name', 'name', 'order_number', 'order_total', 'delivery_date', 'support_phone'],
            ],
            'order.delivered' => [
                'name' => 'Order delivered',
                'audience' => 'customer',
                'description' => 'Sent when the finished translation is released to the customer.',
                'subject' => 'Your translation for order {order_number} is ready',
                'greeting' => 'Hi {name},',
                'body' => 'Your translation is finished and ready to download.',
                'action_text' => 'Download translation',
                'outro' => "Need a change? Reply to this email and we'll revise it free of charge.",
                'placeholders' => ['site_name', 'name', 'order_number'],
            ],
            'order.linguist_assigned' => [
                'name' => 'Linguist assigned',
                'audience' => 'customer',
                'description' => 'Tells the customer a linguist is working on their order (when Settings -> Notifications allows it).',
                'subject' => 'A linguist is working on order {order_number}',
                'greeting' => 'Hi {name},',
                'body' => '{linguist_name} is now translating your document ({language_pair}). We will email you as soon as it is ready.',
                'action_text' => 'Track your order',
                'outro' => null,
                'placeholders' => ['site_name', 'name', 'order_number', 'linguist_name', 'language_pair'],
            ],
            'quote.sent' => [
                'name' => 'Custom quote',
                'audience' => 'customer',
                'description' => 'Sends the customer a private link to review, accept and pay a custom quote.',
                'subject' => 'Your quote {reference} from {site_name}',
                'greeting' => 'Hi {name},',
                'body' => "Here is the price for your translation.\n\nQuote: {reference}\nTotal: {quote_total}\nValid until: {valid_until}\n\nOpen the link to see the details, accept the quote and pay.",
                'action_text' => 'Review and accept',
                'outro' => 'Questions? Reply to this email.',
                'placeholders' => ['site_name', 'name', 'reference', 'quote_total', 'valid_until'],
            ],
            'business.invitation' => [
                'name' => 'Team invitation',
                'audience' => 'customer',
                'description' => 'Invites someone to join a business account. The link works for 7 days.',
                'subject' => '{inviter_name} invited you to {company} on {site_name}',
                'greeting' => 'Hi,',
                'body' => "{inviter_name} invited you to join {company} on {site_name} as {role}.\n\nOrders you place as a team member use your company's rates and billing.\n\nSign in (or create an account with this email address), then open the link to join. The invitation expires on {expires_at}.",
                'action_text' => 'Join the team',
                'outro' => "Not expecting this? You can ignore this email.",
                'placeholders' => ['site_name', 'inviter_name', 'company', 'role', 'expires_at'],
            ],
            'linguist.application_approved' => [
                'name' => 'Linguist application approved',
                'audience' => 'linguist',
                'description' => 'Sent when an admin approves an application. The button sets the password for the linguist portal.',
                'subject' => 'Welcome to the {site_name} linguist team',
                'greeting' => 'Hi {name},',
                'body' => "Good news: your application {reference} is approved.\n\nChoose a password to open your linguist portal. The link works for {expire_minutes} minutes; after that, use \"Forgot password\" on the sign-in page.",
                'action_text' => 'Choose your password',
                'outro' => 'Questions? Reply to this email.',
                'placeholders' => ['site_name', 'name', 'reference', 'expire_minutes'],
            ],
            'linguist.application_rejected' => [
                'name' => 'Linguist application not accepted',
                'audience' => 'linguist',
                'description' => 'Sent when an admin rejects an application (if the admin chooses to notify the applicant).',
                'subject' => 'Your application to {site_name}',
                'greeting' => 'Hi {name},',
                'body' => "Thank you for applying to translate with {site_name}. After reviewing application {reference}, we can't offer you work right now.",
                'action_text' => null,
                'outro' => 'You are welcome to apply again in 6 months.',
                'placeholders' => ['site_name', 'name', 'reference'],
            ],
            'linguist.assigned' => [
                'name' => 'New assignment',
                'audience' => 'linguist',
                'description' => 'Tells a linguist about an order assigned to them.',
                'subject' => 'New assignment: {order_number}',
                'greeting' => 'Hi {name},',
                'body' => "You've been assigned order {order_number} ({language_pair}).\n\nDue: {due_date}",
                'action_text' => 'Open assignment',
                'outro' => null,
                'placeholders' => ['site_name', 'name', 'order_number', 'language_pair', 'due_date'],
            ],
        ];
    }
}

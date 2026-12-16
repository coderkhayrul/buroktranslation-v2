<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BusinessAccount;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Services\Content\HtmlSanitizer;
use Illuminate\Database\Seeder;

/**
 * The FAQ page's topics and questions from the design (generated from _frontend_design/faq.html).
 * Topic icons live in config/frontend.php (faq_icons). Safe to run again: existing categories (by slug) and questions (by text) are left as the team edited them.
 */
class FaqSeeder extends Seeder
{
    public function run(HtmlSanitizer $sanitizer): void
    {
        foreach ($this->topics() as $order => [$slug, $name, $questions]) {
            $category = FaqCategory::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $order + 1]);

            foreach ($questions as $i => [$question, $answer]) {
                // Business accounts are switched off (config/features.php): their FAQ stays unpublished and unmentioned.
                $business = BusinessAccount::enabled();
                Faq::query()->firstOrCreate(['question' => $question], [
                    'answer' => $sanitizer->clean($business ? $answer : str_replace(' Business accounts can pay by monthly invoice.', '', $answer), HtmlSanitizer::BASIC),
                    'faq_category_id' => $category->id,
                    'is_published' => $business || $question !== 'Do you offer business accounts?',
                    'show_on_homepage' => false,
                    'sort_order' => $i + 1,
                ]);
            }
        }
    }

    /** @return list<array{0: string, 1: string, 2: list<array{0: string, 1: string}>}> */
    private function topics(): array
    {
        return [
            ['ordering', 'Ordering', [
                ['How do I place an order?', '<p>Go to <a href="/order">Start your order</a>, choose certified or standard translation, pick your languages, upload your files and pay. It takes about two minutes, and you don\'t need an account.</p>'],
                ['What file types can I upload?', '<p>PDF, JPG, PNG and Word files, up to 25 MB each and 10 files per order. Clear phone photos work fine, as long as every corner of the page is visible.</p>'],
                ['Do I need to create an account?', '<p>No. You can order as a guest. An account lets you track every order, download translations again and reorder faster. <a href="/register">Create one for free</a>.</p>'],
                ['Can I add files after placing an order?', '<p>Yes, within the first hour. Reply to your confirmation email with the new files, or use "Add files" on the <a href="/track">tracking page</a>. We\'ll update the price before any extra charge.</p>'],
                ['Can I order several languages at once?', '<p>Yes. Each target language is priced separately and translated in parallel, so the delivery time stays the same.</p>'],
            ]],
            ['pricing', 'Pricing and payment', [
                ['How much does a certified translation cost?', '<p>$22 per page, where a page is one side with up to 250 words. There\'s no minimum order. See all rates on the <a href="/pricing">pricing page</a>.</p>'],
                ['How much does a standard translation cost?', '<p>$0.08 per word, with a $25 minimum order. You can paste your text into the <a href="/standard#count">word counter</a> to see the price.</p>'],
                ['Are there any hidden fees?', '<p>No. The price at checkout includes the translation, the certificate, the second-linguist review and free revisions. Taxes, where they apply, are shown before you pay.</p>'],
                ['Which payment methods do you accept?', '<p>Visa, Mastercard, American Express, PayPal and bank transfer. Business accounts can pay by monthly invoice.</p>'],
                ['Do some languages cost more?', '<p>No. All 70+ languages are the same price.</p>'],
            ]],
            ['certified', 'Certified translation', [
                ['Will USCIS accept your translations?', '<p>Yes. Our certified translations meet USCIS requirements, and we guarantee acceptance. If one is rejected because of the translation, we fix it free or refund you.</p>'],
                ['What\'s the difference between certified and notarized?', '<p>A certified translation includes a signed statement that it\'s accurate. Notarization only confirms who signed that statement. USCIS doesn\'t need notarization, but some courts and foreign offices do.</p>'],
                ['Can you add an apostille?', '<p>Yes, for $89 including notarization. You need one when a document will be used in another country that is part of the Hague Apostille Convention.</p>'],
                ['How do you spell names?', '<p>We use the spelling from your passport if you tell us. Otherwise we use standard transliteration, and you can ask for changes free of charge.</p>'],
            ]],
            ['delivery', 'Delivery and shipping', [
                ['How long does a translation take?', '<p>Certified orders up to 3 pages and standard orders up to 1,500 words are ready in 24 hours. Rush delivery brings that to about 12 hours.</p>'],
                ['How do I receive my translation?', '<p>By email as a PDF, and in your account if you have one. You can also add a printed copy by mail at checkout.</p>'],
                ['How long does shipping take?', '<p>Priority mail takes 2 to 3 days, overnight courier arrives the next business day in the US, and international express takes 3 to 5 days.</p>'],
                ['What happens if you\'re late?', '<p>You get a full refund of the translation fee and you keep the translation. See the <a href="/refund-policy#late">refund policy</a>.</p>'],
            ]],
            ['revisions', 'Revisions and refunds', [
                ['Can I ask for changes?', '<p>Yes, as many times as you need, free of charge. Most changes are done within a few hours.</p>'],
                ['Can I cancel my order?', '<p>Yes. If no translator has started, you get a full refund. After work starts, we refund the pages not yet translated.</p>'],
                ['How long do refunds take?', '<p>Card refunds usually appear within 5 to 10 business days. PayPal refunds are usually faster. Read the full <a href="/refund-policy">refund policy</a>.</p>'],
            ]],
            ['privacy', 'Privacy and security', [
                ['Who can see my documents?', '<p>Only the linguists assigned to your order and the support staff helping you. Everyone has signed a confidentiality agreement.</p>'],
                ['How long do you keep my files?', '<p>Documents are deleted 90 days after delivery, or sooner if you delete them from your account or ask us.</p>'],
                ['Do you use my documents to train AI?', '<p>No, never. Your documents are only used to translate your order. See our <a href="/privacy-policy">privacy policy</a>.</p>'],
            ]],
            ['account', 'Account and business', [
                ['I forgot my password. What do I do?', '<p>Go to <a href="/login">Log in</a> and choose "Forgot password?". We\'ll email you a reset link that works for 30 minutes.</p>'],
                ['Do you offer business accounts?', '<p>Yes. Business accounts get one monthly invoice, team members, volume pricing and a dedicated project manager. <a href="/contact?topic=business">Talk to our team</a>.</p>'],
                ['How do I become a translator with Burok?', '<p>Apply on the <a href="/translator">become a translator</a> page. It takes about 15 minutes and we reply within 7 days.</p>'],
            ]],
        ];
    }
}

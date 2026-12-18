<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Models\CmsPage;
use App\Services\Content\HtmlSanitizer;
use App\Services\Seo\SitemapService;
use Illuminate\Database\Seeder;

/**
 * Four demo CMS pages for local development only. Re-running it never duplicates a page, and a page
 * that an admin has saved is left alone.
 *
 * A CMS "page" shows on the fixed route with the same slug: the policies use its text, /about only its SEO.
 */
class LocalDemoPagesSeeder extends Seeder
{
    public function run(HtmlSanitizer $sanitizer, SitemapService $sitemap): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach ($this->pages() as $i => $page) {
            $key = ['type' => CmsPageType::Page->value, 'slug' => $page['slug']];

            if (CmsPage::query()->where($key)->whereNotNull('updated_by_admin_id')->exists()) {
                continue;
            }

            CmsPage::query()->updateOrCreate($key, [
                'title' => $page['title'],
                'excerpt' => $page['excerpt'],
                'body' => $sanitizer->clean($page['body']),
                'status' => ContentStatus::Published->value,
                'published_at' => '2026-12-01 09:00:00',
                'sort_order' => $i + 1,
                'meta_title' => $page['meta_title'],
                'meta_description' => $page['meta_description'],
                'og_title' => $page['title'],
                'og_description' => $page['excerpt'],
                'noindex' => false,
            ]);
        }

        $sitemap->flush();
    }

    /** @return list<array{slug: string, title: string, excerpt: string, meta_title: string, meta_description: string, body: string}> */
    private function pages(): array
    {
        return [
            [
                'slug' => 'about',
                'title' => 'About Burok Translation',
                'excerpt' => 'Human translators, a second check on every page and clear prices for documents that matter.',
                'meta_title' => 'About Us | Burok Translation',
                'meta_description' => 'Meet Burok Translation: native-speaking linguists, a second review on every document and certified translations for immigration, study and work.',
                'body' => <<<'HTML'
                    <p>Burok Translation helps people and organizations use their documents in another language, from birth certificates to court papers.</p>
                    <h2>How we work</h2>
                    <p>A native-speaking linguist translates each document. A second linguist then checks every name, date and number before we sign the certificate.</p>
                    <h2>What you can expect</h2>
                    <ul>
                        <li>The price and delivery time before you pay.</li>
                        <li>A signed certificate of accuracy with every certified translation.</li>
                        <li>Free revisions.</li>
                        <li>Confidential handling of every file.</li>
                    </ul>
                    HTML,
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy policy',
                'excerpt' => 'Your documents often contain the most personal information you have. This policy explains what we collect, why, who can see it and how to delete it.',
                'meta_title' => 'Privacy Policy | Burok Translation',
                'meta_description' => 'What personal information Burok Translation collects, how we use and protect it, how long we keep it, and your rights.',
                'body' => <<<'HTML'
                    <p>This policy applies to this website and to every order you place with Burok Translation ("Burok", "we", "us").</p>
                    <h2 id="what-we-collect">Information we collect</h2>
                    <div class="table-wrap">
                        <table class="article-table">
                            <thead><tr><th scope="col">Type</th><th scope="col">Examples</th><th scope="col">Where it comes from</th></tr></thead>
                            <tbody>
                                <tr><td>Account and contact</td><td>Name, email, phone</td><td>You</td></tr>
                                <tr><td>Order details</td><td>Languages, service, delivery address</td><td>You</td></tr>
                                <tr><td>Your documents</td><td>The files you upload and their translations</td><td>You</td></tr>
                                <tr><td>Payment</td><td>Payment status and the last 4 digits of a card</td><td>Our payment provider</td></tr>
                                <tr><td>Usage</td><td>Pages visited, browser type, IP address</td><td>Cookies and server logs</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="callout"><i class="fa-solid fa-credit-card"></i><div><strong>We don't store full card numbers</strong><p>Card payments are handled by our payment provider. Your full card details never reach our servers.</p></div></div>
                    <h2 id="how-we-use">How we use your information</h2>
                    <ul>
                        <li>To translate, certify, deliver and, where you ask, ship your documents.</li>
                        <li>To contact you about your order, including questions about unclear text.</li>
                        <li>To take payments, issue invoices and handle refunds.</li>
                        <li>To keep our service secure and prevent fraud.</li>
                        <li>To send news and offers, only if you opt in.</li>
                    </ul>
                    <h2 id="sharing">Who we share it with</h2>
                    <p>We share only what is needed, and only with:</p>
                    <ul>
                        <li>linguists assigned to your order, who sign confidentiality agreements,</li>
                        <li>notaries and couriers, when you order notarization or a printed copy,</li>
                        <li>providers of hosting, payments and email, under data processing agreements,</li>
                        <li>authorities, when the law requires it.</li>
                    </ul>
                    <p>We never sell your personal information, and we never use your documents to train machine translation or AI models.</p>
                    <h2 id="retention">How long we keep it</h2>
                    <div class="table-wrap">
                        <table class="article-table">
                            <thead><tr><th scope="col">Information</th><th scope="col">Kept for</th></tr></thead>
                            <tbody>
                                <tr><td>Uploaded documents and translations</td><td>90 days after delivery, then deleted</td></tr>
                                <tr><td>Account details</td><td>Until you close your account</td></tr>
                                <tr><td>Invoices and payment records</td><td>7 years, as tax law requires</td></tr>
                                <tr><td>Support messages</td><td>2 years</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <h2 id="security">How we protect it</h2>
                    <ul>
                        <li>Files are encrypted in transit and at rest.</li>
                        <li>Access is limited to the linguists and staff working on your order.</li>
                        <li>Every linguist and employee signs a confidentiality agreement.</li>
                    </ul>
                    <h2 id="your-rights">Your rights</h2>
                    <p>Depending on where you live, you can ask to see, correct, delete or export your information, and you can object to some uses. We reply within 30 days. You can also complain to your local data protection authority.</p>
                    <h2 id="cookies">Cookies</h2>
                    <p>Essential cookies keep you logged in and remember your order. With your consent, we also use analytics cookies to understand how the site is used.</p>
                    <h2 id="contact">Changes and questions</h2>
                    <p>If we make important changes, we'll email account holders and update the date at the top of this page. For any question about this policy, <a href="/contact">contact our team</a>.</p>
                    HTML,
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund policy',
                'excerpt' => 'When you can cancel, when we refund you, and how to ask. Written in plain language.',
                'meta_title' => 'Refund Policy | Burok Translation',
                'meta_description' => 'When you can cancel an order, when Burok Translation refunds you, what the acceptance guarantee covers and how to request a refund.',
                'body' => <<<'HTML'
                    <p>This policy covers every order placed on this website.</p>
                    <h2 id="cancelling">Cancelling an order</h2>
                    <p>You can cancel from your account or by emailing us with your order number.</p>
                    <div class="table-wrap">
                        <table class="article-table">
                            <thead><tr><th scope="col">When you cancel</th><th scope="col">What you get back</th></tr></thead>
                            <tbody>
                                <tr><td>Before a translator is assigned</td><td>100% of the order total</td></tr>
                                <tr><td>After work has started</td><td>The value of the pages not yet translated</td></tr>
                                <tr><td>After delivery</td><td>No cancellation refund, but see the sections below</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <h2 id="late-delivery">Late delivery</h2>
                    <p>Every order shows a delivery time before you pay. If we deliver later, we refund the translation fee in full and you keep the translation. The clock pauses while we wait for a readable file or an answer from you.</p>
                    <h2 id="guarantee">Acceptance guarantee</h2>
                    <p>If an office rejects a certified translation because of the translation itself, send us the rejection notice within 90 days of delivery. We will correct and re-issue it free of charge, or refund the translation fee if a correction can't resolve the issue.</p>
                    <div class="callout"><i class="fa-solid fa-circle-info"></i><div><strong>What the guarantee doesn't cover</strong><p>Rejections unrelated to the translation, such as an expired original or a missing application form.</p></div></div>
                    <h2 id="quality">Errors and revisions</h2>
                    <p>Revisions are free for the document you ordered. If the translation still isn't right after two rounds, you can ask for a partial or full refund instead.</p>
                    <h2 id="exceptions">When refunds don't apply</h2>
                    <ul>
                        <li>You uploaded the wrong document or chose the wrong language, and the work was already done.</li>
                        <li>Add-ons that were already completed, such as notarization or shipped copies.</li>
                        <li>Requests made more than 90 days after delivery.</li>
                    </ul>
                    <h2 id="how-to-request">How to request a refund</h2>
                    <ol>
                        <li>Write to us through our <a href="/contact">contact page</a>.</li>
                        <li>Include your order number and the reason. For a rejection, attach the notice.</li>
                        <li>We reply with a decision within 2 business days.</li>
                    </ol>
                    <p>Approved refunds go back to your original payment method, usually within 5 to 10 business days.</p>
                    HTML,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms of service',
                'excerpt' => 'The agreement between you and Burok Translation when you use this website or place an order.',
                'meta_title' => 'Terms of Service | Burok Translation',
                'meta_description' => 'The terms that apply when you use the Burok Translation website or order a translation: orders, payment, delivery, revisions and liability.',
                'body' => <<<'HTML'
                    <p>These terms apply when you use this website or order a translation.</p>
                    <h2 id="orders">Orders</h2>
                    <p>You place an order by uploading your files, choosing a service and paying the price shown. You confirm that you have the right to share the documents you upload.</p>
                    <h2 id="prices">Prices and payment</h2>
                    <p>Prices are shown before you pay. We start work once the payment is confirmed.</p>
                    <h2 id="delivery">Delivery</h2>
                    <p>We deliver translations electronically, and by mail when you order a printed copy. The delivery time pauses while we wait for a readable file or an answer from you.</p>
                    <h2 id="revisions">Revisions and refunds</h2>
                    <p>Revisions are free for the document you ordered. Cancellations and refunds follow our <a href="/refund-policy">refund policy</a>.</p>
                    <h2 id="confidentiality">Confidentiality</h2>
                    <p>We treat every document as confidential and handle personal information as described in our <a href="/privacy-policy">privacy policy</a>.</p>
                    <h2 id="acceptable-use">Acceptable use</h2>
                    <p>Don't upload forged documents, malware or content that breaks the law. We may refuse or cancel such an order.</p>
                    <h2 id="changes">Changes to these terms</h2>
                    <p>The version in force on the day you place your order applies to that order.</p>
                    HTML,
            ],
        ];
    }
}

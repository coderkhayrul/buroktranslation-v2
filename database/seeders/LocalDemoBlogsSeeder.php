<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Admin;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\Content\HtmlSanitizer;
use App\Services\Seo\SitemapService;
use Illuminate\Database\Seeder;

/**
 * Four demo blog posts for local development only. Re-running it updates the same posts (matched by slug)
 * back to the text below, so it never creates duplicates.
 */
class LocalDemoBlogsSeeder extends Seeder
{
    public function run(HtmlSanitizer $sanitizer, SitemapService $sitemap): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $categories = [];

        foreach ($this->categories() as $i => [$slug, $name, $description]) {
            $categories[$slug] = BlogCategory::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'sort_order' => $i + 1],
            )->id;
        }

        $authorId = Admin::query()->orderBy('id')->value('id');

        foreach ($this->posts() as $post) {
            $model = BlogPost::query()->updateOrCreate(['slug' => $post['slug']], [
                'blog_category_id' => $categories[$post['category']],
                'title' => $post['title'],
                'excerpt' => $post['excerpt'],
                'body' => $sanitizer->clean($post['body']),
                'status' => ContentStatus::Published->value,
                'published_at' => $post['published_at'],
                'meta_title' => $post['meta_title'],
                'meta_description' => $post['meta_description'],
                'og_title' => $post['title'],
                'og_description' => $post['excerpt'],
                'noindex' => false,
            ]);

            // The author isn't mass assignable; keep one that is already set.
            if ($model->author_admin_id === null && $authorId !== null) {
                $model->forceFill(['author_admin_id' => $authorId])->save();
            }
        }

        $sitemap->flush();
    }

    /** @return list<array{0: string, 1: string, 2: string}> slug, name, description */
    private function categories(): array
    {
        return [
            ['immigration', 'Immigration', 'Translating documents for USCIS, visas and citizenship.'],
            ['certification', 'Certification', 'Certified, notarized and apostilled translations explained.'],
            ['ordering-tips', 'Ordering tips', 'How to prepare your files and get them back quickly.'],
        ];
    }

    /** @return list<array{slug: string, category: string, title: string, excerpt: string, published_at: string, meta_title: string, meta_description: string, body: string}> */
    private function posts(): array
    {
        return [
            [
                'slug' => 'uscis-certified-translation-guide',
                'category' => 'immigration',
                'title' => 'USCIS certified translation: a complete guide',
                'excerpt' => 'What USCIS asks for, who can translate your documents and the small mistakes that lead to a Request for Evidence.',
                'published_at' => '2026-12-14 09:00:00',
                'meta_title' => 'USCIS Certified Translation Guide',
                'meta_description' => 'What USCIS requires from a certified translation, who can translate, what the certificate must say and how to avoid a Request for Evidence.',
                'body' => <<<'HTML'
                    <p class="lead-para">Every document you send to USCIS that isn't in English needs a complete English translation. The rules are short, but a missed stamp or an unsigned certificate can add weeks to your case.</p>
                    <h2>What USCIS requires</h2>
                    <p>Each foreign-language document needs two things:</p>
                    <ol>
                        <li><strong>A full English translation.</strong> Everything on the page counts, including stamps, seals, handwritten notes and the back.</li>
                        <li><strong>A translator's certification.</strong> A signed statement that the translation is complete and accurate, and that the translator is competent to translate into English.</li>
                    </ol>
                    <div class="callout callout-info"><i class="fa-solid fa-circle-info"></i><div><strong>Good to know</strong><p>USCIS doesn't require the translation to be notarized. A signed certification is enough.</p></div></div>
                    <h2>Who can translate your documents</h2>
                    <p>USCIS doesn't ask for a specific license. The translator must be competent in both languages and must sign the certification. We suggest using someone with no stake in the case, because a translation by the applicant or a relative is more likely to be questioned.</p>
                    <h2>Documents people translate most</h2>
                    <div class="table-wrap">
                        <table class="article-table">
                            <thead><tr><th scope="col">Document</th><th scope="col">Often used with</th><th scope="col">Typical length</th></tr></thead>
                            <tbody>
                                <tr><td>Birth certificate</td><td>I-130, I-485</td><td>1 to 2 pages</td></tr>
                                <tr><td>Marriage certificate</td><td>I-130, I-751</td><td>1 to 2 pages</td></tr>
                                <tr><td>Divorce decree</td><td>I-130, I-485</td><td>2 to 6 pages</td></tr>
                                <tr><td>Police certificate</td><td>Consular processing</td><td>1 page</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <h2>Mistakes that cause delays</h2>
                    <ul class="article-checks">
                        <li><strong>Names that don't match</strong> the spelling in your passport.</li>
                        <li><strong>Missing pages,</strong> especially the back of a certificate.</li>
                        <li><strong>A summary</strong> instead of a full translation.</li>
                        <li><strong>A certification</strong> that is unsigned or undated.</li>
                    </ul>
                    <div class="key-takeaways">
                        <h3><i class="fa-solid fa-list-check"></i>Key takeaways</h3>
                        <ul>
                            <li>Translate everything on the page, front and back.</li>
                            <li>Attach a signed certification to every translation.</li>
                            <li>Send a copy of the original together with the translation.</li>
                        </ul>
                    </div>
                    <p>Ready to start? <a href="/order?service=certified">Upload your document</a> or read more about our <a href="/certified">certified translation service</a>.</p>
                    <p class="article-note"><i class="fa-solid fa-scale-balanced"></i>This guide is general information, not legal advice. Check the instructions for your form on uscis.gov or ask an immigration attorney.</p>
                    HTML,
            ],
            [
                'slug' => 'certified-vs-notarized-translation',
                'category' => 'certification',
                'title' => 'Certified vs. notarized translation: which one do you need?',
                'excerpt' => 'They sound alike but prove different things. Here is what each one does, who asks for it and when you need an apostille too.',
                'published_at' => '2026-12-10 09:00:00',
                'meta_title' => 'Certified vs. Notarized Translation',
                'meta_description' => 'The difference between certified and notarized translation, who asks for each one, and when a document also needs an apostille.',
                'body' => <<<'HTML'
                    <p class="lead-para">A certified translation vouches for the words. A notarized translation adds proof of who signed. Knowing which one your office wants can save you money and a second trip.</p>
                    <h2>What a certified translation is</h2>
                    <p>A certified translation comes with a signed statement that it is complete and accurate. The translator or the translation company signs it. This is what most immigration offices and universities in the United States ask for.</p>
                    <h2>What notarization adds</h2>
                    <p>With a notarized translation, the person signing the statement does so in front of a notary public. The notary confirms the signer's identity. They don't read or check the translation itself.</p>
                    <div class="callout callout-info"><i class="fa-solid fa-stamp"></i><div><strong>In short</strong><p>Certification is about accuracy. Notarization is about the signature.</p></div></div>
                    <h2>Side by side</h2>
                    <div class="table-wrap">
                        <table class="article-table">
                            <thead><tr><th scope="col">Question</th><th scope="col">Certified</th><th scope="col">Notarized</th></tr></thead>
                            <tbody>
                                <tr><td>Confirms the translation is accurate</td><td>Yes</td><td>Yes, through the certification</td></tr>
                                <tr><td>Confirms who signed it</td><td>No</td><td>Yes</td></tr>
                                <tr><td>Required by USCIS</td><td>Yes</td><td>No</td></tr>
                                <tr><td>Sometimes asked for by</td><td>Universities, employers</td><td>Some courts and foreign offices</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <h2>When you need an apostille</h2>
                    <p>An apostille lets a public document be used in another country that belongs to the Hague Apostille Convention. If your document is going abroad, ask the receiving office whether it wants an apostille on the original, on the notarized translation or on both.</p>
                    <h2>How to find out which one you need</h2>
                    <ol class="article-steps">
                        <li><strong>Read the instructions</strong> from the office that will receive your document.</li>
                        <li><strong>Look for the exact words</strong> "certified", "notarized" or "apostille".</li>
                        <li><strong>Ask the office</strong> if the wording isn't clear, and keep the reply.</li>
                    </ol>
                    <p>You can add notarization to any certified order. See <a href="/pricing">our pricing</a> for current fees, or <a href="/contact">ask our team</a> if you aren't sure.</p>
                    HTML,
            ],
            [
                'slug' => 'prepare-birth-marriage-certificates-for-translation',
                'category' => 'ordering-tips',
                'title' => 'How to prepare birth and marriage certificates for translation',
                'excerpt' => 'Ten minutes of preparation prevents most delays. Use this guide to scan your certificates and check every name before you order.',
                'published_at' => '2026-12-05 09:00:00',
                'meta_title' => 'Prepare Birth & Marriage Certificates for Translation',
                'meta_description' => 'How to scan birth and marriage certificates, which version to send and what to tell your translator about names, dates and stamps.',
                'body' => <<<'HTML'
                    <p class="lead-para">Birth and marriage certificates are short, but they carry the details officials check most closely: names, dates, places and registration numbers. A clear copy and a few notes are all your translator needs.</p>
                    <h2>Choose the right version</h2>
                    <p>Many countries issue a short extract and a full, long-form certificate. Immigration offices often want the long form, because it lists the parents. Check the instructions for your application before you pay for a translation.</p>
                    <h2>Make a clear copy</h2>
                    <ul class="article-checks">
                        <li><strong>Include both sides,</strong> even if the back has only a stamp.</li>
                        <li><strong>Show all four corners</strong> so nothing is cut off.</li>
                        <li><strong>Use daylight without flash</strong> to avoid glare on seals.</li>
                        <li><strong>Take it out of the plastic sleeve</strong> if you can do so safely.</li>
                    </ul>
                    <div class="callout callout-warn"><i class="fa-solid fa-triangle-exclamation"></i><div><strong>Keep the original safe</strong><p>You don't need to mail us your certificate. A scan or a sharp phone photo is enough.</p></div></div>
                    <h2>Write down the spelling of names</h2>
                    <p>If a certificate uses another alphabet, the same name can be spelled several ways in English. Send the spelling from your passport for every person on the certificate, and mention any name that changed after marriage.</p>
                    <h3>Dates and places</h3>
                    <p>Tell your translator if the certificate uses a different calendar, or if a town has changed its name. The translation must follow the original, but a translator's note can explain the difference.</p>
                    <h2>Check the finished translation</h2>
                    <ol class="article-steps">
                        <li><strong>Compare names</strong> with your passport, letter by letter.</li>
                        <li><strong>Compare dates and numbers</strong> with the original certificate.</li>
                        <li><strong>Look for stamps and notes,</strong> which should be described in the translation.</li>
                        <li><strong>Ask for a correction</strong> if anything looks wrong. Revisions are free.</li>
                    </ol>
                    <p>Not sure your document is covered? See the <a href="/documents">documents we translate</a>.</p>
                    HTML,
            ],
            [
                'slug' => 'fast-24-hour-document-translation-checklist',
                'category' => 'ordering-tips',
                'title' => 'A checklist for fast 24-hour document translation',
                'excerpt' => 'Working to a deadline? Run through this checklist before you order so nothing holds up your delivery.',
                'published_at' => '2026-12-01 09:00:00',
                'meta_title' => '24-Hour Document Translation Checklist',
                'meta_description' => 'A short checklist for getting a certified translation in 24 hours: clear files, correct names, the right service and when to choose rush delivery.',
                'body' => <<<'HTML'
                    <p class="lead-para">Most certified translations are ready within 24 hours. When one takes longer, the cause is usually something small, such as a blurry page or an unanswered question. This checklist helps you avoid both.</p>
                    <h2>Before you upload</h2>
                    <ul class="article-checks">
                        <li>Every page is included, front and back.</li>
                        <li>All text is readable when you zoom in.</li>
                        <li>Pages are in order and the right way up.</li>
                        <li>Names are written down as they appear in passports.</li>
                        <li>You know whether you need a certified, notarized or standard translation.</li>
                    </ul>
                    <h2>When you order</h2>
                    <ol class="article-steps">
                        <li><strong>Choose the service.</strong> Official use normally needs a certified translation.</li>
                        <li><strong>Check the delivery time</strong> shown before you pay.</li>
                        <li><strong>Add your deadline</strong> and any special instructions.</li>
                        <li><strong>Use an email address</strong> you check often.</li>
                    </ol>
                    <div class="callout callout-info"><i class="fa-regular fa-clock"></i><div><strong>Questions pause the clock</strong><p>If a page is unreadable or missing, we email you, and the delivery time is paused until you reply. A quick answer keeps your order on track.</p></div></div>
                    <h2>Standard or rush delivery?</h2>
                    <div class="table-wrap">
                        <table class="article-table">
                            <thead><tr><th scope="col">Your situation</th><th scope="col">Good choice</th></tr></thead>
                            <tbody>
                                <tr><td>A few pages, due in two days or more</td><td>Standard delivery</td></tr>
                                <tr><td>A few pages, due tomorrow</td><td>Rush delivery</td></tr>
                                <tr><td>A long or handwritten document</td><td>Ask us for a delivery time first</td></tr>
                                <tr><td>You need a printed copy</td><td>Allow extra days for shipping</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <h2>After delivery</h2>
                    <p>Open the PDF the same day and check the names, dates and numbers. If something needs changing, tell us right away so there is time to correct it before your deadline.</p>
                    <div class="key-takeaways">
                        <h3><i class="fa-solid fa-list-check"></i>Key takeaways</h3>
                        <ul>
                            <li>Clear, complete files matter more than anything else.</li>
                            <li>Answer questions quickly to keep the clock running.</li>
                            <li>Leave a little time to check the result.</li>
                        </ul>
                    </div>
                    <p><a href="/pricing">Compare prices and delivery options</a> or <a href="/order">start your order</a>.</p>
                    HTML,
            ],
        ];
    }
}

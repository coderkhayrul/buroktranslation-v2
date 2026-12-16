<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CmsPageType;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Database\Seeder;

/**
 * The homepage's use-case tabs and FAQs from the design. Safe to run again: existing items
 * (matched by slug / question) are left as the team edited them.
 */
class HomepageContentSeeder extends Seeder
{
    public function run(): void
    {
        $cases = [
            ['immigration', 'Immigration', 'USCIS, visas and residency', "Certified translations formatted to USCIS requirements, with the translator's statement of competency included. If an officer rejects it, we fix it free or refund you.", ['Green card, citizenship and visa applications', 'Embassy and consulate submissions', 'Police clearances and civil records']],
            ['academic', 'Academic', 'Universities and credential evaluation', 'Transcripts, diplomas and recommendation letters translated for admissions offices and evaluators such as WES and ECE.', ['Grades and course titles kept exactly as issued', 'Sealed hard copies mailed on request', 'Student pricing for multi-page transcripts']],
            ['legal', 'Legal', 'Courts, contracts and law firms', 'Legal translators with courtroom experience handle contracts, affidavits, judgments and evidence, under signed confidentiality agreements.', ['Notarized affidavits of accuracy', 'Apostille handled for foreign courts', 'NDA signed before you upload']],
            ['business', 'Business', 'Companies expanding abroad', 'Financial statements, incorporation papers, HR policies and marketing material, translated by specialists in your industry.', ['Glossaries kept consistent across every order', 'Layout recreated in InDesign or Word', 'Volume discounts from 50 pages a month']],
            ['medical', 'Medical', 'Hospitals, clinics and patients', 'Medical records, prescriptions and vaccination cards translated by linguists trained in clinical terminology, handled in line with HIPAA.', ['Terminology reviewed by medical specialists', 'Vaccination records for travel and school', 'Files deleted on request after delivery']],
        ];

        foreach ($cases as $i => [$slug, $title, $heading, $summary, $points]) {
            CmsPage::query()->firstOrCreate(
                ['type' => CmsPageType::UseCase->value, 'slug' => $slug],
                [
                    'title' => $title,
                    'meta_title' => $heading,
                    'excerpt' => $summary,
                    'body' => '<ul>'.implode('', array_map(fn (string $p): string => '<li>'.e($p).'</li>', $points)).'</ul>',
                    'status' => 'published',
                    'published_at' => now(),
                    'sort_order' => $i + 1,
                ],
            );
        }

        $general = FaqCategory::query()->firstOrCreate(['slug' => 'ordering'], ['name' => 'Ordering', 'sort_order' => 1]);

        $faqs = [
            ['What is the difference between certified and standard translation?', 'A certified translation comes with a signed statement that it is complete and accurate, which official bodies like USCIS require. A standard translation is for reading or publishing and is delivered as an editable file without a certificate.'],
            ['Will USCIS accept your translations?', 'Yes. Our certified translations meet USCIS requirements, and we guarantee acceptance. If a translation is ever rejected, we revise it at no charge or refund your order.'],
            ['How long does a translation take?', 'Certified orders of up to 3 pages are delivered within 24 hours. Rush delivery brings that to 12 hours. Larger orders get a firm delivery date before you pay.'],
            ['How is a page counted?', 'One page is one side of a document with up to 250 words. A two-sided birth certificate counts as two pages only if the back has text that needs translating.'],
            ['Can you notarize or apostille my translation?', 'Yes. Add notarization or an apostille at checkout. Notarized translations are delivered digitally, and printed copies can be mailed anywhere in the world.'],
            ['Is my document kept private?', 'Files are encrypted in transit and at rest, only your assigned linguists can open them, and every linguist has signed an NDA. You can delete your files from your account at any time.'],
        ];

        foreach ($faqs as $i => [$question, $answer]) {
            Faq::query()->firstOrCreate(['question' => $question], [
                'answer' => e($answer),
                'faq_category_id' => $general->id,
                'is_published' => true,
                'show_on_homepage' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }
}

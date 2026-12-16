<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Models\CmsPage;
use App\Services\Content\HtmlSanitizer;
use Illuminate\Database\Seeder;

/**
 * The use case cards on /use-cases and the industry tabs on /industries, from the design
 * (generated from _frontend_design/use-cases.html and industries.html). Existing slugs are left untouched.
 * Industry bodies: a leading "<p><strong>stat</strong> text</p>", then "What we translate" and "Why teams choose us" lists.
 */
class SolutionsContentSeeder extends Seeder
{
    public function run(HtmlSanitizer $sanitizer): void
    {
        foreach ($this->useCases() as $i => [$slug, $topic, $title, $summary, $body]) {
            $existing = CmsPage::query()->where('type', CmsPageType::UseCase->value)->where('slug', $slug)->first();

            if ($existing !== null) {
                // Homepage use cases share some slugs: only give them a topic so they're listed on /use-cases.
                $existing->category ??= $topic;
                $existing->save();

                continue;
            }

            CmsPage::query()->create([
                'type' => CmsPageType::UseCase->value,
                'slug' => $slug,
                'title' => $title,
                'category' => $topic,
                'excerpt' => $summary,
                'body' => $sanitizer->clean($body),
                'status' => ContentStatus::Published->value,
                'published_at' => now(),
                'sort_order' => 100 + $i,
            ]);
        }

        foreach ($this->industries() as $i => [$slug, $label, $heading, $summary, $body]) {
            CmsPage::query()->firstOrCreate(['type' => CmsPageType::Industry->value, 'slug' => $slug], [
                'title' => $label,
                'excerpt' => $summary,
                'body' => $sanitizer->clean($body),
                'og_title' => $heading,
                'status' => ContentStatus::Published->value,
                'published_at' => now(),
                'sort_order' => $i + 1,
            ]);
        }
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: string}> */
    private function useCases(): array
    {
        return [
            ['green-card', 'Immigration', 'Green card and USCIS', 'Family petitions, adjustment of status and removal of conditions.', '<ul><li>Birth certificate</li><li>Marriage certificate</li><li>Police clearance</li></ul>'],
            ['citizenship', 'Immigration', 'Citizenship', 'Naturalization and proof of citizenship applications.', '<ul><li>Birth certificate</li><li>Name change order</li><li>Divorce decree</li></ul>'],
            ['visa', 'Immigration', 'Visa applications', 'Student, work, tourist and family visas for any country.', '<ul><li>Bank statements</li><li>Employment letter</li><li>Passport pages</li></ul>'],
            ['marriage', 'Personal', 'Marriage abroad', 'Getting married in another country, or registering a foreign marriage.', '<ul><li>Birth certificate</li><li>Divorce decree</li><li>Single status certificate</li></ul>'],
            ['admission', 'Education', 'University admission', 'Applications to universities and colleges abroad.', '<ul><li>Transcripts</li><li>Diploma</li><li>Recommendation letters</li></ul>'],
            ['evaluation', 'Education', 'Credential evaluation', 'WES, ECE and professional licensing boards.', '<ul><li>Transcripts</li><li>Degree certificate</li><li>Course syllabus</li></ul>'],
            ['court', 'Legal', 'Court and legal cases', 'Evidence, judgments and filings for courts and law firms.', '<ul><li>Court judgment</li><li>Affidavit</li><li>Contracts</li></ul>'],
            ['inheritance', 'Legal', 'Inheritance and property', 'Estates, wills and property owned in another country.', '<ul><li>Will</li><li>Death certificate</li><li>Property deed</li></ul>'],
            ['employment', 'Work and business', 'Working abroad', 'Work permits, professional licenses and job applications.', '<ul><li>Employment letter</li><li>Diploma</li><li>Police clearance</li></ul>'],
            ['business', 'Work and business', 'Expanding your business', 'Opening a branch, registering a company or bidding on tenders.', '<ul><li>Articles of incorporation</li><li>Financial statements</li><li>Business license</li></ul>'],
            ['medical', 'Health', 'Medical treatment abroad', 'Sharing your medical history with doctors and insurers.', '<ul><li>Medical records</li><li>Lab results</li><li>Prescriptions</li></ul>'],
            ['dmv', 'Personal', 'Driver\'s license exchange', 'Swapping a foreign driver\'s license at the DMV.', '<ul><li>Driver\'s license</li><li>Passport</li><li>Proof of address</li></ul>'],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: string}> */
    private function industries(): array
    {
        return [
            ['legal', 'Legal', 'Translations that hold up in court', 'Litigation, arbitration and cross-border deals depend on exact wording. Our legal linguists have courtroom experience and work under NDA from the first page.', '<p><strong>60%</strong> faster turnaround for litigation teams</p><h4>What we translate</h4><ul><li>Contracts and agreements</li><li>Court judgments</li><li>Affidavits and witness statements</li><li>Evidence and discovery</li><li>Patents</li><li>Powers of attorney</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-user-lock"></i><strong>NDA before upload</strong> Matter-level confidentiality for every file.</li><li><i class="fa-solid fa-stamp"></i><strong>Notarized affidavits</strong> Certificates of accuracy courts accept.</li><li><i class="fa-solid fa-bolt"></i><strong>Same-day for filings</strong> Rush teams for court deadlines.</li></ul>'],
            ['immigration', 'Immigration services', 'A translation partner for every client file', 'Immigration attorneys and visa agencies send us documents in dozens of languages every week. We format each one for USCIS, consulates and immigration courts.', '<p><strong>100%</strong> USCIS acceptance across partner firms</p><h4>What we translate</h4><ul><li>Birth and marriage certificates</li><li>Police clearances</li><li>Divorce decrees</li><li>Bank and tax records</li><li>Asylum evidence</li><li>Military records</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-folder-tree"></i><strong>Organised by client</strong> Orders grouped by case so nothing gets lost.</li><li><i class="fa-solid fa-shield-halved"></i><strong>Acceptance guarantee</strong> Rejected? We fix it or refund the order.</li><li><i class="fa-solid fa-file-invoice"></i><strong>One monthly invoice</strong> Bill clients without chasing receipts.</li></ul>'],
            ['education', 'Education', 'Admissions and records, handled with care', 'Universities, schools and evaluation services rely on us for transcripts, diplomas and student communications, with grading scales and course titles kept exactly as issued.', '<p><strong>350+</strong> schools and universities served</p><h4>What we translate</h4><ul><li>Transcripts and diplomas</li><li>Course descriptions</li><li>Recommendation letters</li><li>Student handbooks</li><li>Research papers</li><li>Parent communications</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-table"></i><strong>Layouts kept</strong> Tables, grades and seals mirror the original.</li><li><i class="fa-solid fa-book"></i><strong>Course glossaries</strong> The same course name translated the same way.</li><li><i class="fa-solid fa-envelope"></i><strong>Sealed paper copies</strong> Mailed straight to admissions offices.</li></ul>'],
            ['healthcare', 'Healthcare and life sciences', 'Clinical accuracy, patient-ready language', 'Hospitals, clinics and research teams use Burok for patient records, consent forms and study documents, translated by linguists trained in medical terminology.', '<p><strong>40+</strong> hospitals and clinics</p><h4>What we translate</h4><ul><li>Medical records</li><li>Discharge summaries</li><li>Informed consent forms</li><li>Patient instructions</li><li>Clinical study documents</li><li>Device manuals</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-notes-medical"></i><strong>Medical linguists</strong> Translators with clinical backgrounds.</li><li><i class="fa-solid fa-user-shield"></i><strong>HIPAA-aligned handling</strong> Access limited to your assigned team.</li><li><i class="fa-solid fa-language"></i><strong>Plain-language versions</strong> Patient materials people can understand.</li></ul>'],
            ['finance', 'Finance and banking', 'Numbers that match, down to the decimal', 'Banks, lenders and accounting firms send us statements, audits and KYC documents. Every figure is checked twice, and formats follow your local standards.', '<p><strong>2x</strong> number checks on every page</p><h4>What we translate</h4><ul><li>Bank statements</li><li>Annual reports</li><li>Audit reports</li><li>KYC and onboarding documents</li><li>Loan agreements</li><li>Tax returns</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-calculator"></i><strong>Two-step number check</strong> Every figure compared against the source.</li><li><i class="fa-solid fa-lock"></i><strong>Encrypted end to end</strong> Files encrypted in transit and at rest.</li><li><i class="fa-solid fa-clock"></i><strong>Quarter-end capacity</strong> Extra linguists booked for reporting season.</li></ul>'],
            ['government', 'Government and public sector', 'Public information everyone can read', 'Agencies and councils translate notices, forms and services so every resident can use them. We work to accessibility standards and public procurement rules.', '<p><strong>70+</strong> community languages</p><h4>What we translate</h4><ul><li>Public notices</li><li>Application forms</li><li>Benefits information</li><li>Court and police forms</li><li>Election materials</li><li>Websites</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-universal-access"></i><strong>Accessible formats</strong> Plain language and accessible documents.</li><li><i class="fa-solid fa-file-contract"></i><strong>Procurement ready</strong> Framework agreements and clear rate cards.</li><li><i class="fa-solid fa-language"></i><strong>Community languages</strong> Including less common languages.</li></ul>'],
            ['technology', 'Technology and SaaS', 'Launch in new markets without slowing releases', 'Software teams send strings, help centers and legal terms through our API, so every release goes live in every language at the same time.', '<p><strong>24h</strong> for most release updates</p><h4>What we translate</h4><ul><li>App and UI strings</li><li>Help center articles</li><li>Terms and privacy policies</li><li>Marketing pages</li><li>Release notes</li><li>Support macros</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-code"></i><strong>Translation API</strong> Send and receive files from your own systems.</li><li><i class="fa-solid fa-repeat"></i><strong>Translation memory</strong> Pay less for text you\'ve translated before.</li><li><i class="fa-solid fa-code-branch"></i><strong>Built for releases</strong> Fast turnaround on small, frequent updates.</li></ul>'],
            ['manufacturing', 'Manufacturing and engineering', 'Technical documents your teams can trust', 'Manufacturers and engineering firms translate manuals, safety sheets and specifications, with terminology locked down in shared glossaries.', '<p><strong>15k</strong> pages of manuals a year</p><h4>What we translate</h4><ul><li>User and service manuals</li><li>Safety data sheets</li><li>Technical specifications</li><li>Training materials</li><li>Quality certificates</li><li>Supplier contracts</li></ul><h4>Why teams choose us</h4><ul><li><i class="fa-solid fa-book-open"></i><strong>Locked glossaries</strong> Part names translated the same way every time.</li><li><i class="fa-solid fa-triangle-exclamation"></i><strong>Safety-critical review</strong> A second engineer-linguist on safety text.</li><li><i class="fa-solid fa-pen-ruler"></i><strong>Desktop publishing</strong> Diagrams and layouts rebuilt in your format.</li></ul>'],
        ];
    }
}

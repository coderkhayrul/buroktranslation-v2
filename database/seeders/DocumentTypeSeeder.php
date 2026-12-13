<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ServiceType;
use App\Models\DocumentType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** The 35 document types from the website's "By document" page. Adds missing ones only. */
class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        // [category, icon, name, description, sort order]
        $types = [
            ['civil', 'fa-baby', 'Birth certificate', 'USCIS, passports, school enrollment', 10],
            ['civil', 'fa-ring', 'Marriage certificate', 'Spouse visas, name changes', 20],
            ['civil', 'fa-heart-crack', 'Divorce decree', 'Remarriage, immigration', 30],
            ['civil', 'fa-dove', 'Death certificate', 'Inheritance, insurance claims', 40],
            ['civil', 'fa-hands-holding-child', 'Adoption papers', 'Immigration, citizenship', 50],
            ['civil', 'fa-signature', 'Name change order', 'Passports, records updates', 60],
            ['education', 'fa-award', 'Diploma', 'Admission, employment abroad', 10],
            ['education', 'fa-scroll', 'Transcripts', 'WES, ECE, university admission', 20],
            ['education', 'fa-graduation-cap', 'Degree certificate', 'Professional licensing', 30],
            ['education', 'fa-book-open', 'Course syllabus', 'Credit transfer', 40],
            ['education', 'fa-envelope-open-text', 'Recommendation letter', 'Admission, scholarships', 50],
            ['identity', 'fa-passport', 'Passport', 'Visa and residence applications', 10],
            ['identity', 'fa-id-card', 'National ID card', 'Banking, residency', 20],
            ['identity', 'fa-car', 'Driver\'s license', 'DMV license exchange', 30],
            ['identity', 'fa-shield-halved', 'Police clearance certificate', 'Green card, work visas', 40],
            ['identity', 'fa-medal', 'Military records', 'Immigration, benefits', 50],
            ['identity', 'fa-house-flag', 'Residence permit', 'Visa applications', 60],
            ['legal', 'fa-gavel', 'Court judgment', 'Foreign courts, enforcement', 10],
            ['legal', 'fa-file-signature', 'Power of attorney', 'Property, banking abroad', 20],
            ['legal', 'fa-stamp', 'Affidavit', 'Courts, immigration', 30],
            ['legal', 'fa-file-contract', 'Contract', 'Disputes, due diligence', 40],
            ['legal', 'fa-feather', 'Will and probate papers', 'Inheritance abroad', 50],
            ['financial', 'fa-building-columns', 'Bank statement', 'Visas, loans, I-864', 10],
            ['financial', 'fa-file-invoice-dollar', 'Tax return', 'Immigration sponsorship', 20],
            ['financial', 'fa-money-check-dollar', 'Pay slips', 'Visa and rental applications', 30],
            ['financial', 'fa-briefcase', 'Employment letter', 'Work visas, mortgages', 40],
            ['financial', 'fa-house', 'Property deed', 'Sales, inheritance abroad', 50],
            ['medical', 'fa-notes-medical', 'Medical records', 'Treatment abroad, insurance', 10],
            ['medical', 'fa-syringe', 'Vaccination record', 'School, travel, immigration', 20],
            ['medical', 'fa-vial', 'Lab results', 'Second opinions', 30],
            ['medical', 'fa-hospital', 'Discharge summary', 'Insurance claims', 40],
            ['business', 'fa-building', 'Articles of incorporation', 'Opening a foreign branch', 10],
            ['business', 'fa-certificate', 'Business license', 'Tenders, registration', 20],
            ['business', 'fa-circle-check', 'Certificate of good standing', 'Contracts, banking', 30],
            ['business', 'fa-chart-pie', 'Financial statements', 'Investors, audits', 40],
        ];

        foreach ($types as [$category, $icon, $name, $description, $sort]) {
            $slug = Str::slug($name);

            DocumentType::query()->firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'category' => $category,
                'icon' => $icon,
                'description' => $description,
                'default_service_type' => ServiceType::Certified,
                'is_featured' => false, // the design marks none; set in the admin
                'is_active' => true,
                'sort_order' => $sort,
            ]);
        }
    }
}

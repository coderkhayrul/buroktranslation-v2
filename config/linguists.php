<?php

declare(strict_types=1);

/*
| Linguist applications ("Become a translator") and the linguist portal.
*/

return [

    // Countries offered on the application form (from the page design).
    'countries' => [
        'Bangladesh', 'Brazil', 'Canada', 'China', 'Egypt', 'France', 'Germany', 'India', 'Iran', 'Mexico',
        'Pakistan', 'Philippines', 'Spain', 'Ukraine', 'United Kingdom', 'United States', 'Other',
    ],

    'max_pairs' => 5,

    // CV: PDF or Word, up to 10 MB (as stated on the form).
    'cv_max_kb' => 10 * 1024,

    // Translated files and certificates linguists upload.
    'delivery_types' => [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage'],
    ],

    'delivery_max_kb' => 25 * 1024,

];

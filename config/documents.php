<?php

declare(strict_types=1);

/*
| Uploaded document analysis (page, word and character estimates).
| Matches the order form design: PDF, JPG/PNG and Word files, up to 25 MB each.
*/

return [

    'max_upload_kb' => (int) env('DOCUMENT_MAX_UPLOAD_KB', 25 * 1024),

    // Extension => content types the server may detect for it (checked with finfo, not the browser's claim).
    'types' => [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage'],
    ],

    // Uploads are copied here (private "local" disk) under a random name and deleted right after analysis.
    'temp_directory' => 'tmp/document-analysis',

    // Used when a file has no readable text (scans, photos, protected PDFs).
    'words_per_page' => 250,

    // Safety limits for reading untrusted files.
    'limits' => [
        'max_pages' => 2000,
        'max_inflated_bytes' => 64 * 1024 * 1024,   // total decompressed data per file
        'max_seconds' => 20,
    ],

    /*
    | Optional command-line tools. Leave empty to use the built-in PHP readers.
    | Set a full path to the program, e.g. C:\poppler\bin\pdftotext.exe or /usr/bin/pdftotext.
    | They are run with fixed arguments and a random temporary file name, never through a shell.
    */
    'tools' => [
        'pdftotext' => env('DOCUMENT_PDFTOTEXT_PATH'),
        'tesseract' => env('DOCUMENT_TESSERACT_PATH'),        // OCR for photos and scans
        'tesseract_languages' => env('DOCUMENT_TESSERACT_LANGUAGES', 'eng'),
        'timeout' => (int) env('DOCUMENT_TOOL_TIMEOUT', 30),
    ],

];

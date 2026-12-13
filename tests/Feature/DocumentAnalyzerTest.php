<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Documents\DocumentAnalyzerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\DocumentFixtures as F;
use Tests\TestCase;

class DocumentAnalyzerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['documents.tools.pdftotext' => null, 'documents.tools.tesseract' => null]);
    }

    /** A real temp file (not a fake), so the server-side content type check really runs. */
    private function upload(string $name, string $bytes): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($path, $bytes);

        return $this->post('/documents/analyze', ['file' => new UploadedFile($path, $name, null, null, true)], ['Accept' => 'application/json']);
    }

    private function assertNoTempFilesLeft(): void
    {
        $this->assertSame([], Storage::disk('local')->allFiles(config('documents.temp_directory')));
    }

    public function test_pdf_pages_words_and_characters(): void
    {
        $pdf = F::pdf(['BT /F1 12 Tf (Birth certificate) Tj ET', 'BT [(Name:)-300(Maria)-300(Lopez)] TJ ET', 'BT <446174653A20323032343F> Tj ET']);

        $this->upload('birth.pdf', $pdf)
            ->assertOk()
            ->assertJsonPath('data.kind', 'pdf')
            ->assertJsonPath('data.estimated_pages', 3)
            ->assertJsonPath('data.estimated_words', 7)       // Birth certificate Name Maria Lopez Date 2024
            ->assertJsonPath('data.estimated_characters', 41)
            ->assertJsonPath('data.basis', 'text')
            ->assertJsonPath('data.editable', true)
            ->assertJsonPath('data.limits.pages.max', 500);

        $this->assertNoTempFilesLeft();
    }

    public function test_pdf_with_compressed_streams_and_object_stream_page_tree(): void
    {
        $pdf = F::pdf(array_fill(0, 12, 'BT (One two three) Tj ET'), compress: true, objectStream: true);

        $this->upload('scan.pdf', $pdf)->assertOk()
            ->assertJsonPath('data.estimated_pages', 12)
            ->assertJsonPath('data.estimated_words', 36);
    }

    public function test_pdf_embedded_font_glyphs_are_estimated(): void
    {
        $this->upload('cid.pdf', F::pdf(['BT <0012001300140015001600170018001900200021002200230024> Tj ET']))->assertOk()
            ->assertJsonPath('data.estimated_words', 3)   // 13 glyphs / 6
            ->assertJsonPath('data.estimated_characters', 10)
            ->assertJsonPath('data.note', 'Some text in this PDF uses embedded fonts, so the word count is approximate.');
    }

    public function test_scanned_pdf_falls_back_to_the_page_average(): void
    {
        $this->upload('scan.pdf', F::pdf(['q 612 0 0 792 0 0 cm /Im1 Do Q', 'q /Im1 Do Q']))->assertOk()
            ->assertJsonPath('data.estimated_pages', 2)
            ->assertJsonPath('data.estimated_words', 500)
            ->assertJsonPath('data.basis', 'page_average');
    }

    public function test_protected_pdf_says_so(): void
    {
        $this->upload('locked.pdf', F::pdf(['garbage'], trailerExtra: '/Encrypt 9 0 R'))->assertOk()
            ->assertJsonPath('data.basis', 'page_average')
            ->assertJsonPath('data.note', 'This PDF is protected, so its words could not be counted. Please check the word count.');
    }

    public function test_docx_counts_body_and_header_once(): void
    {
        $docx = F::docx(['Certificate of marriage', 'Issued in Lisboa, Portugal'], pages: 2, header: 'Republic of Portugal');

        $this->upload('marriage.docx', $docx)->assertOk()
            ->assertJsonPath('data.kind', 'docx')
            ->assertJsonPath('data.estimated_pages', 2)
            ->assertJsonPath('data.estimated_words', 12); // 3 + 4 + "Boxed text" once + 3 in the header; no deleted text or field code
    }

    public function test_docx_without_stored_pages_uses_words(): void
    {
        $this->upload('long.docx', F::docx([str_repeat('word ', 600)]))->assertOk()
            ->assertJsonPath('data.estimated_pages', 3)   // 602 words / 250
            ->assertJsonPath('data.estimated_words', 602);
    }

    public function test_legacy_doc(): void
    {
        $this->upload('old.doc', F::doc('Diploma of “higher” education ', "Диплом бакалавра\r", pages: 4))->assertOk()
            ->assertJsonPath('data.kind', 'doc')
            ->assertJsonPath('data.estimated_pages', 4)
            ->assertJsonPath('data.estimated_words', 6);

        $this->upload('old.doc', F::doc('Hello there ', 'world', pages: null))->assertOk()->assertJsonPath('data.estimated_pages', 1);
    }

    public function test_unreadable_doc_files_give_a_clear_message(): void
    {
        $this->upload('locked.doc', F::doc('Secret ', 'text', encrypted: true))->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'This Word file is password-protected. Enter the page count yourself.');
        $this->upload('w95.doc', F::doc('Old ', 'text', nFib: 0x0065))->assertUnprocessable()
            ->assertJsonValidationErrors('file');
        $this->assertNoTempFilesLeft();
    }

    public function test_images_are_one_page_and_ask_for_a_word_count(): void
    {
        $this->upload('id-card.png', F::png())->assertOk()
            ->assertJsonPath('data.kind', 'image')
            ->assertJsonPath('data.estimated_pages', 1)
            ->assertJsonPath('data.basis', 'page_average')
            ->assertJsonPath('data.note', 'Words in photos are not counted automatically. Please check the word count.');

        $this->upload('photo.jpeg', F::jpeg())->assertOk()->assertJsonPath('data.estimated_pages', 1);
    }

    public function test_ocr_runs_without_a_shell_on_the_random_temp_path(): void
    {
        $binary = tempnam(sys_get_temp_dir(), 'ocr');
        config(['documents.tools.tesseract' => $binary, 'documents.tools.tesseract_languages' => 'eng; rm -rf /']);
        Process::fake(['*' => Process::result('Permanent resident card United States')]);

        $this->upload('my card; rm -rf.png', F::png())->assertOk()
            ->assertJsonPath('data.estimated_words', 5)
            ->assertJsonPath('data.basis', 'text');

        Process::assertRan(function ($process) use ($binary): bool {
            $command = $process->command;

            return is_array($command)                                            // argument list: no shell
                && $command[0] === $binary
                && preg_match('#[\\\\/][A-Za-z0-9]{40}\.image$#', $command[1]) === 1  // our random name, not the client's
                && $command[2] === 'stdout' && $command[4] === 'eng';                 // unsafe language setting ignored
        });
    }

    public function test_pdftotext_is_used_when_configured(): void
    {
        config(['documents.tools.pdftotext' => tempnam(sys_get_temp_dir(), 'pdf')]);
        Process::fake(['*' => Process::result("Page one text\fPage two\fPage three\f")]);

        $this->upload('a.pdf', F::pdf(['BT (x) Tj ET']))->assertOk()
            ->assertJsonPath('data.estimated_pages', 3)
            ->assertJsonPath('data.estimated_words', 7);
    }

    public function test_rejects_wrong_types_and_mismatched_contents(): void
    {
        $this->upload('virus.exe', "MZ\x90\0".str_repeat("\0", 300))->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Upload a PDF, JPG, PNG or Word (.doc, .docx) file.');
        $this->upload('virus.pdf', "MZ\x90\0".str_repeat("\0", 300))->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload('photo.pdf', F::png())->assertUnprocessable()
            ->assertJsonPath('errors.file.0', "The file's contents don't match its .pdf extension.");
        $this->upload('script.php', '<?php echo 1;')->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post('/documents/analyze', [], ['Accept' => 'application/json'])->assertJsonPath('errors.file.0', 'Choose a file to upload.');
    }

    public function test_rejects_files_over_the_size_limit(): void
    {
        config(['documents.max_upload_kb' => 1]);

        $this->upload('big.pdf', F::pdf([str_repeat('BT (word) Tj ET ', 200)]))->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Files can be up to 0 MB.');
    }

    public function test_damaged_files_are_rejected_and_cleaned_up(): void
    {
        $this->upload('broken.docx', F::zip(['[Content_Types].xml' => '<Types/>', 'word/other.xml' => '<x/>']))->assertUnprocessable()
            ->assertJsonValidationErrors('file');
        $this->upload('broken.pdf', "%PDF-1.4\nnothing here")->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'This PDF could not be read. Enter the page count yourself.');
        $this->assertNoTempFilesLeft();
    }

    public function test_decompression_bombs_are_stopped(): void
    {
        config(['documents.limits.max_inflated_bytes' => 1024 * 1024]);
        $bomb = F::docx([str_repeat('a ', 2 * 1024 * 1024)]); // ~4 MB of text, tiny compressed

        $this->upload('bomb.docx', $bomb)->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'The file expands to more data than we can check online.');
        $this->assertNoTempFilesLeft();
    }

    public function test_xml_entities_are_not_expanded(): void
    {
        $xxe = F::zip([
            '[Content_Types].xml' => '<Types/>',
            'word/document.xml' => '<?xml version="1.0"?><!DOCTYPE d [<!ENTITY x SYSTEM "file:///C:/Windows/win.ini">]><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>&x; safe</w:t></w:r></w:p></w:body></w:document>',
        ]);

        // The external file is never read: only "safe" is counted.
        $this->upload('xxe.docx', $xxe)->assertOk()->assertJsonPath('data.estimated_words', 1);
    }

    public function test_unexpected_reader_errors_are_reported_not_shown(): void
    {
        $this->mock(DocumentAnalyzerService::class)->shouldReceive('analyze')->andThrow(new \App\Services\Documents\DocumentAnalysisException('This file could not be read. Enter the page count yourself.'));

        $this->upload('a.pdf', F::pdf(['BT (x) Tj ET']))->assertUnprocessable()
            ->assertJsonMissingPath('exception')
            ->assertJsonPath('message', 'This file could not be read. Enter the page count yourself.');
    }

    public function test_endpoint_is_csrf_protected_and_rate_limited(): void
    {
        $middleware = app('router')->getRoutes()->getByName('documents.analyze')->gatherMiddleware();
        $this->assertContains('web', $middleware);
        $this->assertContains('throttle:document-analysis', $middleware);

        for ($i = 0; $i < 30; $i++) {
            $this->post('/documents/analyze', [], ['Accept' => 'application/json'])->assertUnprocessable();
        }

        $this->post('/documents/analyze', [], ['Accept' => 'application/json'])->assertStatus(429);
    }
}

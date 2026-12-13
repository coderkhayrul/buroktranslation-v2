<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentFileKind;
use App\Services\Documents\Extractors\DocExtractor;
use App\Services\Documents\Extractors\DocxExtractor;
use App\Services\Documents\Extractors\ImageExtractor;
use App\Services\Documents\Extractors\PdfExtractor;
use App\Services\Documents\Extractors\TextExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Estimates pages, words and characters of an uploaded PDF, Word file or image.
 *
 * The upload is copied to the private disk under a random name, read, and deleted
 * straight away (also when reading fails). Nothing about the file is kept.
 */
class DocumentAnalyzerService
{
    private const DISK = 'local';

    /** Average letters per word, used with the page average when no text is readable. */
    private const CHARACTERS_PER_WORD = 5;

    /** Glyphs per word (5 letters + a space) when a PDF font cannot be decoded. */
    private const GLYPHS_PER_WORD = 6;

    /** @throws DocumentAnalysisException when the file cannot be read */
    public function analyze(UploadedFile $file, DocumentFileKind $kind): DocumentAnalysis
    {
        $path = $file->storeAs(config('documents.temp_directory'), Str::random(40).'.'.$kind->value, self::DISK);

        if ($path === false) {
            throw new DocumentAnalysisException('The file could not be uploaded. Please try again.');
        }

        try {
            $extracted = $this->extractor($kind)->extract(Storage::disk(self::DISK)->path($path), ReadLimits::fromConfig());
        } catch (DocumentAnalysisException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e); // a reader bug or an unexpected file layout; the customer can still enter counts

            throw new DocumentAnalysisException('This file could not be read. Enter the page count yourself.', previous: $e);
        } finally {
            Storage::disk(self::DISK)->delete($path);
        }

        return $this->estimate($kind, $extracted);
    }

    private function extractor(DocumentFileKind $kind): TextExtractor
    {
        return match ($kind) {
            DocumentFileKind::Pdf => new PdfExtractor,
            DocumentFileKind::Docx => new DocxExtractor,
            DocumentFileKind::Doc => new DocExtractor,
            DocumentFileKind::Image => new ImageExtractor,
        };
    }

    private function estimate(DocumentFileKind $kind, ExtractedDocument $extracted): DocumentAnalysis
    {
        $wordsPerPage = max(1, (int) config('documents.words_per_page', 250));
        $counted = TextStatistics::count($extracted->text);
        $words = $counted['words'] + (int) ceil($extracted->unreadableGlyphs / self::GLYPHS_PER_WORD);
        $characters = $counted['characters'] + intdiv($extracted->unreadableGlyphs * 5, self::GLYPHS_PER_WORD); // without the spaces
        $pages = $extracted->pages ?? max(1, (int) ceil($words / $wordsPerPage));

        if ($words === 0) {
            $words = $pages * $wordsPerPage;

            return new DocumentAnalysis(
                kind: $kind,
                pages: $pages,
                words: $words,
                characters: $words * self::CHARACTERS_PER_WORD,
                basis: DocumentAnalysis::BASIS_PAGE_AVERAGE,
                note: $extracted->note ?? 'No text could be read (it may be a scan), so words are estimated at '.$wordsPerPage.' per page. Please check the word count.',
            );
        }

        return new DocumentAnalysis($kind, $pages, $words, $characters, DocumentAnalysis::BASIS_TEXT, $extracted->note);
    }
}

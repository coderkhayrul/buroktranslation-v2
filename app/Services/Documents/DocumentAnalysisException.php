<?php

declare(strict_types=1);

namespace App\Services\Documents;

use RuntimeException;

/** The file could not be read (damaged, unsupported version, or over a safety limit). */
class DocumentAnalysisException extends RuntimeException {}

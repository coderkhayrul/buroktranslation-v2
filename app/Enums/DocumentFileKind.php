<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentFileKind: string
{
    case Pdf = 'pdf';
    case Docx = 'docx';
    case Doc = 'doc';
    case Image = 'image';

    public static function fromExtension(string $extension): self
    {
        return match (strtolower($extension)) {
            'pdf' => self::Pdf,
            'docx' => self::Docx,
            'doc' => self::Doc,
            'jpg', 'jpeg', 'png' => self::Image,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Docx, self::Doc => 'Word document',
            self::Image => 'Image',
        };
    }
}

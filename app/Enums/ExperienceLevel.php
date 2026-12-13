<?php

declare(strict_types=1);

namespace App\Enums;

/** Years of professional translation, as asked on the application form. */
enum ExperienceLevel: string
{
    case UnderThree = 'under_3';
    case ThreeToFive = '3_5';
    case SixToTen = '6_10';
    case OverTen = 'over_10';

    public function label(): string
    {
        return match ($this) {
            self::UnderThree => 'Less than 3 years',
            self::ThreeToFive => '3 to 5 years',
            self::SixToTen => '6 to 10 years',
            self::OverTen => 'More than 10 years',
        };
    }
}

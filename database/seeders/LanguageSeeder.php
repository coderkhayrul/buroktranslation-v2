<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

/** The 80 languages from the website design. Adds missing ones; never changes edited rows. */
class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        // [English name, native name, BCP 47 code, popular]
        $languages = [
            ['Afrikaans', 'Afrikaans', 'af', false],
            ['Albanian', 'Shqip', 'sq', false],
            ['Amharic', 'አማርኛ', 'am', false],
            ['Arabic', 'العربية', 'ar', true],
            ['Armenian', 'Հայերեն', 'hy', false],
            ['Azerbaijani', 'Azərbaycanca', 'az', false],
            ['Bengali', 'বাংলা', 'bn', true],
            ['Bosnian', 'Bosanski', 'bs', false],
            ['Bulgarian', 'Български', 'bg', false],
            ['Burmese', 'မြန်မာ', 'my', false],
            ['Catalan', 'Català', 'ca', false],
            ['Chinese (Simplified)', '简体中文', 'zh-Hans', true],
            ['Chinese (Traditional)', '繁體中文', 'zh-Hant', false],
            ['Croatian', 'Hrvatski', 'hr', false],
            ['Czech', 'Čeština', 'cs', false],
            ['Danish', 'Dansk', 'da', false],
            ['Dari', 'دری', 'prs', false],
            ['Dutch', 'Nederlands', 'nl', false],
            ['English', 'English', 'en', true],
            ['Estonian', 'Eesti', 'et', false],
            ['Farsi', 'فارسی', 'fa', true],
            ['Finnish', 'Suomi', 'fi', false],
            ['French', 'Français', 'fr', true],
            ['Georgian', 'ქართული', 'ka', false],
            ['German', 'Deutsch', 'de', true],
            ['Greek', 'Ελληνικά', 'el', false],
            ['Gujarati', 'ગુજરાતી', 'gu', false],
            ['Haitian Creole', 'Kreyòl ayisyen', 'ht', true],
            ['Hausa', 'Hausa', 'ha', false],
            ['Hebrew', 'עברית', 'he', false],
            ['Hindi', 'हिन्दी', 'hi', true],
            ['Hungarian', 'Magyar', 'hu', false],
            ['Icelandic', 'Íslenska', 'is', false],
            ['Igbo', 'Igbo', 'ig', false],
            ['Indonesian', 'Bahasa Indonesia', 'id', false],
            ['Irish', 'Gaeilge', 'ga', false],
            ['Italian', 'Italiano', 'it', true],
            ['Japanese', '日本語', 'ja', true],
            ['Kazakh', 'Қазақ тілі', 'kk', false],
            ['Khmer', 'ខ្មែរ', 'km', false],
            ['Korean', '한국어', 'ko', true],
            ['Kurdish', 'Kurdî', 'ku', false],
            ['Lao', 'ລາວ', 'lo', false],
            ['Latvian', 'Latviešu', 'lv', false],
            ['Lithuanian', 'Lietuvių', 'lt', false],
            ['Macedonian', 'Македонски', 'mk', false],
            ['Malay', 'Bahasa Melayu', 'ms', false],
            ['Marathi', 'मराठी', 'mr', false],
            ['Mongolian', 'Монгол', 'mn', false],
            ['Nepali', 'नेपाली', 'ne', false],
            ['Norwegian', 'Norsk', 'no', false],
            ['Pashto', 'پښتو', 'ps', false],
            ['Polish', 'Polski', 'pl', true],
            ['Portuguese', 'Português', 'pt', true],
            ['Portuguese (Brazil)', 'Português do Brasil', 'pt-BR', false],
            ['Punjabi', 'ਪੰਜਾਬੀ', 'pa', false],
            ['Quechua', 'Runa Simi', 'qu', false],
            ['Romanian', 'Română', 'ro', false],
            ['Russian', 'Русский', 'ru', true],
            ['Serbian', 'Српски', 'sr', false],
            ['Sinhala', 'සිංහල', 'si', false],
            ['Slovak', 'Slovenčina', 'sk', false],
            ['Slovenian', 'Slovenščina', 'sl', false],
            ['Somali', 'Soomaali', 'so', false],
            ['Spanish', 'Español', 'es', true],
            ['Spanish (Latin America)', 'Español latino', 'es-419', true],
            ['Swahili', 'Kiswahili', 'sw', false],
            ['Swedish', 'Svenska', 'sv', false],
            ['Tagalog', 'Tagalog', 'tl', true],
            ['Tamil', 'தமிழ்', 'ta', false],
            ['Telugu', 'తెలుగు', 'te', false],
            ['Thai', 'ไทย', 'th', false],
            ['Tigrinya', 'ትግርኛ', 'ti', false],
            ['Turkish', 'Türkçe', 'tr', true],
            ['Ukrainian', 'Українська', 'uk', true],
            ['Urdu', 'اردو', 'ur', true],
            ['Uzbek', 'Oʻzbek', 'uz', false],
            ['Vietnamese', 'Tiếng Việt', 'vi', true],
            ['Yoruba', 'Yorùbá', 'yo', false],
            ['Zulu', 'isiZulu', 'zu', false],
        ];

        foreach ($languages as [$english, $native, $code, $popular]) {
            Language::query()->firstOrCreate(
                ['code' => $code],
                ['name_en' => $english, 'name_native' => $native, 'is_popular' => $popular, 'is_active' => true, 'sort_order' => 0],
            );
        }
    }
}

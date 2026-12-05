<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Vendor\Snowball\SnowballStemmer;

/** Snowball algorithms pinned to the production TIN language/algorithm contract. */
final class Stemmer
{
    public const LANGUAGES = [
        'ar' => 'Arabic', 'da' => 'Danish', 'nl' => 'Dutch', 'en' => 'English',
        'fi' => 'Finnish', 'fr' => 'French', 'de' => 'German', 'el' => 'Greek',
        'hu' => 'Hungarian', 'it' => 'Italian', 'no' => 'Norwegian', 'pt' => 'Portuguese',
        'ro' => 'Romanian', 'ru' => 'Russian', 'es' => 'Spanish', 'sv' => 'Swedish',
        'ta' => 'Tamil', 'tr' => 'Turkish',
    ];

    public static function create(string $language): SnowballStemmer
    {
        if (!isset(self::LANGUAGES[$language])) {
            throw new \InvalidArgumentException('Unknown stemmer language code: ' . $language);
        }
        $class = 'TinQL\\Vendor\\Snowball\\Snowball' . self::LANGUAGES[$language] . 'Stemmer';
        return new $class();
    }
}

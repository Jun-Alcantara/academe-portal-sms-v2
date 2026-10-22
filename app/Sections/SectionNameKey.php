<?php

namespace App\Sections;

use Illuminate\Support\Str;

/**
 * The form two section names are compared in, to tell whether one grade
 * level would end up with two sections of the same name.
 *
 * Case, accents and spaces at either end are ignored, because the database
 * ignores them too: MySQL's utf8mb4_unicode_ci treats "Rizal" and "Rizál" as
 * the same name, so its unique index on sections refuses the pair. Catching
 * that here turns it into a message instead of a failed save.
 *
 * Letters are turned into plain ones one at a time. A letter with no plain
 * form, such as 一 or 日, is kept as it is rather than dropped, so two names
 * written in such letters still differ, as they do in the database. An
 * accent written as a mark of its own is dropped, as the database ignores
 * it too.
 */
class SectionNameKey
{
    /**
     * One key per grade level and name. Two sections clash when their keys
     * are equal.
     */
    public static function for(int|string|null $gradeLevelId, string $name): string
    {
        $plain = collect(mb_str_split($name))
            ->map(fn (string $character) => self::plain($character))
            ->implode('');

        return ($gradeLevelId ?? '').'|'.mb_strtolower(trim($plain));
    }

    private static function plain(string $character): string
    {
        if (preg_match('/^\p{M}$/u', $character) === 1) {
            return '';
        }

        $ascii = Str::ascii($character);

        return $ascii === '' ? $character : $ascii;
    }
}

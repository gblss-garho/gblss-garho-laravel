<?php

namespace App\Support;

/** Tells Urdu text from Sindhi text (both are Arabic script) so the right font can be used. */
class Script
{
    /** Letters only Sindhi uses. */
    private const SINDHI = '/[\x{067A}\x{067B}\x{067D}\x{067F}\x{0680}\x{0683}\x{0684}\x{0687}\x{068A}\x{068C}\x{068D}\x{068F}\x{0699}\x{06A6}\x{06AA}\x{06B1}\x{06B3}\x{06BB}\x{06BF}]/u';

    /** Letters Urdu uses that Sindhi writing does not. */
    private const URDU = '/[\x{0679}\x{0688}\x{0691}\x{06BA}\x{06C1}\x{06D2}\x{06CC}\x{06A9}\x{0698}]/u';

    public static function isUrdu(?string $text): bool
    {
        $text = (string) $text;

        return preg_match(self::URDU, $text) === 1 && preg_match(self::SINDHI, $text) !== 1;
    }
}

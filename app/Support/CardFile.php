<?php

namespace App\Support;

use Illuminate\Http\Response;

/** Calendar (.ics) and contact (.vcf) files, which share one line format. */
class CardFile
{
    /** @param array<int, string> $lines */
    public static function download(string $name, string $type, array $lines): Response
    {
        // Long lines must be folded at 75 bytes; mb_strcut never splits a Hindi letter.
        $fold = function (string $line) {
            $parts = [];
            while (strlen($line) > 73) {
                $parts[] = $part = mb_strcut($line, 0, 73);
                $line = substr($line, strlen($part));
            }

            return implode("\r\n ", [...$parts, $line]);
        };

        return response(implode("\r\n", array_map($fold, $lines))."\r\n", 200, [
            'Content-Type' => "$type; charset=utf-8",
            'Content-Disposition' => "attachment; filename=\"$name\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public static function text(?string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'], trim((string) $value));
    }
}

<?php

namespace kmukku\phpIso11649;

class phpIso11649
{
    private const CHAR_TABLE = [
        'A' => 10, 'B' => 11, 'C' => 12, 'D' => 13, 'E' => 14, 'F' => 15,
        'G' => 16, 'H' => 17, 'I' => 18, 'J' => 19, 'K' => 20, 'L' => 21,
        'M' => 22, 'N' => 23, 'O' => 24, 'P' => 25, 'Q' => 26, 'R' => 27,
        'S' => 28, 'T' => 29, 'U' => 30, 'V' => 31, 'W' => 32, 'X' => 33,
        'Y' => 34, 'Z' => 35,
    ];

    private function normalizeRef(string $ref): string
    {
        return strtoupper(preg_replace('/\s+/', '', $ref));
    }

    private function replaceChars(string $string): string
    {
        return str_replace(array_keys(self::CHAR_TABLE), array_values(self::CHAR_TABLE), strtoupper($string));
    }

    private static function mod97(string $numeric): int
    {
        $remainder = 0;

        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) ($remainder . $chunk) % 97;
        }

        return $remainder;
    }

    public function calculateRfChecksum(string $ref): string
    {
        $preResult = $this->replaceChars($ref . 'RF00');
        $checksum = 98 - self::mod97($preResult);

        return str_pad((string) $checksum, 2, '0', STR_PAD_LEFT);
    }

    public function generateRfReference(string $input, bool $chunksplit = true): string|false
    {
        $normalizedRef = $this->normalizeRef($input);
        $checksum = $this->calculateRfChecksum($normalizedRef);
        $rfReference = 'RF' . $checksum . $normalizedRef;

        if (! $this->validateRfReference($rfReference)) {
            return false;
        }

        return $chunksplit ? trim(chunk_split($rfReference, 4, ' ')) : $rfReference;
    }

    public function validateRfReference(string $ref): bool
    {
        $pre = $this->normalizeRef($ref);

        if (! preg_match('/^[A-Z0-9]+$/', $pre)) {
            return false;
        }

        $rearranged = substr($pre, 4) . substr($pre, 0, 4);
        $numeric = $this->replaceChars($rearranged);

        return strlen($pre) <= 25 && self::mod97($numeric) === 1;
    }
}

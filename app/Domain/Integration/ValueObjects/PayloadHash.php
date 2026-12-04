<?php

declare(strict_types=1);

namespace App\Domain\Integration\ValueObjects;

final class PayloadHash
{
    public static function generate(array $payload): string
    {
        return hash(
            'sha256',
            json_encode(
                self::normalize($payload),
                JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_PRESERVE_ZERO_FRACTION
            )
        );
    }

    private static function normalize(array $data): array
    {
        if (!array_is_list($data)) {
            ksort($data, SORT_STRING);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::normalize($value);
            }
        }

        return $data;
    }
}

<?php

namespace Tests\Unit\Domain\Http;

use App\Domain\Http\ValueObjects\HttpBody;
use App\Domain\Http\ValueObjects\HttpCode;
use App\Domain\Http\ValueObjects\HttpDataRequest;
use App\Domain\Http\ValueObjects\HttpHeader;
use App\Domain\Http\ValueObjects\HttpId;
use App\Domain\Http\ValueObjects\HttpUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Http.
 * Cada caso declara a entrada e o valor esperado em __toString().
 */
class ValueObjectsTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testAcceptsValidValues(string $class, mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) new $class($value));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $class, mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new $class($value);
    }

    public static function validValues(): array
    {
        return [
            'HttpBody #1' => [HttpBody::class, 'Valor de teste', 'Valor de teste'],
            'HttpCode #1' => [HttpCode::class, 'Valor de teste', 'Valor de teste'],
            'HttpDataRequest #1' => [HttpDataRequest::class, 'Valor de teste', 'Valor de teste'],
            'HttpHeader #1' => [HttpHeader::class, 'Valor de teste', 'Valor de teste'],
            'HttpId #1' => [HttpId::class, 'Valor de teste', 'Valor de teste'],
            'HttpUrl #1' => [HttpUrl::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'HttpBody #1' => [HttpBody::class, ''],
            'HttpBody #2' => [HttpBody::class, '   '],
            'HttpCode #1' => [HttpCode::class, ''],
            'HttpCode #2' => [HttpCode::class, '   '],
            'HttpDataRequest #1' => [HttpDataRequest::class, ''],
            'HttpDataRequest #2' => [HttpDataRequest::class, '   '],
            'HttpHeader #1' => [HttpHeader::class, ''],
            'HttpHeader #2' => [HttpHeader::class, '   '],
            'HttpId #1' => [HttpId::class, ''],
            'HttpId #2' => [HttpId::class, '   '],
            'HttpUrl #1' => [HttpUrl::class, ''],
            'HttpUrl #2' => [HttpUrl::class, '   '],
        ];
    }
}

<?php

namespace Tests\Unit\Domain\Notification;

use App\Domain\Notification\ValueObjects\NotificationId;
use App\Domain\Notification\ValueObjects\NotificationMessage;
use App\Domain\Notification\ValueObjects\NotificationOriginContactAddress;
use App\Domain\Notification\ValueObjects\NotificationSentDate;
use App\Domain\Notification\ValueObjects\NotificationShippingState;
use App\Domain\Notification\ValueObjects\NotificationTargetContactAddress;
use App\Domain\Notification\ValueObjects\NotificationTargetContactName;
use App\Domain\Notification\ValueObjects\NotificationTemplateId;
use App\Domain\Notification\ValueObjects\NotificationTenantId;
use App\Domain\Notification\ValueObjects\NotificationTitle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Notification.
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
            'NotificationId #1' => [NotificationId::class, 'Valor de teste', 'Valor de teste'],
            'NotificationMessage #1' => [NotificationMessage::class, 'Valor de teste', 'Valor de teste'],
            'NotificationOriginContactAddress #1' => [NotificationOriginContactAddress::class, 'Valor de teste', 'Valor de teste'],
            'NotificationSentDate #1' => [NotificationSentDate::class, 'valor livre', 'valor livre'],
            'NotificationSentDate #2' => [NotificationSentDate::class, '', ''],
            'NotificationShippingState #1' => [NotificationShippingState::class, 'Valor de teste', 'Valor de teste'],
            'NotificationTargetContactAddress #1' => [NotificationTargetContactAddress::class, 'Valor de teste', 'Valor de teste'],
            'NotificationTargetContactName #1' => [NotificationTargetContactName::class, 'Valor de teste', 'Valor de teste'],
            'NotificationTemplateId #1' => [NotificationTemplateId::class, 'Valor de teste', 'Valor de teste'],
            'NotificationTenantId #1' => [NotificationTenantId::class, 'Valor de teste', 'Valor de teste'],
            'NotificationTitle #1' => [NotificationTitle::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'NotificationId #1' => [NotificationId::class, ''],
            'NotificationId #2' => [NotificationId::class, '   '],
            'NotificationMessage #1' => [NotificationMessage::class, ''],
            'NotificationMessage #2' => [NotificationMessage::class, '   '],
            'NotificationOriginContactAddress #1' => [NotificationOriginContactAddress::class, ''],
            'NotificationOriginContactAddress #2' => [NotificationOriginContactAddress::class, '   '],
            'NotificationShippingState #1' => [NotificationShippingState::class, ''],
            'NotificationShippingState #2' => [NotificationShippingState::class, '   '],
            'NotificationTargetContactAddress #1' => [NotificationTargetContactAddress::class, ''],
            'NotificationTargetContactAddress #2' => [NotificationTargetContactAddress::class, '   '],
            'NotificationTargetContactName #1' => [NotificationTargetContactName::class, ''],
            'NotificationTargetContactName #2' => [NotificationTargetContactName::class, '   '],
            'NotificationTemplateId #1' => [NotificationTemplateId::class, ''],
            'NotificationTemplateId #2' => [NotificationTemplateId::class, '   '],
            'NotificationTenantId #1' => [NotificationTenantId::class, ''],
            'NotificationTenantId #2' => [NotificationTenantId::class, '   '],
            'NotificationTitle #1' => [NotificationTitle::class, ''],
            'NotificationTitle #2' => [NotificationTitle::class, '   '],
        ];
    }
}

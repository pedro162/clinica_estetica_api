<?php

namespace Tests\Unit\Domain\Appointment;

use App\Domain\Appointment\ValueObjects\AppointmentActive;
use App\Domain\Appointment\ValueObjects\AppointmentBranchId;
use App\Domain\Appointment\ValueObjects\AppointmentEndDate;
use App\Domain\Appointment\ValueObjects\AppointmentEndHour;
use App\Domain\Appointment\ValueObjects\AppointmentId;
use App\Domain\Appointment\ValueObjects\AppointmentPersonContactName;
use App\Domain\Appointment\ValueObjects\AppointmentPersonContactNickname;
use App\Domain\Appointment\ValueObjects\AppointmentPersonId;
use App\Domain\Appointment\ValueObjects\AppointmentPriority;
use App\Domain\Appointment\ValueObjects\AppointmentProfessionalId;
use App\Domain\Appointment\ValueObjects\AppointmentReminder;
use App\Domain\Appointment\ValueObjects\AppointmentStartDate;
use App\Domain\Appointment\ValueObjects\AppointmentStartHour;
use App\Domain\Appointment\ValueObjects\AppointmentStatus;
use App\Domain\Appointment\ValueObjects\AppointmentType;
use App\Domain\Appointment\ValueObjects\AppointmentUserId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Appointment.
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
            'AppointmentActive #1' => [AppointmentActive::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentBranchId #1' => [AppointmentBranchId::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentEndDate #1' => [AppointmentEndDate::class, 'valor livre', 'valor livre'],
            'AppointmentEndDate #2' => [AppointmentEndDate::class, '', ''],
            'AppointmentEndHour #1' => [AppointmentEndHour::class, 'valor livre', 'valor livre'],
            'AppointmentEndHour #2' => [AppointmentEndHour::class, '', ''],
            'AppointmentId #1' => [AppointmentId::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentPersonContactName #1' => [AppointmentPersonContactName::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentPersonContactNickname #1' => [AppointmentPersonContactNickname::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentPersonId #1' => [AppointmentPersonId::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentPriority #1' => [AppointmentPriority::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentProfessionalId #1' => [AppointmentProfessionalId::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentReminder #1' => [AppointmentReminder::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentStartDate #1' => [AppointmentStartDate::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentStartHour #1' => [AppointmentStartHour::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentStatus #1' => [AppointmentStatus::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentType #1' => [AppointmentType::class, 'Valor de teste', 'Valor de teste'],
            'AppointmentUserId #1' => [AppointmentUserId::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'AppointmentActive #1' => [AppointmentActive::class, ''],
            'AppointmentActive #2' => [AppointmentActive::class, '   '],
            'AppointmentBranchId #1' => [AppointmentBranchId::class, ''],
            'AppointmentBranchId #2' => [AppointmentBranchId::class, '   '],
            'AppointmentId #1' => [AppointmentId::class, ''],
            'AppointmentId #2' => [AppointmentId::class, '   '],
            'AppointmentPersonContactName #1' => [AppointmentPersonContactName::class, ''],
            'AppointmentPersonContactName #2' => [AppointmentPersonContactName::class, '   '],
            'AppointmentPersonContactNickname #1' => [AppointmentPersonContactNickname::class, ''],
            'AppointmentPersonContactNickname #2' => [AppointmentPersonContactNickname::class, '   '],
            'AppointmentPersonId #1' => [AppointmentPersonId::class, ''],
            'AppointmentPersonId #2' => [AppointmentPersonId::class, '   '],
            'AppointmentPriority #1' => [AppointmentPriority::class, ''],
            'AppointmentPriority #2' => [AppointmentPriority::class, '   '],
            'AppointmentProfessionalId #1' => [AppointmentProfessionalId::class, ''],
            'AppointmentProfessionalId #2' => [AppointmentProfessionalId::class, '   '],
            'AppointmentReminder #1' => [AppointmentReminder::class, ''],
            'AppointmentReminder #2' => [AppointmentReminder::class, '   '],
            'AppointmentStartDate #1' => [AppointmentStartDate::class, ''],
            'AppointmentStartDate #2' => [AppointmentStartDate::class, '   '],
            'AppointmentStartHour #1' => [AppointmentStartHour::class, ''],
            'AppointmentStartHour #2' => [AppointmentStartHour::class, '   '],
            'AppointmentStatus #1' => [AppointmentStatus::class, ''],
            'AppointmentStatus #2' => [AppointmentStatus::class, '   '],
            'AppointmentType #1' => [AppointmentType::class, ''],
            'AppointmentType #2' => [AppointmentType::class, '   '],
            'AppointmentUserId #1' => [AppointmentUserId::class, ''],
            'AppointmentUserId #2' => [AppointmentUserId::class, '   '],
        ];
    }
}

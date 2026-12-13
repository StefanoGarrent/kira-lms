<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function validNumbers(): array
    {
        return [
            'lokal dengan strip' => ['0812-9503-1000'],
            'internasional plus spasi' => ['+62 812 9503 1000'],
            'sudah ternormalisasi' => ['6281295031000'],
            'tanpa awalan 0' => ['812 9503 1000'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function test_normalizes_to_international_format(string $raw): void
    {
        $this->assertSame('6281295031000', PhoneNumber::normalize($raw));
    }

    public function test_rejects_too_short_number(): void
    {
        $this->assertNull(PhoneNumber::normalize('12345'));
    }

    public function test_rejects_landline_number(): void
    {
        $this->assertNull(PhoneNumber::normalize('021-5551234'));
    }

    public function test_rejects_too_long_number(): void
    {
        $this->assertNull(PhoneNumber::normalize('0812 9503 1000 1234 5'));
    }
}

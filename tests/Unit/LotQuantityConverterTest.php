<?php

namespace Tests\Unit;

use App\Services\LotQuantityConverter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LotQuantityConverterTest extends TestCase
{
    public function test_gram_input_is_converted_to_kilograms(): void
    {
        $converter = new LotQuantityConverter();

        $this->assertSame('2.50', $converter->toKilograms('2500', 'g'));
    }

    public function test_kilogram_input_is_stored_with_two_decimal_places(): void
    {
        $converter = new LotQuantityConverter();

        $this->assertSame('2.50', $converter->toKilograms('2.5', 'kg'));
    }

    public function test_amounts_that_cannot_be_stored_in_the_quantity_column_are_rejected(): void
    {
        $converter = new LotQuantityConverter();

        $this->expectException(ValidationException::class);

        $converter->toKilograms('1', 'g');
    }

    public function test_amounts_above_the_decimal_column_limit_are_rejected(): void
    {
        $converter = new LotQuantityConverter();

        $this->expectException(ValidationException::class);

        $converter->toKilograms('10000000000', 'kg');
    }
}

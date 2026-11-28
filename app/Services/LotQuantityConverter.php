<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class LotQuantityConverter
{
    public function toKilograms(string|int|float $quantity, string $unit): string
    {
        $conversionFactor = match ($unit) {
            'kg' => 1,
            'g' => 0.001,
            default => throw ValidationException::withMessages([
                'quantity_unit' => 'Satuan jumlah harus kg atau g.',
            ]),
        };

        $kilograms = round((float) $quantity * $conversionFactor, 2);

        if (! is_finite($kilograms) || $kilograms < 0.01 || $kilograms > 9999999999.99) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah setelah konversi harus antara 0,01 dan 9.999.999.999,99 kg.',
            ]);
        }

        return number_format($kilograms, 2, '.', '');
    }
}

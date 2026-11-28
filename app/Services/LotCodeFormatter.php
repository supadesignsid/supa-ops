<?php

namespace App\Services;

use InvalidArgumentException;

final class LotCodeFormatter
{
    public function supplierPart(array $codes): string
    {
        $codes = array_values(array_filter(array_map(
            static fn ($code) => trim((string) $code), $codes
        ), static fn ($code) => $code !== ''));

        if (count($codes) === 0) {
            throw new InvalidArgumentException('At least one supplier is required.');
        }

        return count($codes) >= 3 ? 'MIX' : implode('.', $codes);
    }

    public function materialLotCode(string $manualLot, array $supplierCodes, int $month, int $materialYear): string
    {
        return $this->padManualLot($manualLot) . '/' . $this->supplierPart($supplierCodes)
            . '/' . sprintf('%02d', $month) . '/' . $this->year2($materialYear);
    }

    public function productionCode(string $productCode, int $queue, array $supplierCodes, int $month, int $year): string
    {
        if (trim($productCode) === '') {
            throw new InvalidArgumentException('Product code is empty.');
        }

        return trim($productCode) . '/' . str_pad((string) $queue, 3, '0', STR_PAD_LEFT)
            . '/' . $this->supplierPart($supplierCodes)
            . '/' . sprintf('%02d', $month) . '/' . $this->year2($year);
    }

    private function padManualLot(string $value): string
    {
        $value = trim($value);
        if (!preg_match('/^\d+$/', $value)) {
            throw new InvalidArgumentException('Material lot number must be numeric.');
        }
        return str_pad($value, 3, '0', STR_PAD_LEFT);
    }

    private function year2(int $year): string
    {
        return sprintf('%02d', $year % 100);
    }
}

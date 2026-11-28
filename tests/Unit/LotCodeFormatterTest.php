<?php

namespace Tests\Unit;

use App\Services\LotCodeFormatter;
use PHPUnit\Framework\TestCase;

class LotCodeFormatterTest extends TestCase
{
    public function test_single_supplier_matches_excel(): void
    {
        $f = new LotCodeFormatter();
        $this->assertSame('001/05/05/25', $f->materialLotCode('001', ['05'], 5, 2025));
        $this->assertSame('SWP-G.O/001/05/05/26', $f->productionCode('SWP-G.O', 1, ['05'], 5, 2026));
    }

    public function test_two_supplier_codes_use_dots(): void
    {
        $f = new LotCodeFormatter();
        $this->assertSame('001/02.03/05/25', $f->materialLotCode('1', ['02','03'], 5, 2025));
        $this->assertSame('MT-1/004/02.03/05/26', $f->productionCode('MT-1', 4, ['02','03'], 5, 2026));
    }

    public function test_three_or_more_supplier_codes_use_mix(): void
    {
        $f = new LotCodeFormatter();
        $this->assertSame('001/MIX/05/25', $f->materialLotCode('001', ['01','02','03'], 5, 2025));
        $this->assertSame('MT-BB/005/MIX/05/26', $f->productionCode('MT-BB', 5, ['01','02','03'], 5, 2026));
    }
}

<?php

namespace Tests\Unit;

use App\Domain\Finance\FinancialCalculator;
use PHPUnit\Framework\TestCase;

class FinancialCalculatorTest extends TestCase
{
    public function test_budget_and_net_values_use_decimal_arithmetic(): void
    {
        $calculator = new FinancialCalculator;
        $this->assertSame('2500000.00', $calculator->budgetSubtotal('2', '1250000'));
        $this->assertSame('1900000.00', $calculator->netAmount('2000000', '100000', '0'));
        $this->assertSame('20.00', $calculator->percentage('2000000', '10000000'));
        $this->assertTrue($calculator->greaterThan('100.01', '100.00'));
    }

    public function test_localized_amounts_are_normalized_without_using_float_for_calculation(): void
    {
        $calculator = new FinancialCalculator;
        $this->assertSame('1234567.89', $calculator->normalize('Rp 1.234.567,89'));
        $this->assertSame('1000.00', $calculator->add('999.99', '0.01'));
    }
}

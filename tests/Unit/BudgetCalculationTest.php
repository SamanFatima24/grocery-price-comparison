<?php

namespace Tests\Unit;

use App\Services\ShoppingListCalculator;
use PHPUnit\Framework\TestCase;

class BudgetCalculationTest extends TestCase
{
    public function test_remaining_budget_is_budget_minus_line_totals(): void
    {
        $this->assertSame(1700.0, ShoppingListCalculator::remainingBudget(5000, [150 * 2, 3000]));
    }

    public function test_remaining_budget_is_negative_when_over_budget(): void
    {
        $this->assertSame(-250.5, ShoppingListCalculator::remainingBudget(1000, [1250.5]));
    }

    public function test_money_helper_formats_rupees(): void
    {
        $this->assertSame('Rs. 1,250', money(1250));
        $this->assertSame('Rs. 99.50', money(99.5));
        $this->assertSame('—', money(null));
    }
}

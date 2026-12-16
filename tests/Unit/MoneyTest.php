<?php

namespace Tests\Unit;

use App\Support\Money;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_amounts_to_piasters(): void
    {
        $this->assertSame(125075, Money::toMinor('1,250.75'));
        $this->assertSame(100, Money::toMinor('1'));
        $this->assertSame(150, Money::toMinor('1.5'));
        $this->assertSame(199, Money::toMinor('1.99'));
        $this->assertSame(200, Money::toMinor('1.995'));
        $this->assertNull(Money::toMinor(''));
        $this->assertNull(Money::toMinor(null));
    }

    public function test_it_formats_piasters_for_display(): void
    {
        $this->assertSame('1,250.75 EGP', Money::format(125075));
        $this->assertSame('0.05 EGP', Money::format(5));
        $this->assertSame('-0.05 EGP', Money::format(-5));
    }

    public function test_it_round_trips_through_input_format(): void
    {
        $this->assertSame('1250.75', Money::toInput(125075));
        $this->assertSame(125075, Money::toMinor(Money::toInput(125075)));
    }
}

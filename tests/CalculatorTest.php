<?php

namespace CommerceGuys\Intl\Tests;

use CommerceGuys\Intl\Calculator;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \CommerceGuys\Intl\Calculator
 */
final class CalculatorTest extends TestCase
{
    /**
     * @covers ::add
     * @covers ::subtract
     * @covers ::multiply
     * @covers ::divide
     * @covers ::compare
     * @covers ::trim
     */
    public function testArithmetic()
    {
        $this->assertEquals('11', Calculator::add('5', '6'));
        $this->assertEquals('-9', Calculator::subtract('11', '20'));
        $this->assertEquals('132', Calculator::multiply('11', '12'));
        $this->assertEquals('12.012', Calculator::divide('132.132', '11'));

        $this->assertEquals('3', Calculator::trim('3.00'));
        $this->assertEquals('3.03', Calculator::trim('3.030'));
    }

    /**
     * @covers ::compare
     */
    public function testComparison()
    {
        $this->assertEquals('0', Calculator::compare('1', '1'));
        $this->assertEquals('1', Calculator::compare('2', '1'));
        $this->assertEquals('-1', Calculator::compare('1', '2'));
    }

    /**
     * @covers ::toDecimal
     *
     * @dataProvider decimalProvider
     */
    public function testToDecimal($number, $expectedNumber)
    {
        $this->assertSame($expectedNumber, Calculator::toDecimal($number));
    }

    /**
     * Provides numeric strings and their plain decimal form.
     */
    public static function decimalProvider()
    {
        return [
            ['1230.99', '1230.99'],
            ['-.5', '-.5'],
            [' 5 ', '5'],
            ['1.0E-5', '0.000010'],
            ['-1.0E-5', '-0.000010'],
            ['1.234e-2', '0.01234'],
            ['123.4E-1', '12.34'],
            ['1.0E+15', '1000000000000000'],
            ['1.23456E+3', '1234.56'],
            ['+1e3', '+1000'],
            ['.5e1', '5'],
            ['5.e0', '5'],
        ];
    }

    /**
     * @covers ::toDecimal
     */
    public function testToDecimalWithHugeExponent()
    {
        $this->expectException(\InvalidArgumentException::class);
        Calculator::toDecimal('1e1000000000');
    }

    /**
     * @covers ::add
     * @covers ::multiply
     * @covers ::compare
     * @covers ::ceil
     * @covers ::round
     */
    public function testExponents()
    {
        $this->assertSame('1.00001', Calculator::add('1', '1.0E-5'));
        $this->assertSame('2000', Calculator::multiply('1e3', '2'));
        $this->assertSame(1, Calculator::compare('1.0E+15', '1'));
        $this->assertSame('1', Calculator::ceil('1.0E-5'));
        $this->assertSame('0.02', Calculator::round('1.5E-2', 2));
    }

    /**
    * @covers ::ceil
    * @covers ::floor
    * @covers ::round
    */
    public function testRounding()
    {
        $this->assertEquals('5', Calculator::ceil('4.4'));
        $this->assertEquals('-4', Calculator::ceil('-4.4'));

        $this->assertEquals('4', Calculator::floor('4.8'));
        $this->assertEquals('-5', Calculator::floor('-4.8'));

        // Whole numbers must be returned unchanged.
        foreach (['5', '5.00', '0', '-5', '-5.00'] as $number) {
            $this->assertSame(bcadd($number, '0', 0), Calculator::ceil($number));
            $this->assertSame(bcadd($number, '0', 0), Calculator::floor($number));
        }
        $this->assertEquals('0', Calculator::ceil('-0.5'));
        $this->assertEquals('-1', Calculator::floor('-0.5'));
        $this->assertEquals('1', Calculator::ceil('0.5'));
        $this->assertEquals('0', Calculator::floor('0.5'));
        $this->assertEquals('6', Calculator::ceil('5.0000001'));
        $this->assertEquals('-6', Calculator::floor('-5.0000001'));

        // assertSame() because '.50' and '.5' are loosely equal.
        $this->assertSame('.5', Calculator::trim('.50'));

        $rounding_data = [
            ['1.95583', 2, PHP_ROUND_HALF_UP, '1.96'],
            ['9.4', 0, PHP_ROUND_HALF_UP, '9'],
            ['9.6', 0, PHP_ROUND_HALF_UP, '10'],

            ['9.5', 0, PHP_ROUND_HALF_UP, '10'],
            ['9.5', 0, PHP_ROUND_HALF_DOWN, '9'],
            ['9.5', 0, PHP_ROUND_HALF_EVEN, '10'],
            ['9.5', 0, PHP_ROUND_HALF_ODD, '9'],

            ['8.5', 0, PHP_ROUND_HALF_UP, '9'],
            ['8.5', 0, PHP_ROUND_HALF_DOWN, '8'],
            ['8.5', 0, PHP_ROUND_HALF_EVEN, '8'],
            ['8.5', 0, PHP_ROUND_HALF_ODD, '9'],

            ['1.55', 1, PHP_ROUND_HALF_UP, '1.6'],
            ['1.54', 1, PHP_ROUND_HALF_UP, '1.5'],
            ['-1.55', 1, PHP_ROUND_HALF_UP, '-1.6'],
            ['-1.54', 1, PHP_ROUND_HALF_UP, '-1.5'],

            ['1.55', 1, PHP_ROUND_HALF_DOWN, '1.5'],
            ['1.54', 1, PHP_ROUND_HALF_DOWN, '1.5'],
            ['-1.55', 1, PHP_ROUND_HALF_DOWN, '-1.5'],
            ['-1.54', 1, PHP_ROUND_HALF_DOWN, '-1.5'],

            ['1.55', 1, PHP_ROUND_HALF_EVEN, '1.6'],
            ['1.54', 1, PHP_ROUND_HALF_EVEN, '1.5'],
            ['-1.55', 1, PHP_ROUND_HALF_EVEN, '-1.6'],
            ['-1.54', 1, PHP_ROUND_HALF_EVEN, '-1.5'],

            ['1.55', 1, PHP_ROUND_HALF_ODD, '1.5'],
            ['1.54', 1, PHP_ROUND_HALF_ODD, '1.5'],
            ['-1.55', 1, PHP_ROUND_HALF_ODD, '-1.5'],
            ['-1.54', 1, PHP_ROUND_HALF_ODD, '-1.5'],

            // A 5 at the rounding position followed by more non-zero digits is
            // not a tie: the value is strictly past the halfway point and must
            // be rounded away from zero for every half rounding mode.
            ['1.2551', 1, PHP_ROUND_HALF_UP, '1.3'],
            ['1.2551', 1, PHP_ROUND_HALF_DOWN, '1.3'],
            ['1.2551', 1, PHP_ROUND_HALF_EVEN, '1.3'],
            ['1.2551', 1, PHP_ROUND_HALF_ODD, '1.3'],

            ['-1.2551', 1, PHP_ROUND_HALF_DOWN, '-1.3'],
            ['-1.2551', 1, PHP_ROUND_HALF_EVEN, '-1.3'],

            ['2.5001', 0, PHP_ROUND_HALF_DOWN, '3'],
            ['2.5001', 0, PHP_ROUND_HALF_EVEN, '3'],

            // 2.35 rounds to the even neighbour 2.4 with HALF_ODD, but 2.3551
            // is not a tie and rounds up to 2.4 regardless.
            ['2.3551', 1, PHP_ROUND_HALF_ODD, '2.4'],

            // A true tie (trailing zeroes only) still follows the mode.
            ['1.2500', 1, PHP_ROUND_HALF_DOWN, '1.2'],
            ['1.2500', 1, PHP_ROUND_HALF_UP, '1.3'],
        ];
        foreach ($rounding_data as $item) {
            $this->assertEquals($item[3], Calculator::round($item[0], $item[1], $item[2]));
        }
    }
}

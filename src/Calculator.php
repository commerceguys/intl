<?php

namespace CommerceGuys\Intl;

/**
 * Provides helpers for bcmath-based arithmetic.
 *
 * The bcmath extension provides support for arbitrary precision arithmetic,
 * which does not suffer from the precision loses that make floating point
 * arithmetic unsafe for eCommerce.
 *
 * Important: All numbers must be passed as strings.
 */
final class Calculator
{
    /**
     * Adds the second number to the first number.
     *
     * @param string $first_number  The first number.
     * @param string $second_number The second number.
     * @param int $scale            The maximum number of digits after the
     *                              decimal place. Any digit after $scale will
     *                              be truncated.
     *
     * @return string The result.
     */
    public static function add(string $first_number, string $second_number, int $scale = 6): string
    {
        $first_number = self::toDecimal($first_number);
        $second_number = self::toDecimal($second_number);
        $result = bcadd($first_number, $second_number, $scale);

        return self::trim($result);
    }

    /**
     * Subtracts the second number from the first number.
     *
     * @param string $first_number  The first number.
     * @param string $second_number The second number.
     * @param int $scale            The maximum number of digits after the
     *                              decimal place. Any digit after $scale will
     *                              be truncated.
     *
     * @return string The result.
     */
    public static function subtract(string $first_number, string $second_number, int $scale = 6): string
    {
        $first_number = self::toDecimal($first_number);
        $second_number = self::toDecimal($second_number);
        $result = bcsub($first_number, $second_number, $scale);

        return self::trim($result);
    }

    /**
     * Multiplies the first number by the second number.
     *
     * @param string $first_number  The first number.
     * @param string $second_number The second number.
     * @param int $scale            The maximum number of digits after the
     *                              decimal place. Any digit after $scale will
     *                              be truncated.
     *
     * @return string The result.
     */
    public static function multiply(string $first_number, string $second_number, int $scale = 6): string
    {
        $first_number = self::toDecimal($first_number);
        $second_number = self::toDecimal($second_number);
        $result = bcmul($first_number, $second_number, $scale);

        return self::trim($result);
    }

    /**
     * Divides the first number by the second number.
     *
     * @param string $first_number  The first number.
     * @param string $second_number The second number.
     * @param int $scale            The maximum number of digits after the
     *                              decimal place. Any digit after $scale will
     *                              be truncated.
     *
     * @return string The result.
     */
    public static function divide(string $first_number, string $second_number, int $scale = 6): string
    {
        $first_number = self::toDecimal($first_number);
        $second_number = self::toDecimal($second_number);
        $result = bcdiv($first_number, $second_number, $scale);

        return self::trim($result);
    }

    /**
     * Calculates the next highest whole value of a number.
     *
     * @param string $number The number.
     *
     * @return string The result.
     */
    public static function ceil(string $number): string
    {
        $number = self::toDecimal($number);
        $result = bcadd($number, '0', 0);
        // Compare at the input's full precision, not the default scale.
        if (bccomp($number, $result, strlen($number)) == 1) {
            $result = bcadd($result, '1', 0);
        }

        return $result;
    }

    /**
     * Calculates the next lowest whole value of a number.
     *
     * @param string $number The number.
     *
     * @return string The result.
     */
    public static function floor(string $number): string
    {
        $number = self::toDecimal($number);
        $result = bcadd($number, '0', 0);
        // Compare at the input's full precision, not the default scale.
        if (bccomp($number, $result, strlen($number)) == -1) {
            $result = bcsub($result, '1', 0);
        }

        return $result;
    }

    /**
     * Rounds the given number.
     *
     * Replicates PHP's support for rounding to the nearest even/odd number
     * even if that number is decimal ($precision > 0).
     *
     * @param string $number The number.
     * @param int $precision The number of decimals to round to.
     * @param int $mode      The rounding mode. One of the following constants:
     *                       PHP_ROUND_HALF_UP, PHP_ROUND_HALF_DOWN,
     *                       PHP_ROUND_HALF_EVEN, PHP_ROUND_HALF_ODD.
     *
     * @return string The rounded number.
     *
     * @throws \InvalidArgumentException
     */
    public static function round(string $number, int $precision = 0, int $mode = PHP_ROUND_HALF_UP): string
    {
        $number = self::toDecimal($number);
        if (!is_numeric($precision) || $precision < 0) {
            throw new \InvalidArgumentException('The provided precision should be a positive number');
        }

        // Round the number in both directions (up/down) before choosing one.
        $rounding_increment = bcdiv('1', pow(10, $precision), $precision);
        if (self::compare($number, '0') == 1) {
            $rounded_up = bcadd($number, $rounding_increment, $precision);
        } else {
            $rounded_up = bcsub($number, $rounding_increment, $precision);
        }
        $rounded_down = bcsub($number, 0, $precision);
        // The rounding direction is based on the first decimal after $precision.
        $number_parts = explode('.', $number);
        $decimals = !empty($number_parts[1]) ? $number_parts[1] : '0';
        $relevant_decimal = $decimals[$precision] ?? 0;
        // The value is an exact half (a tie) only when the relevant decimal is
        // a 5 with no further non-zero digits. If any non-zero digit follows,
        // the value lies strictly past the halfway point and must be rounded
        // away from zero regardless of the chosen half rounding mode.
        $has_remainder = rtrim(substr($decimals, $precision + 1), '0') !== '';
        if ($relevant_decimal < 5) {
            $number = $rounded_down;
        } elseif ($relevant_decimal > 5 || $has_remainder) {
            $number = $rounded_up;
        } else {
            if ($mode == PHP_ROUND_HALF_UP) {
                $number = $rounded_up;
            } elseif ($mode == PHP_ROUND_HALF_DOWN) {
                $number = $rounded_down;
            } elseif ($mode == PHP_ROUND_HALF_EVEN) {
                $integer = bcmul($rounded_up, pow(10, $precision), 0);
                $number = bcmod($integer, '2') == 0 ? $rounded_up : $rounded_down;
            } elseif ($mode == PHP_ROUND_HALF_ODD) {
                $integer = bcmul($rounded_up, pow(10, $precision), 0);
                $number = bcmod($integer, '2') != 0 ? $rounded_up : $rounded_down;
            }
        }

        return $number;
    }

    /**
     * Compares the first number to the second number.
     *
     * @param string $first_number  The first number.
     * @param string $second_number The second number.
     * @param int $scale            The maximum number of digits after the
     *                              decimal place. Any digit after $scale will
     *                              be truncated.
     *
     * @return int 0 if both numbers are equal, 1 if the first one is greater,
     *             -1 otherwise.
     */
    public static function compare(string $first_number, string $second_number, int $scale = 6): int
    {
        $first_number = self::toDecimal($first_number);
        $second_number = self::toDecimal($second_number);
        return bccomp($first_number, $second_number, $scale);
    }

    /**
     * Trims the given number.
     *
     * By default bcmath returns numbers with the number of digits according
     * to $scale. This means that bcadd('2', '2', 6) will return '4.00000'.
     * Trimming the number removes the excess zeroes.
     *
     * @param string $number The number to trim.
     *
     * @return string The trimmed number.
     */
    public static function trim(string $number): string
    {
        if (strpos($number, '.') !== false) {
            // The number is decimal, strip trailing zeroes.
            // If no digits remain after the decimal point, strip it as well.
            $number = rtrim($number, '0');
            $number = rtrim($number, '.');
        }

        return $number;
    }

    /**
     * Writes the given numeric string as a plain decimal number.
     *
     * PHP converts small and large floats to strings with an exponent, e.g.
     * "1.0E-5". Such strings are numeric, but bcmath doesn't accept them.
     *
     * @param string $number The number.
     *
     * @return string The number, without an exponent and surrounding whitespace.
     *
     * @throws \InvalidArgumentException
     */
    public static function toDecimal(string $number): string
    {
        self::assertNumberFormat($number);
        $number = \trim($number);
        if (!preg_match('/^([+-]?)(\d*)\.?(\d*)e([+-]?\d+)$/i', $number, $matches)) {
            return $number;
        }
        [, $sign, $major, $minor, $exponent] = $matches;
        $exponent = (int) $exponent;
        // The exponents of floats are between -324 and 308.
        if (abs($exponent) > 400) {
            throw new \InvalidArgumentException(sprintf('The exponent of the provided value "%s" is out of range.', $number));
        }

        // Move the decimal point.
        if ($exponent >= 0) {
            $minor = str_pad($minor, $exponent, '0');
            $major .= substr($minor, 0, $exponent);
            $minor = substr($minor, $exponent);
        } else {
            $major = str_pad($major, -$exponent, '0', STR_PAD_LEFT);
            $minor = substr($major, $exponent) . $minor;
            $major = substr($major, 0, $exponent);
        }

        return $sign . ($major === '' ? '0' : $major) . ($minor === '' ? '' : '.' . $minor);
    }

  /**
   * Assert that the given number is a numeric string value.
   *
   * @param string $number The number to check.
   *
   * @throws \InvalidArgumentException
   */
  public static function assertNumberFormat(string $number)
  {
      if (!is_numeric($number)) {
          throw new \InvalidArgumentException(sprintf('The provided value "%s" is not a numeric value.', $number));
      }
  }

}

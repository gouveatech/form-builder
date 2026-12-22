<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Decimal;
use GouveaTech\Money\Currency;

/**
 * Amount of money in one currency. The value is a decimal string with exactly the currency's decimals
 * ("1234.50" for BRL); read it as a GouveaTech\Money\Money with ValidatedData::money() when gouveatech/money is
 * installed. Negative amounts are refused unless allowNegative() is used. No float is ever involved.
 */
final class MoneyField extends AbstractDecimalField
{
    /** Minor units of currencies whose scale is not 2, used when gouveatech/money is not installed. */
    private const KNOWN_SCALES = [
        'BHD' => 3, 'CLP' => 0, 'IQD' => 3, 'ISK' => 0, 'JOD' => 3, 'JPY' => 0, 'KRW' => 0, 'KWD' => 3,
        'LYD' => 3, 'OMR' => 3, 'PYG' => 0, 'TND' => 3, 'UGX' => 0, 'VND' => 0, 'XAF' => 0, 'XOF' => 0,
    ];

    private string $currency = 'BRL';

    public function __construct(string $name, string $currency = 'BRL')
    {
        $this->currency = self::checkCurrency($currency);
        parent::__construct($name);
    }

    public function type(): string
    {
        return 'money';
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function allowNegative(bool $allow = true): static
    {
        return $this->unsigned(!$allow);
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        if (is_object($value) && class_exists(\GouveaTech\Money\Money::class) && $value instanceof \GouveaTech\Money\Money) {
            if ($value->currency()->code() !== $this->currency) {
                throw new \GouveaTech\FormBuilder\Exception\InvalidStateException('The initial amount of "' . $this->name() . '" is in another currency.');
            }
            $value = $value->decimal();
        }

        return parent::displayValue($value, $locale);
    }

    protected function serverValue(string $canonical): string
    {
        return Decimal::fixed($canonical, $this->scaleDigits());
    }

    protected function display(string $canonical, string $separator): string
    {
        return Decimal::format($canonical, $this->scaleDigits(), $separator);
    }

    protected function defaultScale(): int
    {
        $scale = self::KNOWN_SCALES[$this->currency] ?? 2;
        if (class_exists(Currency::class)) {
            try {
                $scale = Currency::of($this->currency)->minorUnit();
            } catch (\Throwable) {
                // Unknown to gouveatech/money: keep the built-in scale.
            }
        }

        return min($scale, Decimal::MAX_SCALE);
    }

    protected function defaultNegative(): bool
    {
        return false;
    }

    private static function checkCurrency(string $currency): string
    {
        if (preg_match('/\A[A-Z]{3}\z/D', $currency) !== 1) {
            throw new InvalidDefinitionException('Currencies are ISO 4217 codes such as "BRL".');
        }

        return $currency;
    }
}

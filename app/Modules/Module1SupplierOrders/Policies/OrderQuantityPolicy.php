<?php
namespace App\Modules\Module1SupplierOrders\Policies;
// 📦 MODULE 1 | 🧠 Domain policy: which units must be ordered in whole numbers.
// Module 3 stores the unit as free text (hint: "kg, litres, pieces"), so only unambiguous counting words are
// classified. Every other unit keeps the existing rule (positive, at most two decimals) instead of being guessed.
class OrderQuantityPolicy
{
    public const COUNTABLE_UNITS = ['piece', 'pieces', 'pc', 'pcs', 'box', 'boxes'];

    public function isCountable(?string $unit): bool
    {
        return in_array(mb_strtolower(trim((string) $unit)), self::COUNTABLE_UNITS, true);
    }

    /** True when the quantity string has no fractional part (e.g. "12", "12.0", "12.00"). */
    public function isWholeNumber(string|int|float $quantity): bool
    {
        $text = is_string($quantity) ? trim($quantity) : number_format((float) $quantity, 2, '.', '');
        return (bool) preg_match('/^\d+(\.0+)?$/', $text);
    }

    public function violates(?string $unit, string|int|float $quantity): bool
    {
        return $this->isCountable($unit) && !$this->isWholeNumber($quantity);
    }

    public function message(?string $unit): string
    {
        return 'Quantity must be a whole number because this material is counted in '.trim((string) $unit).'.';
    }
}

<?php
namespace App\Modules\Module1SupplierOrders\Support;

use Illuminate\Contracts\Database\Query\Builder;

// 📦 MODULE 1 | 🔎 Support: user text is matched literally — % and _ are not SQL wildcards (escape character: !).
final class LikeSearch
{
    public static function contains(string $text): string { return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%'; }
    public static function where(Builder $query, string $column, string $text, bool $or = false): Builder
    {
        return $query->{$or ? 'orWhereRaw' : 'whereRaw'}($column." LIKE ? ESCAPE '!'", [self::contains($text)]);
    }
}

<?php
namespace App\Modules\Module1SupplierOrders\Support;

use Illuminate\Http\Request;

// 📦 MODULE 1 | ✅ Support: safe parsing of the Order Tracking query string. Malformed values (arrays, bad dates,
// unknown options) never reach the database or cause an HTTP 500: they are ignored and reported to the user.
final class OrderListingFilters
{
    public const STATUSES = ['Pending', 'Received', 'Cancelled', 'Voided'];
    public const SORTS = ['pending_first' => 'Pending First', 'newest' => 'Newest First', 'oldest' => 'Oldest First'];
    public const DEFAULT_SORT = 'pending_first';

    /** @return array{0: array, 1: list<string>} [filters, error messages] */
    public static function fromRequest(Request $request): array
    {
        $raw = $request->query(); $errors = [];
        $filters = ['q' => '', 'status' => '', 'supplier' => null, 'from' => null, 'to' => null, 'sort' => self::DEFAULT_SORT];
        $text = fn (string $key) => array_key_exists($key, $raw) && $raw[$key] !== '' && $raw[$key] !== null ? $raw[$key] : null;

        if (($v = $text('order_q')) !== null) {
            if (!is_string($v) || mb_strlen(trim($v)) > 100) { $errors[] = 'The search text must be plain text of at most 100 characters, so it was ignored.'; }
            else { $filters['q'] = trim($v); }
        }
        if (($v = $text('status')) !== null) {
            if (!is_string($v) || !in_array($v, self::STATUSES, true)) { $errors[] = 'The status filter is not valid, so it was ignored.'; } else { $filters['status'] = $v; }
        }
        if (($v = $text('supplier')) !== null) {
            if (!is_string($v) || !preg_match('/^[1-9][0-9]{0,9}$/', $v) || (int) $v > 4294967295) { $errors[] = 'The supplier filter is not valid, so it was ignored.'; } else { $filters['supplier'] = (int) $v; }
        }
        foreach (['from' => 'From date', 'to' => 'To date'] as $key => $label) {
            if (($v = $text($key)) === null) { continue; }
            if (!is_string($v) || !self::isDate($v)) { $errors[] = "$label must be a real date (YYYY-MM-DD), so it was ignored."; } else { $filters[$key] = $v; }
        }
        if ($filters['from'] && $filters['to'] && $filters['to'] < $filters['from']) {
            $errors[] = 'The To date cannot be earlier than the From date, so the date range was ignored.'; $filters['from'] = $filters['to'] = null;
        }
        if (($v = $text('sort')) !== null) {
            if (!is_string($v) || !array_key_exists($v, self::SORTS)) { $errors[] = 'The sort option is not valid, so the default order was used.'; } else { $filters['sort'] = $v; }
        }
        return [$filters, $errors];
    }

    /** Query-string parameters that reproduce these filters (used by pagination links and the reset check). */
    public static function toQuery(array $f): array
    {
        return array_filter([
            'order_q' => $f['q'] ?? '', 'status' => $f['status'] ?? '', 'supplier' => $f['supplier'] ?? null, 'from' => $f['from'] ?? null, 'to' => $f['to'] ?? null,
            'sort' => ($f['sort'] ?? self::DEFAULT_SORT) !== self::DEFAULT_SORT ? $f['sort'] : null,
        ], fn ($v) => $v !== null && $v !== '');
    }
    public static function active(array $f): bool { return self::toQuery(array_diff_key($f, ['sort' => 1])) !== []; }

    private static function isDate(string $v): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}

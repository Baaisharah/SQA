<?php
namespace App\Modules\Module2InventoryExpiry\Requests;
use Illuminate\Foundation\Http\FormRequest;
// 📅 MODULE 2 | ✅ Form Request: dessert production data only.
class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'item_name' => ['required', 'string', 'max:150'], 'category' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'production_date' => ['required', 'date_format:Y-m-d'],
            'expiry_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:production_date'],
            'storage_location' => ['required', 'string', 'max:120'],
        ];
    }
}

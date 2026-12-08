<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:64', Rule::unique('products', 'barcode')->ignore($this->route('product'))],
            'category' => ['sometimes', 'required', 'in:tiket_masuk,makanan,minuman,souvenir,baju_merchandise,produk_umkm'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'weekend_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'type' => ['sometimes', 'nullable', 'in:addon,pos'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'for_kasir_makanan' => ['sometimes', 'nullable', 'boolean'],
            'expired_date' => ['sometimes', 'nullable', 'date'],
        ];
    }
}

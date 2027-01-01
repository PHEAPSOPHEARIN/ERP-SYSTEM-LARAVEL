<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Api\V1\CrudController;
use App\Models\Product;
use App\Services\Inventory\ProductService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends CrudController
{
    public function __construct(private ProductService $products)
    {
        parent::__construct($products);
    }

    protected function rules(?Model $record): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($record)],
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:30',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'reorder_level' => 'required|integer|min:0',
        ] + ($record ? [] : ['opening_stock' => 'nullable|integer|min:0']);
    }

    public function adjust(Request $request, string $uuid): Product
    {
        $data = $request->validate(['qty' => 'required|integer|not_in:0', 'note' => 'required|string|max:255']);

        return $this->products->adjust($uuid, (int) $data['qty'], $data['note']);
    }
}

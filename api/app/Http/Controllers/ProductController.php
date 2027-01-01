<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends CrudController
{
    protected string $model = Product::class;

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

    protected function create(array $data): Model
    {
        $product = Product::create($data);
        if (! empty($data['opening_stock'])) {
            $product->moveStock((int) $data['opening_stock'], 'Opening stock');
        }

        return $product;
    }

    public function adjust(Request $request, int $id)
    {
        $data = $request->validate(['qty' => 'required|integer|not_in:0', 'note' => 'required|string|max:255']);

        return DB::transaction(function () use ($data, $id) {
            $product = Product::lockForUpdate()->findOrFail($id);
            abort_if($product->stock_qty + $data['qty'] < 0, 422, 'Stock cannot go below zero.');
            $product->moveStock((int) $data['qty'], 'Adjustment', $data['note']);

            return $product->fresh();
        });
    }
}

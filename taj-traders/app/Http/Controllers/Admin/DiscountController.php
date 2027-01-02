<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SitewideDiscount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscountController extends Controller
{
    public function index()
    {
        $products = Product::whereNotNull('sale_price')->orderBy('name')->paginate(20);

        $sitewide = SitewideDiscount::findOrFail(1);

        return view('admin.discounts.index', compact('products', 'sitewide'));
    }

    public function updateSitewide(Request $request)
    {
        $rules = [
            'percentage' => ['required', 'numeric', 'decimal:0,2', $request->boolean('enabled') ? 'gt:0' : 'min:0', 'max:100'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'enabled' => ['nullable', 'boolean'],
        ];
        if ($request->filled('starts_at')) {
            $rules['ends_at'][] = 'after:starts_at';
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($request, $data) {
            SitewideDiscount::whereKey(1)->lockForUpdate()->firstOrFail()->update([
                'enabled' => $request->boolean('enabled'),
                'percentage' => $data['percentage'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
            ]);
        });

        return redirect()->route('admin.discounts.index')->with('success', 'Site-wide discount updated.');
    }

    public function create()
    {
        return view('admin.discounts.form', ['product' => null, 'products' => Product::orderBy('name')->get()]);
    }

    public function edit(Product $product)
    {
        return view('admin.discounts.form', compact('product'));
    }

    public function store(Request $request)
    {
        $data = $this->validateSale($request, true);
        $this->saveSale($data['product_ids'] ?? [$data['product_id']], $data);

        return redirect()->route('admin.discounts.index')->with('success', 'Discount saved.');
    }

    public function update(Request $request, Product $product)
    {
        $this->saveSale([$product->id], $this->validateSale($request));

        return redirect()->route('admin.discounts.index')->with('success', 'Discount updated.');
    }

    public function destroy(Product $product)
    {
        $product->update(['sale_price' => null, 'sale_starts_at' => null, 'sale_ends_at' => null]);

        return redirect()->route('admin.discounts.index')->with('success', 'Discount removed.');
    }

    private function validateSale(Request $request, bool $chooseProduct = false): array
    {
        $rules = [
            'discount_type' => ['nullable', 'in:price,percentage'],
            'sale_price' => [$request->input('discount_type', 'price') === 'price' ? 'required' : 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'percentage' => [$request->input('discount_type') === 'percentage' ? 'required' : 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
            'sale_starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'sale_ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ];
        if ($request->filled('sale_starts_at')) {
            $rules['sale_ends_at'][] = 'after:sale_starts_at';
        }
        if ($chooseProduct) {
            $rules['product_ids'] = ['required_without:product_id', 'array', 'min:1'];
            $rules['product_ids.*'] = ['required', 'integer', 'distinct', 'exists:products,id'];
            $rules['product_id'] = ['required_without:product_ids', 'integer', 'exists:products,id'];
        }

        return $request->validate($rules);
    }

    private function saveSale(array $ids, array $data): void
    {
        DB::transaction(function () use ($ids, $data) {
            $products = Product::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            foreach ($products as $product) {
                $regularCents = (int) round((float) $product->price * 100);
                $percentage = ($data['discount_type'] ?? 'price') === 'percentage';
                $saleCents = $percentage
                    ? intdiv($regularCents * (10000 - (int) round((float) $data['percentage'] * 100)) + 5000, 10000)
                    : (int) round((float) $data['sale_price'] * 100);
                if ($saleCents >= $regularCents) {
                    throw ValidationException::withMessages([$percentage ? 'percentage' : 'sale_price' => "The discount must lower the price of {$product->name} by at least ₹0.01."]);
                }
                $product->update([
                    'sale_price' => sprintf('%d.%02d', intdiv($saleCents, 100), $saleCents % 100),
                    'sale_starts_at' => $data['sale_starts_at'] ?? null,
                    'sale_ends_at' => $data['sale_ends_at'] ?? null,
                ]);
            }
        });
    }
}

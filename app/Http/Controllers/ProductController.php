<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The product catalogue.
 *
 * Nothing here filters by business manually: every Product query already runs
 * through the BusinessScope, and route model binding resolves through it, so a
 * product belonging to another business is a 404 rather than a leak.
 */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        $products = Product::query()
            // `business` is eager loaded because priceLabel() formats money in
            // the tenant's currency; without it every row lazy loads the same one.
            ->with(['category', 'business'])
            // One aggregate for on-hand stock instead of a query per row.
            ->withStock()
            ->search($request->string('q')->toString())
            ->when(
                $request->filled('category'),
                fn ($query) => $query->where('category_id', $request->integer('category')),
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'category' => $request->integer('category'),
            ],
            'total' => Product::query()->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.create', [
            'product' => new Product,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        // business_id is filled by BelongsToBusiness from the current context.
        $product = Product::create($request->productAttributes());

        return redirect()
            ->route('products.index')
            ->with('status', "\"{$product->name}\" was added to the catalogue.");
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'onHand' => $product->onHand(),
            'recentMovements' => $product->stockMovements()
                ->with('user')
                ->latest('id')
                ->take(8)
                ->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->productAttributes());

        return redirect()
            ->route('products.index')
            ->with('status', "\"{$product->name}\" was updated.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        // Soft delete: past sales will still be able to reference the row.
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('status', "\"{$product->name}\" was removed from the catalogue.");
    }
}

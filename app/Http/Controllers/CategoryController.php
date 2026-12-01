<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Categories are small enough to create and delete from a single page — no
 * separate create/edit screens. The page is also where the product count per
 * category is visible, which is what people actually want to know.
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('categories.index', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('status', 'Category created.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        // Products survive: their category_id is set to null by the foreign key.
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('status', "\"{$category->name}\" was deleted. Its products are now uncategorised.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The supplier directory.
 *
 * Like products, nothing here filters by business by hand: the BusinessScope
 * does it, and route model binding resolves through the same scope, so another
 * business's supplier is a 404 rather than a leak.
 */
class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        // Only the two documented states are accepted; anything else means all.
        $status = $request->string('status')->toString();
        $status = in_array($status, ['active', 'inactive'], true) ? $status : '';

        $suppliers = Supplier::query()
            ->search($request->string('q')->toString())
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $status,
            ],
            'total' => Supplier::query()->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('suppliers.create', ['supplier' => new Supplier]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        // business_id is filled by BelongsToBusiness from the current context.
        $supplier = Supplier::create($request->supplierAttributes());

        return redirect()
            ->route('suppliers.index')
            ->with('status', "\"{$supplier->name}\" was added to your suppliers.");
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('suppliers.edit', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->supplierAttributes());

        return redirect()
            ->route('suppliers.index')
            ->with('status', "\"{$supplier->name}\" was updated.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        /*
         * Soft delete: purchases made from this supplier must still be able to
         * show who they came from, so the row stays and only disappears from
         * the directory.
         */
        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('status', "\"{$supplier->name}\" was removed from your suppliers.");
    }
}

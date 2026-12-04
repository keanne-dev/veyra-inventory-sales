<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\CurrentBusiness;
use App\Support\PurchaseRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Receiving purchases and looking back at them.
 *
 * There is no update route. A purchase is corrected by voiding it, which
 * removes its stock through the ledger and leaves the original receipt visible.
 */
class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Purchase::class);

        // Only the two documented states are accepted; anything else means all.
        $status = $request->string('status')->toString();
        $status = in_array($status, ['recorded', 'voided'], true) ? $status : '';

        $supplierId = (int) $request->input('supplier', 0);
        $supplierId = $supplierId > 0 ? $supplierId : 0;

        $purchases = Purchase::query()
            ->with(['supplier', 'user'])
            ->withCount('items')
            ->when($status === 'recorded', fn ($query) => $query->whereNull('voided_at'))
            ->when($status === 'voided', fn ($query) => $query->whereNotNull('voided_at'))
            ->when($supplierId > 0, fn ($query) => $query->where('supplier_id', $supplierId))
            ->latest('received_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $status,
                'supplier' => $supplierId,
            ],
            'total' => Purchase::query()->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Purchase::class);

        $business = app(CurrentBusiness::class)->getOrFail();
        $search = $request->string('q')->toString();

        /*
         * Only active suppliers are offered on a new purchase. Only active
         * products are receivable, and the same search box as the catalogue
         * keeps a long list manageable without pagination: a paginated order
         * form would lose quantities between pages.
         */
        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->withStock()
            ->where('is_active', true)
            ->search($search)
            ->orderBy('name')
            ->get();

        return view('purchases.create', [
            'suppliers' => $suppliers,
            'products' => $products,
            'search' => $search,
            'currency' => $business->currency,
        ]);
    }

    public function store(PurchaseRequest $request, PurchaseRecorder $recorder): RedirectResponse
    {
        $purchase = $recorder->record(
            actor: $request->user(),
            supplier: $request->supplier(),
            lines: $request->lineData(),
            note: $request->input('note') ?: null,
        );

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('status', "Purchase {$purchase->reference()} received. Stock and costs have been updated.");
    }

    public function show(Purchase $purchase): View
    {
        $this->authorize('view', $purchase);

        $purchase->load(['items.product', 'supplier', 'user', 'business']);

        return view('purchases.show', ['purchase' => $purchase]);
    }

    public function void(Request $request, Purchase $purchase, PurchaseRecorder $recorder): RedirectResponse
    {
        $this->authorize('void', $purchase);

        if ($purchase->isVoided()) {
            return redirect()
                ->route('purchases.show', $purchase)
                ->with('status', "Purchase {$purchase->reference()} is already voided.");
        }

        $recorder->void($purchase, $request->user());

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('status', "Purchase {$purchase->reference()} voided. Its stock has been removed.");
    }
}

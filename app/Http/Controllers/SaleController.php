<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Support\CurrentBusiness;
use App\Support\SaleRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The till: recording sales and looking back at them.
 *
 * There is no update route. A sale is corrected by voiding it, which restores
 * stock through the ledger and leaves the original visible.
 */
class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);

        // Only the two documented states are accepted; anything else means "all".
        $status = $request->string('status')->toString();
        $status = in_array($status, ['recorded', 'voided'], true) ? $status : '';

        $sales = Sale::query()
            // `business` formats money in the right currency; `user` names the seller.
            ->with(['business', 'user'])
            ->withCount('items')
            ->when($status === 'recorded', fn ($query) => $query->whereNull('voided_at'))
            ->when($status === 'voided', fn ($query) => $query->whereNotNull('voided_at'))
            ->latest('sold_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'statusFilter' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Sale::class);

        $business = app(CurrentBusiness::class)->getOrFail();
        $search = $request->string('q')->toString();

        /*
         * The till lists sellable products with their on-hand count loaded as
         * one aggregate. Inactive products are excluded: they are not for sale.
         * No pagination on purpose — a cart that spans pages loses quantities.
         */
        $products = Product::query()
            ->with(['category', 'business'])
            ->withStock()
            ->where('is_active', true)
            ->search($search)
            ->orderBy('name')
            ->get();

        return view('sales.create', [
            'products' => $products,
            'search' => $search,
            'currency' => $business->currency,
        ]);
    }

    public function store(SaleRequest $request, SaleRecorder $recorder): RedirectResponse
    {
        $sale = $recorder->record(
            actor: $request->user(),
            quantities: $request->itemQuantities(),
            note: $request->input('note') ?: null,
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', "Sale {$sale->reference()} recorded. Stock has been updated.");
    }

    public function show(Sale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load(['items.product', 'user', 'business']);

        return view('sales.show', ['sale' => $sale]);
    }

    public function void(Request $request, Sale $sale, SaleRecorder $recorder): RedirectResponse
    {
        $this->authorize('void', $sale);

        if ($sale->isVoided()) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('status', "Sale {$sale->reference()} is already voided.");
        }

        $recorder->void($sale, $request->user());

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', "Sale {$sale->reference()} voided. Its stock has been restored.");
    }
}

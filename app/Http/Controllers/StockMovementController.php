<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\StockMovementRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\CurrentBusiness;
use App\Support\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The stock ledger, read and written.
 *
 * There is no update or delete route, because movements are immutable. A wrong
 * entry is corrected by recording the opposite one — the history keeps both.
 */
class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        // Any member may read the ledger; only manager and above may write.
        $this->authorize('viewAny', Product::class);

        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->when(
                $request->filled('type'),
                fn ($query) => $query->where('type', $request->string('type')->toString()),
            )
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('stock.index', [
            'movements' => $movements,
            'types' => StockMovementType::cases(),
            'selectedType' => $request->string('type')->toString(),
            'timezone' => app(CurrentBusiness::class)->get()?->timezone ?? config('app.timezone'),
        ]);
    }

    public function store(StockMovementRequest $request, Product $product, StockLedger $ledger): RedirectResponse
    {
        $movement = $ledger->record(
            product: $product,
            type: $request->movementType(),
            delta: $request->delta(),
            actor: $request->user(),
            note: $request->input('note') ?: null,
        );

        $verb = $movement->quantity > 0 ? 'Received' : 'Removed';

        return redirect()
            ->route('products.edit', $product)
            ->with('status', sprintf(
                '%s %s %s of "%s".',
                $verb,
                number_format(abs($movement->quantity)),
                abs($movement->quantity) === 1 ? 'unit' : 'units',
                $product->name,
            ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\BusinessRequest;
use App\Models\Business;
use App\Support\CurrentBusiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Onboarding: the one screen a freshly registered account needs.
 *
 * Registration intentionally creates a user without a business, because a
 * business needs a name, a currency and a timezone that the sign-up form has
 * no business asking for. This is where those questions get answered.
 *
 * Creating a business is the only way to become its owner, so the membership
 * row is written in the same transaction — there is no window in which a
 * business exists without an owner.
 */
class BusinessController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->businesses()->exists()) {
            return $this->alreadyHasBusiness();
        }

        return view('business.create', [
            'currencies' => config('veyra.currencies'),
            'timezones' => config('veyra.timezones'),
        ]);
    }

    public function store(BusinessRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->businesses()->exists()) {
            return $this->alreadyHasBusiness();
        }

        $business = DB::transaction(function () use ($request, $user): Business {
            $business = Business::create($request->validated());

            // The creator is the owner; there is no other way to get the role.
            $business->members()->attach($user->getKey(), [
                'role' => Role::Owner->value,
            ]);

            return $business;
        });

        /*
         * Make the new business current immediately. Without this the redirect
         * would land on a dashboard that still resolves no tenant, and the
         * user would see their own business creation apparently do nothing.
         */
        $request->session()->put('business_id', $business->getKey());
        app(CurrentBusiness::class)->set($business);

        return redirect()
            ->route('dashboard')
            ->with('status', "\"{$business->name}\" is ready. Add your first product.");
    }

    /**
     * Switching between businesses is a separate feature. Until it exists,
     * sending a member back to the dashboard is kinder than letting them
     * create a business they have no way to navigate back to.
     */
    private function alreadyHasBusiness(): RedirectResponse
    {
        return redirect()
            ->route('dashboard')
            ->with('status', 'You already belong to a business. Switching between businesses is coming soon.');
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\CurrentBusiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards routes that need a business to mean anything.
 *
 * A freshly registered user has no business yet. Rather than letting the
 * product screen render an empty shell and 404 on every form submission, send
 * them straight to the screen that fixes it.
 *
 * Only the *absence* of a business is handled here. Whether the user's role
 * allows an action is the policy's job.
 */
final class EnsureCurrentBusiness
{
    public function __construct(private readonly CurrentBusiness $currentBusiness) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->currentBusiness->has()) {
            /*
             * No status flash: the onboarding screen already explains itself,
             * and a green "success" banner for a redirect would be misleading.
             */
            return redirect()->route('business.create');
        }

        return $next($request);
    }
}

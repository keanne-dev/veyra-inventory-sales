<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Laravel 11+ ships an empty base controller, so the authorization trait is
 * declared here explicitly. Every controller below relies on `$this->authorize`
 * to check policies before touching tenant data.
 */
abstract class Controller
{
    use AuthorizesRequests;
}

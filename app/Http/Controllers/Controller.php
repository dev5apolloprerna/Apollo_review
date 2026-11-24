<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    /** Customer tenant check — 404 (not 403) so record existence is never leaked across tenants. */
    protected function own($model): void
    {
        $user = auth('web')->user();
        abort_unless($user && $model && (int) $model->business_account_id === (int) $user->business_account_id, 404);
    }
}

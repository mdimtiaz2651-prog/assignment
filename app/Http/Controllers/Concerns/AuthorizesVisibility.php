<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

trait AuthorizesVisibility
{
    /**
     * Records outside the caller's visibility resolve as 404, never 403, so
     * the API does not confirm that somebody else's record exists.
     */
    protected function authorizeVisible(string $ability, Model $model): void
    {
        if (Gate::denies($ability, $model)) {
            abort(404);
        }
    }
}

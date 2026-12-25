<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Gate;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Authorize against a specific actor. Applicant routes must pass the applicant guard user;
     * Gate::authorize() would otherwise resolve the default "web" (HR) guard and deny the owner.
     */
    protected function authorizeFor(?Authenticatable $user, string $ability, mixed $arguments = []): void
    {
        abort_unless($user, 403);

        Gate::forUser($user)->authorize($ability, $arguments);
    }

    protected function allowsFor(?Authenticatable $user, string $ability, mixed $arguments = []): bool
    {
        return $user !== null && Gate::forUser($user)->allows($ability, $arguments);
    }
}

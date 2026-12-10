<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

class ValidateMobileApiCsrfToken extends ValidateCsrfToken
{
    /**
     * The mobile endpoints authenticate with credentials and return bearer tokens;
     * they do not use browser session cookies.
     *
     * @var list<string>
     */
    protected $except = [
        'api/mobile/auth/login',
        'api/mobile/auth/register',
    ];
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
  /**
   * Handle an incoming request.
   *
   * @param  Closure(Request): (Response)  $next
   */
  // app/Http/Middleware/SetLocale.php
  public function handle(Request $request, Closure $next)
  {
    app()->setLocale(
      $request->user()?->locale
        ?? $request->session()->get('locale', config('app.locale'))
    );

    return $next($request);
  }
}

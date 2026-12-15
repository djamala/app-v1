<?php

namespace App\Http\Middleware;

use App\Facades\Toast;
use App\Models\MoyenPaiement;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
  /**
   * The root template that is loaded on the first page visit.
   *
   * @var string
   */
  protected $rootView = 'app';

  /**
   * Determine the current asset version.
   */
  public function version(Request $request): ?string
  {
    return parent::version($request);
  }

  //
  // public function handle(Request $request, \Closure $next)
  // {
  //   app()->setLocale(
  //     $request->user()?->locale
  //       ?? $request->session()->get('locale', config('app.locale'))
  //   );

  //   return parent::handle($request, $next);
  // }

  /**
   * Define the props that are shared by default.
   *
   * @return array<string, mixed>
   */
  // public function share(Request $request): array
  // {
  //   return [
  //     ...parent::share($request),
  //     'auth' => [
  //       'user' => $request->user(),
  //       'permissions' => $request->user()
  //               ? $request->user()->getAllPermissions()->pluck('name')
  //               : [],
  //       'roles' => $request->user()
  //           ? $request->user()->getRoleNames()
  //           : [],
  //     ],
  //     'ziggy' => fn() => [
  //       ...(new Ziggy)->toArray(),
  //       'location' => $request->url(),
  //     ],
  //     'appName' => config('app.name'),
  //     'locale' => fn() => $request->user()?->locale
  //       ?? $request->session()->get('locale', config('app.locale')),
  //     'flash' => [
  //       'toasts' => fn() => Toast::all(),
  //     ],
  //   ];
  // }

  // public function share(Request $request): array
  // {
  //   $user = $request->user();

  //   return [
  //     ...parent::share($request),

  //     'auth' => [
  //       'user'        => $user,
  //       'permissions' => $user
  //         ? $user->getAllPermissions()->pluck('name')->values()->all()
  //         : [],
  //       'roles'       => $user
  //         ? $user->getRoleNames()->values()->all()
  //         : [],
  //     ],

  //     'ziggy' => fn() => [
  //       ...(new Ziggy)->toArray(),
  //       'location' => $request->url(),
  //     ],

  //     'appName' => config('app.name'),

  //     'locale' => fn() => $user?->locale
  //       ?? $request->session()->get('locale', config('app.locale')),

  //     'flash' => [
  //       'toasts' => fn() => Toast::all(),
  //     ],
  //   ];
  // }

  public function share(Request $request): array
  {
    $user = $request->user();

    return [
      ...parent::share($request),

      'auth' => [
        'user' => $user ? [
          ...$user->toArray(),
          'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
          'roles'       => $user->getRoleNames()->values()->all(),
        ] : null,
      ],

      'ziggy' => fn() => [
        ...(new Ziggy)->toArray(),
        'location' => $request->url(),
      ],
      'appName' => config('app.name'),
      'locale'  => fn() => $user?->locale
        ?? $request->session()->get('locale', config('app.locale')),
      'flash' => [
        'toasts' => fn() => Toast::all(),
      ],
       'moyensPaiement' => fn () => MoyenPaiement::query()
                ->where('actif', true)
                ->orderBy('ordre')
                ->get(['id', 'nom', 'icone', 'code'])
                ->map(fn ($m) => [
                    'id'    => $m->id,
                    'nom'   => $m->nom,
                    'icone' => $m->icone,
                    'code'  => $m->code,
                ])
                ->values()
                ->all(),
    ];
  }
}

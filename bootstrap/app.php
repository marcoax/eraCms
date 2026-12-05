<?php

use App\eraCms\Admin\Middleware\AdminAuthenticate;
use App\eraCms\Admin\Middleware\AdminImpersonate;
use App\eraCms\Admin\Middleware\SetLocaleAdmin;
use App\eraCms\Admin\Middleware\UseAdminIconSet;
use App\eraCms\Api\Admin\Middleware\AdminApiOperator;
use App\eraCms\Api\Support\JsonApiError;
use App\eraCms\Api\User\Middleware\UserApiActiveUser;
use App\eraCms\Domain\Website\Capability;
use App\eraCms\Middleware\ApiLocalization;
use App\eraCms\Middleware\CapabilityEnabled;
use App\eraCms\Middleware\SettingEnabled;
use App\eraCms\Middleware\UserCart;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\ValidateSignature;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Env;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath;
use Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Global middleware (from Kernel.php $middleware)
        $middleware->use([
            TrustProxies::class,
            HandleCors::class,
            PreventRequestsDuringMaintenance::class,
            ValidatePostSize::class,
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);

        // API middleware group - prepend Sanctum stateful middleware
        $middleware->api(prepend: [
            EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->statefulApi();
        $middleware->throttleApi();

        // Capability gates run before auth: a guest on a switched-off Capability goes home (404 when JSON is
        // expected) instead of to the login page, whether or not the login page itself is switched on.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, CapabilityEnabled::class);

        // The Admin API gate: a token of an operator, never a website user's token or session.
        $middleware->group('admin-api', [
            'auth:admin-api',
            AdminApiOperator::class,
        ]);

        $middleware->group('user-api-auth', [
            'auth:sanctum',
            UserApiActiveUser::class,
        ]);

        // Middleware aliases
        $middleware->alias([
            'auth' => Authenticate::class,
            'auth.basic' => AuthenticateWithBasicAuth::class,
            'auth.session' => AuthenticateSession::class,
            'cache.headers' => SetCacheHeaders::class,
            'can' => Authorize::class,
            'guest' => RedirectIfAuthenticated::class,
            'password.confirm' => RequirePassword::class,
            'signed' => ValidateSignature::class,
            'throttle' => ThrottleRequests::class,
            'verified' => EnsureEmailIsVerified::class,

            /*
            |--------------------------------------------------------------------------
            | EraCms-Custom Middleware
            |--------------------------------------------------------------------------
            */
            'adminauth' => AdminAuthenticate::class,
            'capability' => CapabilityEnabled::class,
            'setting' => SettingEnabled::class,
            'usercart' => UserCart::class,
            'setlocaleadmin' => SetLocaleAdmin::class,
            'adminimpersonate' => AdminImpersonate::class,
            'adminiconset' => UseAdminIconSet::class,

            /*
            |--------------------------------------------------------------------------
            | EraCms-Custom add-ons
            |--------------------------------------------------------------------------
            */
            'localize' => LaravelLocalizationRoutes::class,
            'localizationRedirect' => LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => LocaleSessionRedirect::class,
            'localeCookieRedirect' => LocaleCookieRedirect::class,
            'localeViewPath' => LaravelLocalizationViewPath::class,

            /*
            |--------------------------------------------------------------------------
            | EraCms ApiMiddleware
            |--------------------------------------------------------------------------
            */
            'localone' => ApiLocalization::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Don't flash sensitive fields
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
        ]);

        // API authentication exception handling
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/v1/*', 'api/admin/v1/*')) {
                return response()->json(['message' => 'Not authenticated'], 401);
            }
        });

        // JSON:API error objects on the V1 resource surface and on the Admin API.
        // Auth and user are RPC endpoints, not resources, so they keep the legacy shape
        // while the User API is on; switched off, their paths answer 404 as JSON:API like the rest.
        // Note: there is a single respond() slot per application — share this
        // closure rather than registering another one.
        $exceptions->respond(function (SymfonyResponse $response, Throwable $e, Request $request) {
            $isRpc = Capability::UserApi->enabled() && $request->is(
                'api/v1/auth', 'api/v1/auth/*',
                'api/v1/user', 'api/v1/user/*',
            );

            if (! $request->is('api/v1/*', 'api/admin/v1/*') || $isRpc || $response->getStatusCode() < 400) {
                return $response;
            }

            app()->setLocale(ApiLocalization::negotiateLocale($request));

            return JsonApiError::from($response, $e);
        });
    })->create();

$consoleEnvironment = $app->runningInConsole() ? new ArgvInput()->getParameterOption('--env') : null;
if (Env::get('APP_ENV') === 'demo' || $consoleEnvironment === 'demo') {
    // Laravel otherwise falls back to the working .env or skips it entirely when config is cached.
    $app->afterBootstrapping(LoadEnvironmentVariables::class, function (Application $app): void {
        if (Env::get('APP_ENV') !== 'demo' || $app->configurationIsCached() || is_file($app->getCachedRoutesPath())
            || $app->environmentFile() !== '.env.demo' || ! is_file($app->environmentFilePath()) || is_link($app->environmentFilePath())) {
            throw new RuntimeException('Demo startup refused: require .env.demo and no config/route caches.');
        }
    });
}

return $app;

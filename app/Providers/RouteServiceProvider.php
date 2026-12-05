<?php

namespace App\Providers;

use App\Models\AdminUser;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('admin-api', function (Request $request) {
            $operator = $request->user('admin-api');

            // Throttling precedes AdminApiOperator; Sanctum can still return a website session here.
            if (! $operator instanceof AdminUser) {
                throw new AuthenticationException(guards: ['admin-api']);
            }

            return Limit::perMinute((int) config('eraCms.api.routes.admin.rate_limit', 60))
                ->by('admin:'.$operator->getAuthIdentifier());
        });

        /*
         * 5 per minute per email + IP, like ThrottlesLogins on the web and admin logins, but every
         * request counts, successful ones included, and login, register and forgot share the budget.
         */
        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        // SEO Suggestion generations per admin user, per minute and per day, each one a paid call to the AI provider.
        RateLimiter::for('seo-suggestion', function (Request $request): array {
            $adminUser = $request->user('admin')?->getAuthIdentifier() ?? $request->ip();

            return [
                Limit::perMinute((int) config('eraCms.admin.seo_suggestion.rate_limit'))
                    ->by('admin:'.$adminUser)
                    ->response($this->generationLimitResponse('admin.seo_suggestion.rate_limited')),
                Limit::perDay((int) config('eraCms.admin.seo_suggestion.daily_limit'))
                    ->by('admin-day:'.$adminUser)
                    ->response($this->generationLimitResponse('admin.seo_suggestion.daily_limited')),
            ];
        });

        // Placeholder Content generations of the form button per admin user, counted apart from the SEO Suggestion ones.
        // Only the `ai` driver is a paid call: the local one is not limited.
        RateLimiter::for('placeholder-content', function (Request $request): array|Limit {
            if (config('eraCms.admin.placeholder_content.driver') !== 'ai') {
                return Limit::none();
            }

            $adminUser = $request->user('admin')?->getAuthIdentifier() ?? $request->ip();

            return [
                Limit::perMinute((int) config('eraCms.admin.placeholder_content.rate_limit'))
                    ->by('placeholder-content:'.$adminUser)
                    ->response($this->generationLimitResponse('admin.placeholder_content.rate_limited')),
                Limit::perDay((int) config('eraCms.admin.placeholder_content.daily_limit'))
                    ->by('placeholder-content-day:'.$adminUser)
                    ->response($this->generationLimitResponse('admin.placeholder_content.daily_limited')),
            ];
        });

        // Text Revisions per admin user, counted apart from the SEO Suggestion and Placeholder Content ones.
        RateLimiter::for('text-revision', function (Request $request): array {
            $adminUser = $request->user('admin')?->getAuthIdentifier() ?? $request->ip();

            return [
                Limit::perMinute((int) config('eraCms.admin.text_revision.rate_limit'))
                    ->by('text-revision:'.$adminUser)
                    ->response($this->generationLimitResponse('admin.text_revision.rate_limited')),
                Limit::perDay((int) config('eraCms.admin.text_revision.daily_limit'))
                    ->by('text-revision-day:'.$adminUser)
                    ->response($this->generationLimitResponse('admin.text_revision.daily_limited')),
            ];
        });
    }

    /**
     * The 429 answer of an AI generation limit, with its own translated message.
     *
     * @return Closure(Request, array<string, mixed>): JsonResponse
     */
    private function generationLimitResponse(string $message): Closure
    {
        return fn (Request $request, array $headers): JsonResponse => response()->json(
            ['message' => trans($message)],
            Response::HTTP_TOO_MANY_REQUESTS,
            $headers,
        );
    }
}

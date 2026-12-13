<?php

use App\Exceptions\CredentialUnavailable;
use App\Exceptions\InvalidMailConfiguration;
use App\Exceptions\MailUnavailable;
use App\Http\Middleware\AjaxFormResponse;
use App\Http\Middleware\InstallationSession;
use App\Http\Middleware\MobileResponseHeaders;
use App\Http\Middleware\RedirectToInstallation;
use App\Http\Middleware\RestoreRememberedMailbox;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('api')->group(base_path('routes/mobile.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(MobileResponseHeaders::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('mail.sign-in'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.settings.edit') : route('mail.inbox'));
        $middleware->trimStrings(except: ['db_password', 'admin_password', 'admin_password_confirmation']);
        $middleware->web(prepend: [RedirectToInstallation::class, InstallationSession::class], append: [RestoreRememberedMailbox::class, AjaxFormResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['relay_token', 'firebase_credentials', 'db_password', 'admin_password', 'admin_password_confirmation', 'code', 'code_verifier', 'refresh_token', 'token', 'client_secret']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mail/accounts', 'mail/accounts/*', 'oauth/token', 'oauth/revoke', '.well-known/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('mail/accounts', 'mail/accounts/*', 'api/mobile/*')) {
                return null;
            }
            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof ValidationException => 422,
                $exception instanceof CredentialUnavailable => 401,
                $exception instanceof MailUnavailable,
                $exception instanceof InvalidMailConfiguration => 503,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                $exception instanceof DomainException => 409,
                default => 500,
            };
            [$code, $message] = match ($status) {
                401 => $request->is('api/mobile/*') ? [$exception instanceof CredentialUnavailable ? 'ACCOUNT_REAUTHENTICATION_REQUIRED' : 'INVALID_TOKEN', $exception instanceof CredentialUnavailable ? 'Sign in again to reconnect this mailbox.' : 'A valid mobile access token is required.'] : ['AUTHENTICATION_REQUIRED', 'Sign in to access this mailbox.'],
                403 => $request->is('api/mobile/*') && $exception->getMessage() === 'insufficient_scope' ? ['INSUFFICIENT_SCOPE', 'The access token does not grant this operation.'] : ['ACCESS_DENIED', 'This mailbox operation is not allowed.'],
                404 => ['NOT_FOUND', 'The requested mailbox resource is unavailable.'],
                409 => ['STATE_CONFLICT', 'This resource changed. Refresh before trying again.'],
                422 => ['VALIDATION_FAILED', 'The submitted information is invalid.'],
                429 => ['RATE_LIMITED', 'Too many requests. Try again later.'],
                502 => ['MAIL_SERVER_UNAVAILABLE', 'The mail server could not complete this operation.'],
                503 => ['SERVICE_UNAVAILABLE', 'Kmail is not ready to complete this operation.'],
                default => ['INTERNAL_ERROR', 'Kmail could not complete this operation.'],
            };
            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [['code' => $code, 'message' => $message, 'retryable' => in_array($status, [429, 502, 503], true)]],
            ], $status, $headers);
        });
    })->create();

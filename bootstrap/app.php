<?php

use Carbon\Carbon;
use App\Enums\StatusCodesEnum;
use Illuminate\Foundation\Application;
use App\Console\Commands\RunInstructorPayoutsCommand;
use App\Http\Controllers\ApiController;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        RunInstructorPayoutsCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Throwable $exception, $request) {
            if ($request->is('api/*')) {
                $apiController = new ApiController();

                if ($exception instanceof ModelNotFoundException) {
                    return $apiController->notFoundResponse(__('messages.not_found'));
                }

                if ($exception instanceof NotFoundHttpException) {
                    return $apiController->notFoundResponse(__('messages.not_found'));
                }

                if ($exception instanceof AuthenticationException) {
                    return $apiController->unauthenticatedResponse();
                }

                if ($exception instanceof ThrottleRequestsException) {
                    $headers = $exception->getHeaders();

                    $retryAfter = 30;

                    if (isset($headers['X-RateLimit-Reset'])) {
                        $retryAfter = Carbon::now()
                            ->diffInMinutes(Carbon::parse($headers['X-RateLimit-Reset']));
                    } elseif (isset($headers['Retry-After'])) {
                        $retryAfter = (int) ceil(((int) $headers['Retry-After']) / 60);
                    }

                    return $apiController->resetResponse()
                        ->setError(
                            StatusCodesEnum::THROTTLE_ERROR->value,
                            __('auth.throttle', ['minutes' => $retryAfter])
                        )
                        ->setHttpCode(429)
                        ->response();
                }

                $debugData = [];

                if (config('app.debug')) {
                    $debugData = [
                        'line'  => $exception->getLine(),
                        'file'  => $exception->getFile(),
                        'trace' => $exception->getTraceAsString(),
                    ];
                }

                return $apiController->resetResponse()
                    ->setError(StatusCodesEnum::SERVER_ERROR->value, $exception->getMessage())
                    ->addResponseField('error_details', $debugData, config('app.debug'))
                    ->setHttpCode(500)
                    ->response();
            }

            if ($exception instanceof NotFoundHttpException) {
                return response()->view('404', [], 404);
            }

            return null;
        });
    })
    ->create();

<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $exception, Request $request) {
            if (
                $exception->getStatusCode() !== 419
                || !($exception->getPrevious() instanceof TokenMismatchException)
                || $request->expectsJson()
            ) return null;

            if ($request->routeIs('register.submit')) {
                $role = $request->input('role');
                $message = 'Your registration session expired. Please review the form and submit it again.';
                if (in_array($role, ['student', 'staff', 'admin'], true)) {
                    return redirect()->route('register', ['role' => $role])
                        ->withErrors(['session' => $message])
                        ->withInput($request->except(['_token', 'password', 'password_confirmation']));
                }

                return redirect()->route('roles', ['mode' => 'signup'])
                    ->withErrors(['session' => $message]);
            }

            $message = 'Your session expired before the form was submitted. Please sign in again if needed, then review and resubmit the form.';
            if ($request->routeIs('login.submit')) {
                $role = $request->input('role');
                if (in_array($role, ['student', 'staff', 'admin'], true)) {
                    return redirect()->route('login', ['role' => $role])
                        ->withErrors(['session' => $message]);
                }

                return redirect()->route('roles', ['mode' => 'login'])
                    ->withErrors(['session' => $message]);
            }

            if ($request->routeIs('admin.students.logbook.*')) {
                return redirect()->route('login', ['role' => 'admin'])
                    ->withErrors(['session' => $message]);
            }

            return redirect()->route('home')->withErrors(['session' => $message]);
        });
    })
    ->create();

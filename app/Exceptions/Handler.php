<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

class Handler
{
    public function renderJson(Throwable $e): JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            $response = $e->getResponse();

            if ($response instanceof JsonResponse) {
                return $response;
            }
        }

        if ($e instanceof TokenExpiredException) {
            return $this->error(401, 'Token has expired');
        }

        if ($e instanceof JWTException || $e instanceof AuthenticationException) {
            return $this->error(401, 'Unauthenticated');
        }

        if ($e instanceof ThrottleRequestsException) {
            return $this->error(429, 'Too many login attempts. Please try again after 15 minutes');
        }

        if ($e instanceof ValidationException) {
            $errors = [];

            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[] = [
                        'field' => $field,
                        'message' => $message,
                    ];
                }
            }

            return response()->json([
                'success' => false,
                'errors' => $errors,
            ], 400);
        }

        if ($e instanceof NotFoundHttpException) {
            $message = $e->getPrevious() instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                ? 'Post not found'
                : 'Not found';

            return $this->error(404, $message);
        }

        if ($e instanceof QueryException && $this->isDuplicateSlug($e)) {
            return $this->error(409, 'A post with this slug already exists');
        }

        if ($this->isDatabaseUnavailable($e)) {
            report($e);

            return $this->error(503, 'Database unavailable');
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $message = match ($status) {
                400 => 'Invalid JSON body',
                404 => 'Not found',
                405 => 'Method not allowed',
                default => 'Request failed',
            };

            return $this->error($status, $message);
        }

        report($e);

        return $this->error(500, 'Internal server error');
    }

    private function isDuplicateSlug(QueryException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062 && str_contains($e->getMessage(), 'slug');
    }

    private function isDatabaseUnavailable(Throwable $e): bool
    {
        if (! $e instanceof QueryException && ! $e instanceof PDOException) {
            return false;
        }

        $code = (int) ($e->errorInfo[1] ?? 0);

        if (in_array($code, [1044, 1045, 1049, 2002, 2003, 2006, 2013], true)) {
            return true;
        }

        $message = $e->getMessage();

        return str_contains($message, '[2002]')
            || str_contains($message, 'server has gone away')
            || str_contains($message, 'Connection refused');
    }

    private function error(int $status, string $message): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}

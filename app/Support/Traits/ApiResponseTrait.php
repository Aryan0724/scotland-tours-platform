<?php

declare(strict_types=1);

namespace App\Support\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\Response;

trait ApiResponseTrait
{
    /**
     * Return a clean JSON response.
     *
     * @param  array<string, mixed>|object  $data
     * @param  array<string, string>  $headers
     */
    protected function json(mixed $data = [], int $status = Response::HTTP_OK, array $headers = []): JsonResponse
    {
        return response()->json($data, $status, $headers);
    }

    /**
     * Return a 200 OK response with a payload or message.
     */
    protected function ok(mixed $data = [], ?string $message = null): JsonResponse
    {
        if (is_string($data)) {
            return $this->json(['message' => $data]);
        }

        if ($message !== null && is_array($data)) {
            return $this->json(array_merge(['message' => $message], $data));
        }

        return $this->json($data);
    }

    /**
     * Return a 201 Created response.
     */
    protected function created(mixed $data = [], ?string $message = null): JsonResponse
    {
        if (is_string($data)) {
            return $this->json(['message' => $data], Response::HTTP_CREATED);
        }

        if ($message !== null && is_array($data)) {
            return $this->json(array_merge(['message' => $message], $data), Response::HTTP_CREATED);
        }

        return $this->json($data, Response::HTTP_CREATED);
    }

    /**
     * Return a 404 Not Found response.
     */
    protected function notFound(string $message = 'Not Found'): JsonResponse
    {
        return $this->json(['message' => $message], Response::HTTP_NOT_FOUND);
    }

    /**
     * Return a 422 Unprocessable Content response.
     */
    protected function unprocessable(string $message, mixed $extra = null): JsonResponse
    {
        $payload = ['message' => $message];

        if (is_array($extra)) {
            $payload = array_merge($payload, $extra);
        }

        return $this->json($payload, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Return a 403 Forbidden response.
     */
    protected function forbidden(string $message = 'Forbidden'): JsonResponse
    {
        return $this->json(['message' => $message], Response::HTTP_FORBIDDEN);
    }

    /**
     * Return an error response with custom code.
     */
    protected function error(string $message, int $statusCode = Response::HTTP_BAD_REQUEST, mixed $extra = null): JsonResponse
    {
        $payload = ['message' => $message];

        if (is_array($extra)) {
            $payload = array_merge($payload, $extra);
        }

        return $this->json($payload, $statusCode);
    }

    /**
     * Return a standardized success JSON response envelope.
     *
     * @param  array<string, mixed>  $meta
     */
    protected function successResponse(
        mixed $data = null,
        string $message = 'Success',
        int $statusCode = Response::HTTP_OK,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if (! empty($meta)) {
            $payload['meta'] = $meta;
        }

        return $this->json($payload, $statusCode);
    }

    /**
     * Return a standardized paginated JSON response.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @param  class-string  $resourceClass
     */
    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        string $message = 'Success'
    ): JsonResponse {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceClass::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], Response::HTTP_OK);
    }
}

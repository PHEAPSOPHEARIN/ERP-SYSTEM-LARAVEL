<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CrudService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

abstract class CrudController extends Controller
{
    /** @var class-string<FormRequest> Validates both creating and changing. */
    protected string $request;

    /** @var class-string<JsonResource> */
    protected string $resource;

    public function __construct(private CrudService $crud) {}

    public function index(): AnonymousResourceCollection
    {
        return $this->resource::collection($this->crud->list());
    }

    public function store(): JsonResponse
    {
        return $this->resource::make($this->crud->create($this->validated()))->response()->setStatusCode(201);
    }

    public function update(string $uuid): JsonResource
    {
        // The record is checked before the input: a locked one is refused whatever was sent.
        $record = $this->crud->findMutable($uuid);

        return $this->resource::make($this->crud->update($record, $this->validated()));
    }

    public function destroy(string $uuid): Response
    {
        $this->crud->delete($uuid);

        return response()->noContent();
    }

    /**
     * Resolving the form request from the container is what runs its validation.
     *
     * @return array<string, mixed>
     */
    private function validated(): array
    {
        return app($this->request)->validated();
    }
}

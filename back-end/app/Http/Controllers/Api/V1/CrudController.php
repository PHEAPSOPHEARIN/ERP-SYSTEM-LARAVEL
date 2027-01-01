<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CrudService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

abstract class CrudController extends Controller
{
    public function __construct(private CrudService $crud) {}

    /**
     * @return array<string, mixed>
     */
    abstract protected function rules(?Model $record): array;

    public function index(): Collection
    {
        return $this->crud->list();
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->crud->create($request->validate($this->rules(null))), 201);
    }

    public function update(Request $request, string $uuid): Model
    {
        $record = $this->crud->findMutable($uuid);

        return $this->crud->update($record, $request->validate($this->rules($record)));
    }

    public function destroy(string $uuid): Response
    {
        $this->crud->delete($uuid);

        return response()->noContent();
    }
}

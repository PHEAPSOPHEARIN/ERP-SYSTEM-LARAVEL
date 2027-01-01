<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Shared list/create/update/delete for the simple records. */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    protected array $with = [];

    abstract protected function rules(?Model $record): array;

    public function index()
    {
        return $this->model::with($this->with)->latest('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null));
        $record = DB::transaction(fn () => $this->create($data));

        return response()->json($record->fresh($this->with), 201);
    }

    public function update(Request $request, int $id)
    {
        $record = $this->model::findOrFail($id);
        $this->ensureMutable($record);
        $record->update($this->prepare($request->validate($this->rules($record)), $record));

        return $record->fresh($this->with);
    }

    public function destroy(int $id)
    {
        $record = $this->model::findOrFail($id);
        $this->ensureMutable($record);

        try {
            $record->delete();
        } catch (QueryException $e) {
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }
            abort(409, 'This record is used by other records and cannot be deleted.');
        }

        return response()->noContent();
    }

    protected function create(array $data): Model
    {
        return $this->model::create($this->prepare($data, null));
    }

    protected function prepare(array $data, ?Model $record): array
    {
        return $data;
    }

    protected function ensureMutable(Model $record): void {}
}

<?php

namespace App\Services;

use App\Repositories\Repository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** List, create, change and delete for the simple records. */
abstract class CrudService
{
    public function __construct(protected Repository $records) {}

    public function list(): Collection
    {
        return $this->records->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Model
    {
        $record = DB::transaction(fn (): Model => $this->persist($this->prepare($data, null)));

        return $this->records->fresh($record);
    }

    /** The record, but only if its current state still allows changes. */
    public function findMutable(string $uuid): Model
    {
        $record = $this->records->findByUuid($uuid);
        $this->ensureMutable($record);

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Model $record, array $data): Model
    {
        $this->records->update($record, $this->prepare($data, $record));

        return $this->records->fresh($record);
    }

    public function delete(string $uuid): void
    {
        $record = $this->findMutable($uuid);

        try {
            $this->records->delete($record);
        } catch (QueryException $e) {
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }
            abort(409, 'This record is used by other records and cannot be deleted.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function persist(array $data): Model
    {
        return $this->records->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?Model $record): array
    {
        return $data;
    }

    protected function ensureMutable(Model $record): void {}
}

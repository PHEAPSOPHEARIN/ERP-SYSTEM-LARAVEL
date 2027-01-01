<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** The database queries every resource shares. */
abstract class Repository
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var array<int, string> Relations returned with the records. */
    protected array $with = [];

    public function all(): Collection
    {
        return $this->model::with($this->with)->latest('id')->get();
    }

    public function find(int $id): Model
    {
        return $this->model::findOrFail($id);
    }

    public function findByUuid(string $uuid): Model
    {
        return $this->model::where('uuid', $uuid)->firstOrFail();
    }

    /** Use inside a transaction: the row stays locked until it ends. */
    public function lock(int $id): Model
    {
        return $this->model::lockForUpdate()->findOrFail($id);
    }

    /**
     * @param  array<int, string>  $with
     */
    public function lockByUuid(string $uuid, array $with = []): Model
    {
        return $this->model::with($with)->lockForUpdate()->where('uuid', $uuid)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Model
    {
        return $this->model::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Model $record, array $data): Model
    {
        $record->update($data);

        return $record;
    }

    public function delete(Model $record): void
    {
        $record->delete();
    }

    public function fresh(Model $record): Model
    {
        return $record->fresh($this->with);
    }

    public function load(Model $record): Model
    {
        return $record->load($this->with);
    }

    public function count(): int
    {
        return $this->model::count();
    }
}

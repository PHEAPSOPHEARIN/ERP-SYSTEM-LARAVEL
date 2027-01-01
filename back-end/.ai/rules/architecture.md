# Architecture: Controller -> Service -> Repository

Every request follows `Route -> Controller -> Service -> Repository -> Model`.

| Layer | Does | Does not |
| --- | --- | --- |
| Controller (`app/Http/Controllers/Api/V1/<Module>`) | Take validated input, call a service, return an API Resource | Query or write the database, hold business rules |
| Form Request (`app/Http/Requests/Api/V1/<Module>`) | Validation rules | Business rules |
| Resource (`app/Http/Resources/Api/V1/<Module>`) | The JSON shape of a record, without a `data` wrapper | Queries (use `whenLoaded` for relations) |
| Service (`app/Services/<Module>`) | Business rules, transactions, calls to repositories and other services | Query or write through models directly, read the request |
| Repository (`app/Repositories/<Module>`) | All database queries and writes | Business rules, `abort()` |
| Model (`app/Models`) | Relations, casts, fillable | Queries or writes of its own |

- A new resource gets a route file in `routes/api/v1/<module>/`, plus a controller, form request, API resource, service and repository in the matching module folder.
- Simple create/update/delete resources extend `CrudController`, `CrudService` and `Repository`.

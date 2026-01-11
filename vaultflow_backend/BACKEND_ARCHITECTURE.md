# VaultFlow Backend Architecture Protocol

## Core Principles
1.  **Thin Controllers**: Controllers must NOT contain business logic. They are responsible only for:
    *   Validating Requests (via FormRequests)
    *   Transforming Input to DTOs (Data Transfer Objects)
    *   Calling Services
    *   Returning Standard Responses (`ResultResponse` or `ErrorResponse`)
2.  **Service Layer**: All business logic resides in Services. Services accept Models and DTOs, not Requests.
3.  **Typed Data**: Use `spatie/laravel-data` DTOs for passing data between Controllers and Services.
4.  **Standard Responses**: Always use `App\Responses\ResultResponse` for success and `ErrorResponse` for failures.

## Standard Pattern

### 1. Request (Validation)
`app/Http/Requests/Domain/StoreEntityRequest.php`
- Defines validation rules.
- returns `array`.

### 2. Data (DTO)
`app/Data/Domain/EntityData.php`
- Defines strict types.
- `public function __construct(...)`

### 3. Service (Business Logic)
`app/Services/Domain/EntityService.php`
- Contains business rules, calculations, and orchestration.
- CALLS Repositories (NOT Models directly).
- `create(User $user, EntityData $data): Entity`

### 4. Repository (Data Access)
`app/Repositories/Domain/EntityRepository.php`
- Encapsulates all Eloquent/DB queries.
- `create(array $data): Entity`
- `findByUser(User $user)`

### 5. Controller (Orchestration)
`app/Http/Controllers/Api/V1/EntityController.php`
- Injects Service.
- `store(StoreEntityRequest $request)`:
    - `$data = EntityData::from($request->validated());`
    - `$result = $this->service->create($user, $data);`
    - `return new ResultResponse($result);`

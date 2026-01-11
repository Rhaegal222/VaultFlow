---
description: API Scaffolder - Generate Backend API Endpoint (Laravel)
---

This workflow creates a new API endpoint in the VaultFlow Laravel backend.

## 1. Create Request DTO

### `app/Http/Requests/{Domain}/{Feature}Request.php`
```php
<?php

namespace App\Http\Requests\{Domain};

use Illuminate\Foundation\Http\FormRequest;

class {Feature}Request extends FormRequest
{
    public function authorize(): bool
    {
        return true; // or auth check
    }

    public function rules(): array
    {
        return [
            'field' => ['required', 'string', 'max:255'],
        ];
    }
}
```

## 2. Create Data Object (DTO)

### `app/Data/{Domain}/{Feature}Data.php`
```php
<?php

namespace App\Data\{Domain};

use Spatie\LaravelData\Data;

class {Feature}Data extends Data
{
    public function __construct(
        public string $field,
        // Add other typed properties
    ) {}
}
```

## 3. Create Repository

### `app/Repositories/{Domain}/{Feature}Repository.php`
```php
<?php

namespace App\Repositories\{Domain};

use App\Models\{Feature};
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class {Feature}Repository
{
    public function create(array $data): {Feature}
    {
        return {Feature}::create($data);
    }
    
    public function getByUser(User $user): Collection
    {
        return $user->features()->latest()->get();
    }
}
```

## 4. Create Service

### `app/Services/{Domain}/{Feature}Service.php`
```php
<?php

namespace App\Services\{Domain};

use App\Data\{Domain}\{Feature}Data;
use App\Repositories\{Domain}\{Feature}Repository;
use App\Models\{Feature};
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class {Feature}Service
{
    public function __construct(
        protected {Feature}Repository $repository
    ) {}

    public function create(User $user, {Feature}Data $data): {Feature}
    {
        // Add Business Logic Here
        return $this->repository->create([...$data->toArray(), 'user_id' => $user->id]);
    }
    
    public function getAll(User $user): Collection
    {
        return $this->repository->getByUser($user);
    }
}
```

## 5. Create Controller

### `app/Http/Controllers/Api/V1/{Domain}/{Feature}Controller.php`
```php
<?php

namespace App\Http\Controllers\Api\V1\{Domain};

use App\Data\{Domain}\{Feature}Data;
use App\Http\Controllers\Controller;
use App\Http\Requests\{Domain}\{Feature}Request;
use App\Services\{Domain}\{Feature}Service;
use App\Responses\ResultResponse;

class {Feature}Controller extends Controller
{
    public function __construct(
        protected {Feature}Service $service
    ) {}

    public function store({Feature}Request $request): ResultResponse
    {
        $data = {Feature}Data::from($request->validated());
        
        $result = $this->service->create($request->user(), $data);

        return new ResultResponse($result, __('feature.created'), 201);
    }
}
```

## 6. Create Resource (Optional)

### `app/Http/Resources/{Feature}Resource.php`
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class {Feature}Resource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'fieldName' => $this->field_name, // camelCase output
        ];
    }
}
```

## 7. Add Translations

### `lang/it/{feature}.php`
```php
<?php
return [
    'created' => 'Elemento creato con successo.',
    'updated' => 'Elemento aggiornato.',
    'deleted' => 'Elemento eliminato.',
    'not_found' => 'Elemento non trovato.',
];
```

### `lang/en/{feature}.php`
```php
<?php
return [
    'created' => 'Item created successfully.',
    'updated' => 'Item updated.',
    'deleted' => 'Item deleted.',
    'not_found' => 'Item not found.',
];
```

## 8. Register Routes

### `routes/api/v1/{domain}.php`
```php
<?php

use App\Http\Controllers\Api\V1\{Domain}\{Feature}Controller;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', '2fa.verified'])->group(function () {
    Route::apiResource('{features}', {Feature}Controller::class);
});
```

**Then include in** `routes/api.php`:
```php
require __DIR__.'/api/v1/{domain}.php';
```

## 9. Verification
// turbo
- Run tests: `docker exec vaultflow-backend php artisan test`
- Check routes: `docker exec vaultflow-backend php artisan route:list --path=api/v1/{feature}`

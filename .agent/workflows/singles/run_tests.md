---
description: Run Tests - Execute Backend and Frontend Test Suites
---

This workflow runs the complete test suite for VaultFlow.

## 1. Backend Tests (PHPUnit)

### Run All Tests
// turbo
```bash
docker exec vaultflow-backend php artisan test
```

### Run Specific Feature Tests
```bash
docker exec vaultflow-backend php artisan test --filter={FeatureName}
```

### Run with Coverage
```bash
docker exec vaultflow-backend php artisan test --coverage
```

## 2. Frontend Tests (Vitest)

### Run All Tests
// turbo
```bash
cd vaultflow_frontend
npm run test
```

### Run in Watch Mode
```bash
cd vaultflow_frontend
npm run test:watch
```

### Run with Coverage
```bash
cd vaultflow_frontend
npm run test:coverage
```

## 3. Build Verification
// turbo
```bash
cd vaultflow_frontend
npm run build
```

This ensures:
- TypeScript compiles without errors
- All imports resolve correctly
- No runtime syntax errors

## 4. Integration Tests

### API Endpoint Tests
```bash
docker exec vaultflow-backend php artisan test tests/Feature/Api/
```

### Auth Flow Tests
```bash
docker exec vaultflow-backend php artisan test tests/Feature/Auth/
```

## 5. Test Results Interpretation

| Exit Code | Meaning |
|-----------|---------|
| 0 | All tests passed |
| 1 | Some tests failed |
| 2 | Exception during run |

## 6. Troubleshooting

### "Database not found"
```bash
docker exec vaultflow-backend php artisan migrate:fresh --env=testing
```

### "Class not found"
```bash
docker exec vaultflow-backend composer dump-autoload
```

### Frontend build fails
```bash
cd vaultflow_frontend
rm -rf node_modules
npm install
```

---
description: Quality Assurance Full - Run complete code quality and test suite
---

This workflow runs a complete QA pipeline for VaultFlow.

## Workflows Included
1. `/singles/lint_fix` - Linting
2. `/singles/run_tests` - Tests
3. `/singles/build_frontend` - Build verification

---

## Step 1: Static Analysis

### TypeScript Check
// turbo
```bash
cd vaultflow_frontend
npx tsc --noEmit
```

### ESLint
// turbo
```bash
cd vaultflow_frontend
npm run lint
```

### PHP Analysis
// turbo
```bash
docker exec vaultflow-backend ./vendor/bin/pint --test
```

---

## Step 2: Unit Tests

### Frontend
// turbo
```bash
cd vaultflow_frontend
npm run test
```

### Backend
// turbo
```bash
docker exec vaultflow-backend php artisan test --testsuite=Unit
```

---

## Step 3: Feature Tests

### Backend Feature Tests
// turbo
```bash
docker exec vaultflow-backend php artisan test --testsuite=Feature
```

---

## Step 4: Build Verification
// turbo
```bash
cd vaultflow_frontend
npm run build
```

---

## Step 5: Protocol V7 Compliance

- [ ] All features use clean architecture
- [ ] Translations in feature locales (not core)
- [ ] UI components from @/core/ui
- [ ] Privacy mode support
- [ ] Dark mode support
- [ ] Offline functionality (if applicable)

---

## QA Report

| Category | Status |
|----------|--------|
| TypeScript | ⬜ |
| Lint | ⬜ |
| Unit Tests | ⬜ |
| Feature Tests | ⬜ |
| Build | ⬜ |
| Protocol V7 | ⬜ |

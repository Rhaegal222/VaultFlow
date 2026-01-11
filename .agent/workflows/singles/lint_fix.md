---
description: Code Quality - Lint and Fix Code Style Issues
---

This workflow runs linting and auto-fixes code style issues.

## 1. Frontend (TypeScript/React)

### Check for Issues
// turbo
```bash
cd vaultflow_frontend
npm run lint
```

### Auto-Fix Issues
// turbo
```bash
cd vaultflow_frontend
npm run lint -- --fix
```

### TypeScript Check
// turbo
```bash
cd vaultflow_frontend
npx tsc --noEmit
```

## 2. Backend (PHP/Laravel)

### Check with PHP-CS-Fixer
// turbo
```bash
docker exec vaultflow-backend ./vendor/bin/pint --test
```

### Auto-Fix
// turbo
```bash
docker exec vaultflow-backend ./vendor/bin/pint
```

### PHPStan Analysis (if available)
```bash
docker exec vaultflow-backend ./vendor/bin/phpstan analyse
```

## 3. Common Issues & Fixes

### TypeScript
| Issue | Fix |
|-------|-----|
| `any` type used | Replace with `unknown` or proper interface |
| Missing return type | Add explicit return type annotation |
| Unused import | Remove the import |

### React
| Issue | Fix |
|-------|-----|
| Missing key prop | Add unique `key` to list items |
| Missing dependency | Add to useEffect dependency array |
| Hardcoded color | Add `dark:` variant |

### PHP
| Issue | Fix |
|-------|-----|
| Missing typehint | Add parameter/return types |
| Unused import | Remove the `use` statement |
| Line length | Break into multiple lines |

## 4. Git Pre-commit

For automated linting, add to `.husky/pre-commit`:
```bash
npm run lint
```

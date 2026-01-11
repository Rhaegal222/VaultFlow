---
description: Pre-Deploy Pipeline - Complete verification before deployment
---

This workflow ensures the application is ready for deployment.

## Workflows Included
1. `/singles/lint_fix` - Code quality
2. `/singles/run_tests` - Test suite
3. `/singles/build_frontend` - Production build

---

## Step 1: Code Quality
// turbo
- Lint frontend: `cd vaultflow_frontend && npm run lint`
// turbo
- Lint backend: `docker exec vaultflow-backend ./vendor/bin/pint --test`

---

## Step 2: Test Suite
// turbo
- Frontend build check: `cd vaultflow_frontend && npm run build`
// turbo
- Backend tests: `docker exec vaultflow-backend php artisan test`

---

## Step 3: Security Audit

### Frontend
- [ ] No `console.log` in production code
- [ ] No hardcoded secrets
- [ ] All API calls use HTTPS

### Backend
- [ ] `.env` not committed
- [ ] CORS properly configured
- [ ] Rate limiting enabled

---

## Step 4: Performance Check

### Frontend
- [ ] Bundle size < 500KB gzipped
- [ ] No unused dependencies
- [ ] Images optimized

### Backend
- [ ] Database queries optimized
- [ ] Cache headers set
- [ ] Compression enabled

---

## Step 5: Final Build
// turbo
```bash
cd vaultflow_frontend
npm run build
```

---

## Deploy Checklist
- [ ] All tests passing
- [ ] No lint errors
- [ ] Environment variables configured
- [ ] Database migrations ready
- [ ] Backup taken
- [ ] Rollback plan documented

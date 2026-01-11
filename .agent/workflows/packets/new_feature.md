---
description: New Feature Pipeline - Scaffold and verify a new feature
---

This composite workflow guides complete feature implementation in VaultFlow.

## Workflows Included
1. `/singles/scaffold_feature` - Frontend module structure
2. `/singles/scaffold_api` - Backend API (if cloud-enabled)
3. `/singles/localize_feature` - Translations
4. `/singles/run_tests` - Verification

---

## Phase 1: Planning

1. Define feature scope and requirements
2. Identify if feature needs backend API (Premium features only)
3. List required UI components (check `@/core/ui` first!)

---

## Phase 2: Frontend Scaffolding

Create directory structure:
```
vaultflow_frontend/src/features/{Feature}/
├── domain/types.ts
├── infrastructure/api.ts (if cloud)
├── application/use{Feature}.ts
├── locales/it.ts
├── locales/en.ts
├── presentation/pages/{Feature}Page.tsx
└── index.ts
```

---

## Phase 3: Localization

1. Create `locales/it.ts` and `locales/en.ts`
2. Import in `src/core/i18n/translations.ts`
3. Use `t()` in all components

---

## Phase 4: Backend (If Required)

1. **Request & DTO**: Create in `app/Http/Requests/` and `app/Data/`
2. **Repository**: Create in `app/Repositories/` for data access
3. **Service**: Create in `app/Services/` (injects Repository)
4. **Controller**: Create in `app/Http/Controllers/Api/V1/` (injects Service)
5. **Provider Interface** (if external integrations): 
   - Create interface in `app/Contracts/`
   - Create implementations in `app/Services/{Domain}/Providers/`
   - Register binding in `app/Providers/AppServiceProvider.php`
6. Add translations in `lang/it/` and `lang/en/`
7. Register routes in `routes/api/v1/`

> [!IMPORTANT]
> Always use Repository for data access and Provider interfaces for external services (AI, Payment, Notifications).

---

## Phase 5: Verification
// turbo
- Frontend build: `cd vaultflow_frontend && npm run build`
// turbo
- Backend tests: `docker exec vaultflow-backend php artisan test`

---

## Completion Checklist
- [ ] Feature structure follows Protocol V7
- [ ] All strings localized (IT + EN)
- [ ] Uses core/ui components
- [ ] Dark mode supported
- [ ] Privacy mode considered
- [ ] Works offline (if applicable)
- [ ] Build passes
- [ ] Tests pass

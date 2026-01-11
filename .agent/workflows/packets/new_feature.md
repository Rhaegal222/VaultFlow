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

## Phase 4: Backend (If Required)

1. Create Request & DTO (`app/Data/...`)
2. Create Repository (`app/Repositories/...`)
3. Create Service (`app/Services/...`)
4. Create Controller (injects Service)
5. Add translations in `lang/it/` and `lang/en/`
6. Register routes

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

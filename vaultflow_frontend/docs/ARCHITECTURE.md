# VaultFlow Frontend Architecture

## Overview

VaultFlow Frontend follows **Protocol V7 Clean Architecture** with features as the primary organizational unit.

---

## Folder Structure

```
vaultflow_frontend/src/
├── core/                     # Shared core utilities
│   ├── ui/                   # Shared UI components (Button, Card, Modal...)
│   └── i18n/                 # Internationalization config
├── features/                 # Feature modules (Clean Architecture)
│   ├── dashboard/
│   ├── assets/
│   ├── budget/
│   ├── funds/
│   ├── garage/
│   ├── strategy/
│   ├── analytics/
│   ├── income/
│   ├── transactions/
│   ├── debt/
│   ├── tax/
│   ├── landing/             # Public landing pages
│   └── sync/
├── components/              # Legacy shared components
├── context/                 # React contexts
├── services/                # Business services
├── shared/                  # Shared utilities
│   └── utils/
├── hooks/                   # Shared hooks
└── App.tsx                  # Root routing
```

---

## ⛔ DEPRECATED PATTERNS

> [!CAUTION]
> The following patterns are **DEPRECATED** and MUST NOT be used:

| Pattern | Status | Replacement |
|---------|--------|-------------|
| `src/pages/` folder | ❌ DELETED | `features/{name}/presentation/pages/` |
| `@pages/*` import alias | ❌ REMOVED | `./features/{name}` |
| Top-level page components | ❌ FORBIDDEN | Feature page components |

---

## ✅ CORRECT PATTERNS

### Page Components

Pages MUST be located inside their feature:

```
features/{feature}/presentation/pages/{Feature}Page.tsx
```

**Example:**
```
features/budget/presentation/pages/BudgetPage.tsx
features/garage/presentation/pages/GaragePage.tsx
```

### Feature Structure

Every feature MUST follow this structure:

```
{feature}/
├── domain/
│   └── types.ts              # Interfaces, DTOs
├── application/
│   └── use{Feature}.ts       # Custom hooks
├── presentation/
│   ├── pages/
│   │   └── {Feature}Page.tsx # Page component
│   ├── components/           # Feature components
│   └── index.ts              # Presentation barrel
├── locales/
│   ├── it.ts
│   └── en.ts
└── index.ts                  # Feature barrel
```

### Import Patterns

```typescript
// ✅ CORRECT - Import from feature barrel
import { DashboardPage } from './features/dashboard';
import { BudgetPage } from './features/budget';

// ❌ WRONG - Don't use @pages
import Budget from '@pages/Budget'; // DON'T DO THIS

// ❌ WRONG - Don't import from deep paths in App.tsx
import BudgetPage from './features/budget/presentation/pages/BudgetPage';
```

---

## Routing (App.tsx)

All routes should import pages from feature barrels:

```tsx
// Feature imports
import { DashboardPage } from './features/dashboard';
import { BudgetPage } from './features/budget';
import { FundsPage } from './features/funds';

// Routes
<Route path="/app" element={<Layout />}>
  <Route index element={<DashboardPage />} />
  <Route path="budget" element={<BudgetPage />} />
  <Route path="funds" element={<FundsPage />} />
</Route>
```

---

## Barrel Export Pattern

### Feature `index.ts`

```typescript
// Export from presentation
export * from './presentation';
export * from './domain/types';
export { use{Feature} } from './application/use{Feature}';
```

### Presentation `index.ts`

```typescript
// Export page
export { default as {Feature}Page } from './pages/{Feature}Page';
// Export components
export { default as {Feature}Widget } from './components/{Feature}Widget';
```

---

## Config Aliases

Available aliases in `vite.config.ts` and `tsconfig.json`:

| Alias | Path |
|-------|------|
| `@/` | `./src/` |
| `@components/*` | `./src/components/*` |
| `@context/*` | `./src/context/*` |
| `@hooks/*` | `./src/hooks/*` |
| `@services/*` | `./src/services/*` |
| `@types` | `./src/types` |
| `@constants` | `./src/constants` |

> [!WARNING]
> `@pages/*` alias has been **REMOVED** and MUST NOT be added back.

---

## When Creating New Features

1. Use `/scaffold_feature` workflow
2. Create feature in `src/features/{name}/`
3. Add page to `presentation/pages/{Name}Page.tsx`
4. Export page in `presentation/index.ts`
5. Export page in feature `index.ts`
6. Add route in `App.tsx` importing from feature barrel
7. Run `npm run build` to verify

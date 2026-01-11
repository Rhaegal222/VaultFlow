---
description: Feature Scaffolder - Generate Frontend Feature Module (Protocol V7)
---

This workflow creates a new Frontend Feature Module following Protocol V7 Clean Architecture.

> [!CAUTION]
> **DEPRECATED PATTERN**: NEVER create pages in `src/pages/` folder.
> ALL pages MUST be inside `src/features/{feature}/presentation/pages/`.
> The `src/pages/` folder has been removed and MUST NOT be recreated.

## 1. Create Directory Structure

Target: `vaultflow_frontend/src/features/{FeatureName}/`

```
{FeatureName}/
├── domain/
│   ├── types.ts              # Interfaces, DTOs, constants
│   └── constants.ts          # Feature-specific constants (optional)
├── infrastructure/
│   └── api.ts                # API endpoints (if cloud-enabled)
├── application/
│   └── use{Feature}.ts       # Custom Hook (state + logic)
├── locales/
│   ├── it.ts                 # Italian translations
│   └── en.ts                 # English translations
├── presentation/
│   ├── pages/
│   │   └── {Feature}Page.tsx # Main page component
│   ├── components/           # Feature-specific components
│   └── index.ts              # Presentation barrel export
├── routes.tsx                # Route definitions
└── index.ts                  # Feature barrel export
```

## 2. Domain Layer (Required)

### `domain/types.ts`
```typescript
export interface {Feature}Data {
  id: string;
  // ... define your types
}

export type {Feature}Status = 'active' | 'inactive';

// Use shared primitives for common types
// import { Frequency } from '../../core/domain/base';
```

## 3. Localization (Required)

### `locales/it.ts`
```typescript
export const it = {
  {feature}: {
    title: "Titolo Feature",
    // ... translations
  }
};
```

### `locales/en.ts`
```typescript
export const en = {
  {feature}: {
    title: "Feature Title",
    // ... translations
  }
};
```

**Then import in** `src/core/i18n/translations.ts`:
```typescript
import { it as {feature}It } from '@/features/{feature}/locales/it';
import { en as {feature}En } from '@/features/{feature}/locales/en';
// Spread in resources...
```

## 4. Component Reuse (Protocol V7 Critical!)

**Mandatory Rules:**
1. **Check `@/core/ui` FIRST** - Never create duplicate Button, Card, Input, etc.
2. **Use shared components**: Import from `@/core/ui` for all standard UI elements
3. **Feature-specific only**: Create local components ONLY if tightly coupled to this feature

Available shared components:
- Button, Card, Input, InputCurrency
- Select, SelectGrouped, Toggle, Checkbox
- ModalLayout, ModalFooter, FeatureHeader
- EmptyState, InfoBox, ProgressBar

## 5. Presentation Layer

### `presentation/pages/{Feature}Page.tsx`
```typescript
import { useTranslation } from 'react-i18next';
import { Button, Card } from '@/core/ui';
import { use{Feature} } from '../../application/use{Feature}';

const {Feature}Page = () => {
  const { t } = useTranslation();
  const { data, isLoading } = use{Feature}();

  return (
    <div className="container mx-auto p-4">
      <h1 className="text-2xl font-bold dark:text-white">
        {t('{feature}.title')}
      </h1>
      {/* ... */}
    </div>
  );
};

export default {Feature}Page;
```

### `presentation/index.ts` (Barrel)
```typescript
export { default as {Feature}Page } from './pages/{Feature}Page';
// Export other presentation components...
```

## 6. Feature Barrel Export

### `index.ts`
```typescript
export * from './presentation';
export * from './domain/types';
export { use{Feature} } from './application/use{Feature}';
```

## 7. App.tsx Routing

After creating the feature, add the route in `src/App.tsx`:

```typescript
// Import routes from feature barrel
import { {feature}Routes } from './features/{feature}';

// In useRoutes array:
{
  path: 'app',
  element: <DashboardLayout />,
  children: [
    ...{feature}Routes,
    // other routes
  ]
}
```

> [!WARNING]
> Do NOT use `@pages/*` alias - it doesn't exist anymore.
> Always import pages from `./features/{feature}` barrel.

## 8. Compliance Checklist

- [ ] **Structure**: All required folders created
- [ ] **Page Location**: Page in `features/{feature}/presentation/pages/`
- [ ] **Types**: `domain/types.ts` with proper interfaces
- [ ] **Localization**: Both `it.ts` and `en.ts` present
- [ ] **Translations imported**: Added to `translations.ts`
- [ ] **Components**: Used `@/core/ui` for standard UI
- [ ] **Dark Mode**: All colors have `dark:` variants
- [ ] **Privacy Mode**: Uses `usePrivacy()` for sensitive data
- [ ] **TypeScript**: Strict mode, no `any` types
- [ ] **Barrel Export**: `index.ts` exports public API
- [ ] **Routing**: `routes.tsx` created and exported, added to `App.tsx`
- [ ] **Circular Deps**: NO imports from `src/types` or `src/index`. Use `@core` or relative paths.

## 9. Verification
// turbo
- Build check: `cd vaultflow_frontend && npm run build`


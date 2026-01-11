---
description: Localization Workflow - Add or Audit Feature Translations
---

This workflow ensures a feature is properly localized following Protocol V7.

## 1. Feature Locale Structure

Each feature MUST have its own locale files:
```
src/features/{feature}/locales/
├── it.ts    # Italian translations
└── en.ts    # English translations
```

## 2. Create Locale Files

### `locales/it.ts`
```typescript
export const it = {
  {feature}: {
    // Page titles
    title: "Titolo Pagina",
    subtitle: "Sottotitolo descrittivo",
    
    // Actions
    action_save: "Salva",
    action_cancel: "Annulla",
    action_delete: "Elimina",
    
    // Messages
    success_created: "Elemento creato con successo",
    error_generic: "Si è verificato un errore",
    
    // Form labels
    field_name: "Nome",
    field_description: "Descrizione",
  }
};
```

### `locales/en.ts`
```typescript
export const en = {
  {feature}: {
    title: "Page Title",
    subtitle: "Descriptive subtitle",
    
    action_save: "Save",
    action_cancel: "Cancel",
    action_delete: "Delete",
    
    success_created: "Item created successfully",
    error_generic: "An error occurred",
    
    field_name: "Name",
    field_description: "Description",
  }
};
```

## 3. Import in translations.ts

Edit `src/core/i18n/translations.ts`:
```typescript
// Add imports at top
import { it as {feature}It } from '@/features/{feature}/locales/it';
import { en as {feature}En } from '@/features/{feature}/locales/en';

// Spread in resources
export const resources = {
  it: {
    translation: {
      ...{feature}It,
      // ... other features
    }
  },
  en: {
    translation: {
      ...{feature}En,
      // ... other features
    }
  }
};
```

## 4. Usage in Components

```typescript
import { useTranslation, Trans } from 'react-i18next';

const MyComponent = () => {
  const { t } = useTranslation();
  
  return (
    <div>
      <h1>{t('{feature}.title')}</h1>
      
      {/* For HTML content */}
      <Trans
        i18nKey="{feature}.html_content"
        components={{ bold: <strong /> }}
      />
    </div>
  );
};
```

## 5. Audit Existing Feature

To audit an existing feature for hardcoded strings:

// turbo
1. Search for hardcoded Italian text:
   `grep -rn "\"[A-Z][a-z].*\"" src/features/{feature}/ --include="*.tsx"`

2. Identify strings missing translations

3. Add missing keys to locale files

4. Replace hardcoded strings with `t()` calls

## 6. Compliance Checklist

- [ ] Both `it.ts` and `en.ts` exist
- [ ] Keys are structured logically (group by context)
- [ ] Translations imported in `translations.ts`
- [ ] No hardcoded visible strings in components
- [ ] HTML content uses `<Trans>` component
- [ ] Error messages are localized
- [ ] Form labels are localized

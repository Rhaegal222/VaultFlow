# Core UI Components

> **Stato:** Versione 0.3.0-alpha

## 1. Panoramica

La libreria **Core UI** fornisce componenti riutilizzabili con supporto light/dark theme, accessibility e styling consistente. Tutti i componenti supportano sia modalità chiara che scura.

---

## 2. Componenti Disponibili

### Input Components

| Componente      | Descrizione                    |
| :-------------- | :----------------------------- |
| `Button`        | Pulsante con varianti e colori |
| `Input`         | Campo testo standard           |
| `InputCurrency` | Input valuta con simbolo       |
| `Select`        | Dropdown selezione             |
| `SelectGrouped` | Dropdown con gruppi            |
| `Checkbox`      | Checkbox con label             |
| `Toggle`        | Switch on/off                  |

### Layout Components

| Componente      | Descrizione                      |
| :-------------- | :------------------------------- |
| `Card`          | Container base                   |
| `ModalLayout`   | Layout modale standard           |
| `ModalFooter`   | Footer modale con azioni         |
| `OffCanvas`     | Pannello laterale slide-in       |
| `FeatureHeader` | Header pagina con icona e azioni |

### Display Components

| Componente    | Descrizione               |
| :------------ | :------------------------ |
| `EmptyState`  | Stato vuoto con messaggio |
| `InfoBox`     | Box informativo           |
| `ProgressBar` | Barra progresso animata   |
| `Stepper`     | Step indicator            |
| `Breadcrumb`  | Navigazione breadcrumb    |
| `ContextMenu` | Menu contestuale          |

### Specialized

| Componente          | Descrizione              |
| :------------------ | :----------------------- |
| `FinanceCard`       | Card per dati finanziari |
| `ConfigurationCard` | Card per configurazioni  |
| `CurrencySelector`  | Selezione valuta         |

---

## 3. Button Component

### Props

```typescript
interface ButtonProps {
  variant?: "primary" | "secondary" | "danger" | "ghost";
  color?: "blue" | "purple" | "emerald" | "rose" | "slate" | "amber";
  size?: "sm" | "md" | "lg";
  loading?: boolean;
  icon?: ReactNode;
  fullWidth?: boolean;
  circle?: boolean;
}
```

### Esempi

```tsx
<Button variant="primary" color="emerald">Salva</Button>
<Button variant="secondary">Annulla</Button>
<Button variant="ghost" icon={<Plus />} />
```

---

## 4. FeatureHeader Component

Header standardizzato per le pagine feature.

### Props

```typescript
interface FeatureHeaderProps {
  icon: ReactNode;
  title: string;
  subtitle?: ReactNode;
  color: "emerald" | "blue" | "purple" | "rose" | "amber";
  actions?: ReactNode;
}
```

### Esempio

```tsx
<FeatureHeader
  icon={<TrendingUp />}
  title="Entrate"
  subtitle="Gestisci le tue fonti di reddito"
  color="emerald"
  actions={<Button>Aggiungi</Button>}
/>
```

---

## 5. Theme Support

Tutti i componenti supportano light/dark mode tramite classi Tailwind:

```css
/* Light mode */
bg-white border-slate-200 text-slate-900

/* Dark mode */
dark:bg-slate-900 dark:border-slate-800 dark:text-white
```

---

## 6. Import

```tsx
import {
  Button,
  Input,
  Select,
  ModalLayout,
  FeatureHeader,
  EmptyState,
} from "@/core/ui";
```

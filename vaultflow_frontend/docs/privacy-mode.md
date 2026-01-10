# Privacy Mode

> **Stato:** Versione 0.3.0-alpha

## 1. Panoramica

La funzionalità **Privacy Mode** permette di nascondere temporaneamente tutti i valori monetari nell'interfaccia, utile quando si utilizza l'app in luoghi pubblici.

---

## 2. Funzionamento

Quando attivo, tutti gli importi vengono sostituiti con `••••••`:

| Stato     | Visualizzazione |
| :-------- | :-------------- |
| Disattivo | `€ 1.234,56`    |
| Attivo    | `€ ••••••`      |

---

## 3. Implementazione

### Context

```typescript
// src/context/PrivacyContext.tsx
interface PrivacyContextType {
  isPrivacyMode: boolean;
  togglePrivacy: () => void;
}
```

### Persistenza

- Stato salvato in `sessionStorage` come `vf_privacy_mode`
- Esportato nel file .vaultflow come `privacyMode: boolean`
- Ripristinato all'import sessione

### Utilizzo

```tsx
import { usePrivacy } from "@/context/PrivacyContext";
import { formatCurrency } from "@/shared/utils";

const Component = () => {
  const { isPrivacyMode } = usePrivacy();

  return <span>{formatCurrency(amount, "it", "EUR", isPrivacyMode)}</span>;
};
```

---

## 4. Toggle UI

Il toggle è posizionato nell'header principale accanto al theme toggle.

```tsx
import { PrivacyToggle } from "@/components/PrivacyToggle";

<PrivacyToggle />;
```

---

## 5. Componenti Integrati

I seguenti componenti supportano privacy mode:

- Dashboard widgets
- Asset cards
- Income cards
- Funds display
- Analytics charts
- Strategy page

---

## 6. Note

- Il toggle NON nasconde i grafici (solo i valori testuali)
- Lo stato è **per sessione** di default
- Può essere persistito con il file .vaultflow

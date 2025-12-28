# Modulo: Garage

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Garage** gestisce i veicoli di proprietà e i relativi costi ricorrenti: bollo, assicurazione, revisione e manutenzione. I costi vengono normalizzati a mensili per alimentare i calcoli di budget e strategia.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                          GARAGE MODULE                          │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → Vehicle, VehicleCost                    │
│  locales/             → Traduzioni IT/EN                        │
├─────────────────────────────────────────────────────────────────┤
│  GarageList.tsx       → Lista veicoli                           │
│  GarageWidget.tsx     → Widget dashboard compatto               │
│  VehicleCard.tsx      → Card singolo veicolo                    │
│  VehicleModal.tsx     → Modale CRUD veicolo                     │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

### `VehicleCost`

```typescript
interface VehicleCost {
  tax: number; // Bollo annuale
  insurance: number; // Assicurazione
  insuranceFreq?: Frequency; // Frequenza (default ANNUAL)
  inspection: number; // Revisione
  maintenance: number; // Manutenzione/Imprevisti
  maintenanceFreq?: Frequency; // Frequenza manutenzione
}
```

### `Vehicle`

```typescript
interface Vehicle {
  id: string;
  name: string; // es. "Mercedes W168 A160"
  plate?: string; // Targa
  value?: number; // Valore stimato
  costs: VehicleCost;
}
```

---

## 4. Componenti

### `VehicleCard.tsx`

Card che visualizza un veicolo con breakdown dei costi.

| Prop      | Tipo         | Descrizione       |
| :-------- | :----------- | :---------------- |
| `vehicle` | `Vehicle`    | Dati veicolo      |
| `onEdit`  | `() => void` | Callback modifica |

### `VehicleModal.tsx`

Modale completo per creazione/modifica/eliminazione veicolo.

| Prop       | Tipo         | Descrizione                     |
| :--------- | :----------- | :------------------------------ |
| `isOpen`   | `boolean`    | Stato apertura                  |
| `onClose`  | `() => void` | Callback chiusura               |
| `vehicle?` | `Vehicle`    | Veicolo da modificare (se edit) |

### `GarageWidget.tsx`

Widget compatto per Dashboard con totale costi mensili.

| Prop       | Tipo        | Descrizione   |
| :--------- | :---------- | :------------ |
| `vehicles` | `Vehicle[]` | Lista veicoli |

---

## 5. Logica Interna e Hooks

- **State:** Form state in `VehicleModal.tsx`.
- **Context:** `useFinance()` → `configuration.profile.vehicles[]`.
- **Calcoli:**
  - Costo mensile = Σ(normalizeToMonthly(cost, frequency))
  - Frequenze supportate: MONTHLY, ANNUAL, BIENNIAL (revisione)

---

## 6. Esempio d'uso

```tsx
import { VehicleCard, VehicleModal } from "@/features/garage";

const Garage = () => {
  const { configuration } = useFinance();
  const [editVehicle, setEditVehicle] = useState<Vehicle | null>(null);

  return (
    <>
      {configuration.profile.vehicles.map((v) => (
        <VehicleCard key={v.id} vehicle={v} onEdit={() => setEditVehicle(v)} />
      ))}
      <VehicleModal
        isOpen={!!editVehicle}
        onClose={() => setEditVehicle(null)}
        vehicle={editVehicle}
      />
    </>
  );
};
```

---

## 7. Stato Alpha e Debito Tecnico

- [x] **Completato:**
  - CRUD veicoli completo
  - Supporto frequenze multiple per ogni costo
  - Sincronizzazione con Sinking Funds (fondo Auto)
  - Localizzazione IT/EN
- [ ] **Limitazioni:**
  - Manca tracking scadenze (bollo, assicurazione)
  - Nessun promemoria/notifica
- [ ] **TODO v0.3.0:**
  - Calendario scadenze veicoli
  - Storico manutenzioni
  - Link a transazioni (pagamento bollo, ecc.)

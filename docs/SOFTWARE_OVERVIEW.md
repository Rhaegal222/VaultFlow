# VaultFlow - Panoramica Tecnica

> **Versione:** 0.5.0-alpha | **Protocollo:** V7

## Indice

1. [Principi Architetturali](#principi-architetturali)
2. [Tier di Abbonamento](#tier-di-abbonamento)
3. [Integrazione Cloud & Professionisti](#integrazione-cloud--professionisti)
4. [Moduli Applicativi](#moduli-applicativi)
5. [Security & Privacy](#security--privacy)

---

## Principi Architetturali

### Core Philosophy

- **Stateless**: Nessun database lato server per i dati finanziari dell'utente
- **Privacy-First**: I dati rimangono sotto il controllo dell'utente
- **Client-First**: Tutte le funzionalità core funzionano offline
- **Cloud = Enhancement**: Il backend è opzionale, per funzionalità premium

### Stack Tecnico

| Layer      | Tecnologia                              |
| ---------- | --------------------------------------- |
| Frontend   | React 19, TypeScript 5.8, Vite 7        |
| Mobile App | Flutter 3.x, Dart, iOS + Android        |
| Backend    | Laravel 11, PHP 8.3, PostgreSQL 17      |
| Real-time  | Laravel Reverb (WebSockets)             |
| Auth       | Laravel Sanctum (Bearer Token)          |
| Container  | Docker Compose (Dev), Dockerfile (Prod) |

## Modello di Monetizzazione

### Filosofia

> **Gratuito tutto ciò che non costa. A pagamento solo i costi esterni.**

| Tipo                    | Esempi                             | Monetizzazione        |
| ----------------------- | ---------------------------------- | --------------------- |
| **Zero costi**          | Storage locale, calcoli client, UI | Gratuito + Ads curate |
| **Costi server**        | Sync multi-device, backup cloud    | Premium               |
| **Costi API**           | Real-time quotes, FCM push         | Premium               |
| **Costi professionali** | Consulenza fiscale, validazione    | Expert                |

### Advertising Policy

- **Solo finanza**: Pubblicità relative a investimenti, broker, strumenti finanziari
- **Non invasive**: Banner discreti, no popup, no tracciamento dati finanziari
- **Opt-out**: Gli utenti Premium/Expert non vedono pubblicità

---

## Tier di Abbonamento

### 1. Free Tier (Stateless Core)

**Target**: Privacy Purists, utenti base

- Funzionamento 100% Client-Side
- Storage: LocalStorage o file `.vaultflow` su Google Drive dell'utente
- **Nessun dato passa per i server VaultFlow**
- Crittografia AES-256 opzionale

**Features incluse**:

- Modulo Asset & Conti
- Modulo Garage (W168, scadenze, manutenzione)
- Fondi & Obiettivi (Sinking Funds)
- Budget Operativo
- Protocollo Mensile (Bancomat Inverso)
- Google Drive Sync (dati su GDrive utente)

### 2. Premium Tier (Cloud Plus)

**Target**: Power Users, multi-device

**Costo**: €4.99/mese

- Sincronizzazione multi-device via Laravel API
- Push Notifications (FCM) per scadenze Garage (manutenzione, bollo)
- Elaborazione server-side di report PDF complessi
- Analytics avanzate (Year-over-Year, benchmark)
- Backup automatico crittografato (AES-256)
- WebSocket real-time per sync istantaneo

### 3. Expert Tier (Professional Bridge)

**Target**: Freelance, Professionisti, PMI

**Costo**: €12.99/mese

- **Accountant Access**: Token temporanei per commercialisti
- **Tax Compliance**: Calcolo tasse normativa italiana
- **F24 Auto-Fill**: Predisposizione dati fiscali
- **Collaborative Mode**: Chat protetta con consulente
- **Deductibility AI**: Suggerimenti automatici detraibilità

---

## Integrazione Cloud & Professionisti

### Collaborazioni Professionali

Il modulo **Tax** e **Expert** prevede l'integrazione di logiche validate da:

| Figura                 | Ruolo                                   |
| ---------------------- | --------------------------------------- |
| **Commercialisti**     | Categorizzazione deducibile delle spese |
| **Broker/Advisor**     | Analisi portafogli asset                |
| **Consulenti Fiscali** | Validazione calcoli F24                 |

### Flusso Expert

```
┌─────────────┐         ┌─────────────┐         ┌─────────────┐
│   Utente    │────────►│  VaultFlow  │────────►│Commercialista│
│   Expert    │  Token  │   Backend   │  Export │   Portal    │
└─────────────┘         └─────────────┘         └─────────────┘
```

---

## Moduli Applicativi

| Modulo        | Piano        | Descrizione                             |
| ------------- | ------------ | --------------------------------------- |
| **Assets**    | Free         | Gestione conti, liquidità, investimenti |
| **Garage**    | Free         | Costi veicoli, scadenze, manutenzione   |
| **Funds**     | Free         | Sinking funds, obiettivi risparmio      |
| **Budget**    | Free         | Spese variabili, abbonamenti            |
| **Strategy**  | Free         | Protocollo mensile, surplus             |
| **Sync**      | Free/Premium | GDrive (Free) / Backend (Premium)       |
| **Analytics** | Premium      | Report avanzati, YoY, benchmark         |
| **Tax**       | Expert       | Calcolo tasse, F24, detraibilità        |
| **Expert**    | Expert       | Collaborazione commercialista           |

---

## Security & Privacy

### Crittografia Dati

| Livello         | Metodo                        |
| --------------- | ----------------------------- |
| File locale     | AES-256-GCM (password utente) |
| Trasmissione    | HTTPS/TLS 1.3                 |
| Backend storage | AES-256 at-rest               |

### Privacy Guarantees

- **Free Tier**: Zero dati su server VaultFlow
- **Premium/Expert**: Dati crittografati, chiave utente
- **GDPR Compliant**: Export e cancellazione dati
- **No Analytics Tracking**: Nessun telemetry sui dati finanziari

---

## Documentazione Correlata

- [Protocol V7 Guide](../vaultflow_frontend/docs/protocol-v7-guide.md)
- [Backend Integration](../vaultflow_frontend/docs/backend-integration.md)
- [Mobile App Implementation Plan](./MOBILE_APP_IMPLEMENTATION_PLAN.md)

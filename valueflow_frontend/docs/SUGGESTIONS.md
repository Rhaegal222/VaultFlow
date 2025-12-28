# VaultFlow - Suggerimenti e Miglioramenti

> Documento di raccolta idee per futuri sviluppi, organizzato per modulo.
> **Ultimo aggiornamento:** 28 Dicembre 2025

---

## 📊 Analytics

### Nuove Funzionalità

- [ ] **Year-over-year comparison** - Confronto metriche tra anni diversi
- [ ] **Drill-down charts** - Click su categoria per vedere dettaglio transazioni
- [ ] **Budget vs Actual** - Confronto budget impostato vs spese reali
- [ ] **PDF monthly report** - Report automatico mensile scaricabile
- [ ] **Custom date range** - Selezione date arbitrarie oltre preset
- [ ] **Savings Rate Tracker** - Widget per tracciare % risparmio nel tempo
- [ ] **Trend Analysis** - Grafici trend Net Worth (3/6/12 mesi)
- [ ] **Category Breakdown** - Pie charts top spending categories

### Miglioramenti

- [ ] Smoother animations su grafici
- [ ] Tooltip più informativi
- [ ] Grafici full-screen mode

---

## 💳 Transactions

### Nuove Funzionalità

- [ ] **OFX/QIF import** - Supporto formati bancari alternativi
- [ ] **Split transactions** - Dividere una transazione in più categorie
- [ ] **Recurring transactions** - Template per transazioni ricorrenti
- [ ] **Bank sync API** - Integrazione diretta con Open Banking
- [ ] **Receipt attachment** - Allegare foto scontrini
- [x] **Search & filter** - Ricerca avanzata per descrizione/importo/data
- [ ] **Bulk categorization** - Categorizza multiple transazioni insieme

### Miglioramenti

- [ ] Regole di auto-categorizzazione personalizzabili
- [ ] Merge duplicati intelligente
- [ ] Export transazioni filtrate

---

## 🏦 Assets

### Nuove Funzionalità

- [ ] **Historical balance chart** - Grafico evoluzione saldo per asset
- [ ] **Multi-currency support** - Conversione automatica valute
- [ ] **Interest calculator** - Proiezione interessi composti
- [ ] **Asset groups** - Raggruppamento per istituto/tipo
- [ ] **Reconciliation** - Match transazioni con saldo bancario

### Miglioramenti

- [ ] Drag & drop riordinamento
- [ ] Quick balance update inline

---

## 💰 Income

### Nuove Funzionalità

- [ ] **Income tracking** - Checkbox "ricevuto" con data effettiva
- [ ] **Late income alerts** - Notifica se entrata non riceve entro data
- [ ] **Income history** - Storico entrate per mese
- [ ] **Bonus projection** - Stima tredicesima/quattordicesima

### Miglioramenti

- [ ] Visualizza ammontare annualizzato più prominente
- [ ] Collegamento automatico a transazioni importate

---

## 📋 Budget

### Nuove Funzionalità

- [ ] **Rollover budgets** - Budget non speso passa al mese successivo
- [ ] **Weekly view** - Visualizzazione budget settimanale
- [ ] **Category targets** - Obiettivo risparmio per categoria
- [ ] **Spending alerts** - Notifica quando si supera soglia
- [ ] **One-off Expenses** - Gestione spese una tantum

### Miglioramenti

- [ ] Grafici comparativi mese su mese
- [ ] Suggerimenti ottimizzazione budget

---

## 🎯 Funds

### Nuove Funzionalità

- [ ] **Goal milestones** - Milestone intermedi per grandi obiettivi
- [ ] **Auto-allocation** - Allocazione automatica da entrate
- [ ] **Withdrawal tracking** - Traccia prelievi dal fondo
- [ ] **Fund sharing** - Condividi progresso obiettivo

### Miglioramenti

- [ ] Progress bar animata
- [ ] Stima data completamento più precisa

---

## 🚗 Garage

### Nuove Funzionalità

- [ ] **Service reminders** - Promemoria manutenzione programmata
- [ ] **Fuel tracking** - Tracciamento rifornimenti e consumi
- [ ] **Insurance expiry alert** - Alert scadenza assicurazione
- [ ] **Total cost of ownership** - Calcolo costo totale possesso

### Miglioramenti

- [ ] Foto veicolo
- [ ] Documenti allegati (libretto, assicurazione)

---

## 💳 Debt

### Nuove Funzionalità

- [ ] **Payoff strategies** - Snowball vs Avalanche calculator
- [ ] **Extra payment sim** - Simulatore pagamenti extra
- [ ] **Interest tracker** - Visualizza interessi pagati vs capitale
- [ ] **Debt-free countdown** - Countdown giorni a debt-free

### Miglioramenti

- [ ] Grafici evoluzione debito
- [ ] Integrazione con proiezioni Analytics

---

## 🧾 Tax

### Nuove Funzionalità

- [ ] **Tax estimation** - Stima imposte dovute
- [ ] **Deductible tracker** - Tag transazioni deducibili
- [ ] **Document storage** - Archivio documenti fiscali
- [ ] **F24 generator** - Generazione modelli F24

### Miglioramenti

- [ ] Calendario scadenze più interattivo
- [ ] Notifiche push scadenze

---

## 🎯 Strategy

### Nuove Funzionalità

- [ ] **Templates library** - Libreria strategie predefinite
- [ ] **Conditional steps** - Step condizionali (se X allora Y)
- [ ] **Auto-execution** - Esecuzione automatica step semplici
- [ ] **Strategy sharing** - Condividi strategia con altri utenti

### Miglioramenti

- [ ] Drag & drop riordinamento step
- [ ] Progress percentage più granulare

---

## 🎨 UI/UX Generale

### Nuove Funzionalità

- [ ] **Onboarding wizard** - Tutorial primo avvio guidato
- [ ] **Keyboard shortcuts** - Navigazione da tastiera
- [ ] **PWA install** - Installazione come app nativa
- [x] **Offline mode** - Funzionamento offline completo
- [ ] **Widgets home** - Widget personalizzabili homepage
- [ ] **Multi-language** - DE, ES, FR support
- [ ] **Regional Formats** - Formati data/numero configurabili
- [x] **Custom Date & Time Pickers** - Componenti nativi sostituiti con UI personalizzata

### Miglioramenti

- [ ] Transizioni più fluide
- [ ] Loading states più eleganti
- [ ] Error handling più user-friendly
- [ ] Accessibility migliorata (WCAG 2.1)

---

## 🔒 Sicurezza

### Nuove Funzionalità

- [ ] **Biometric lock** - FaceID/TouchID
- [ ] **Auto-lock timeout** - Blocco automatico inattività
- [x] **Backup encryption** - Crittografia backup cloud
- [ ] **2FA** - Autenticazione due fattori

---

## ☁️ Sincronizzazione & Backend

### Implementato

- [x] **Google Drive sync** - Sync automatico su Drive
- [x] **Multi-device** - Accesso da più dispositivi
- [x] **Conflict resolution** - Gestione conflitti modifica
- [x] **Backend Laravel** - API REST con Sanctum auth
- [x] **Protocol V7** - Architettura feature-based decoupled

### Da Implementare

- [ ] **iCloud / Dropbox sync** - Supporto provider alternativi
- [ ] **Auto-sync Timer** - Background sync ogni N minuti
- [ ] **Cloud Vault Format** - Formato ottimizzato e crittografato
- [ ] **Offline Queue** - Coda operazioni da sincronizzare
- [ ] **Subscription Tiers** - UI gestione abbonamenti
- [ ] **Push Notifications** - FCM per alert real-time
- [ ] **WebSocket Updates** - Aggiornamenti in tempo reale (Reverb)

---

## Priorità Suggerite

| Priorità | Feature                     | Impatto | Note                  |
| :------- | :-------------------------- | :------ | :-------------------- |
| 🔴 Alta  | Subscription UI             | Alto    | Monetizzazione        |
| 🔴 Alta  | Backend Sync API            | Alto    | Multi-device premium  |
| 🔴 Alta  | Cloud Encryption            | Alto    | Sicurezza dati        |
| 🟡 Media | Year comparison             | Medio   | Analytics enhancement |
| 🟡 Media | PDF reports                 | Medio   | Export professionale  |
| 🟡 Media | Rollover budgets            | Medio   | Richiesta comune      |
| 🟡 Media | Auto-sync Timer             | Medio   | UX improvement        |
| 🟡 Media | Push Notifications (FCM)    | Medio   | Engagement            |
| 🟢 Bassa | PWA support                 | Basso   | Nice to have          |
| 🟢 Bassa | Multi-language (DE, ES, FR) | Basso   | Espansione mercato    |

# Cloud Sync Module - Documentazione

> **Versione:** 1.0 | **Stato:** ✅ Completo (Beta)

## Indice

1. [Panoramica](#panoramica)
2. [Architettura](#architettura)
3. [Componenti Chiave](#componenti-chiave)
4. [Flusso Dati](#flusso-dati)
5. [Sicurezza e Privacy](#sicurezza-e-privacy)

---

## Panoramica

Il modulo **Cloud Sync** abilita la sincronizzazione dei dati di VaultFlow tra diversi dispositivi utilizzando **Google Drive** come storage personale dell'utente.

**Caratteristiche Principali:**

- 📂 **Storage Personale**: I dati risiedono nel Google Drive dell'utente (cartella `VaultFlow`), non sui nostri server.
- 🔄 **Sincronizzazione Manuale/Auto**: Upload e download del file JSON di backup.
- ⚔️ **Risoluzione Conflitti**: Rilevamento di modifiche concorrenti tramite timestamp.
- 📱 **Multi-Device**: Accesso e ripristino sessione da qualsiasi dispositivo tramite "Login with Drive".

---

## Architettura

Il sistema segue l'architettura feature-based del progetto, ma agisce trasversalmente come un Service Provider.

### Struttura File

```
src/services/cloud/
├── cloudService.ts        # Interfaccia astratta CloudProvider
├── googleDriveProvider.ts # Implementazione concreta (Google Drive API v3)
├── googleTypes.ts         # Definizioni TypeScript per GIS e GAPI
└── SyncContext.tsx        # Context React per gestione stato sync
```

### Stack Tecnologico

- **Google Identity Services (GIS)**: Per autenticazione OAuth2 (Client-side flow).
- **Google Drive API v3**: Per operazioni su file e cartelle.
- **Context API**: `SyncContext` per esporre stato e funzioni alla UI.

---

## Componenti Chiave

### 1. GoogleDriveProvider (`src/services/cloud/`)

Classe singleton che implementa l'interfaccia `CloudProvider`.

- **Auth**: Gestisce il token OAuth2 tramite popup (`tokenClient`).
- **FileOps**:
  - `uploadFile`: Crea o aggiorna `vaultflow_data.json`.
  - `downloadFile`: Scarica il contenuto grezzo.
  - `listBackups`: Cerca backup esistenti nella cartella dedicata.
- **Folder Management**: Assicura l'esistenza della cartella `VaultFlow` nella root del Drive.

### 2. SyncContext

Gestisce lo stato reattivo della sincronizzazione:

- **Stato**: `IDLE` | `SYNCING` | `ERROR` | `CONFLICT`.
- **Config**: Gestisce `clientId`, `autoSync`, `lastSyncTime`.
- **Logica**:
  - `connect(clientId)`: Avvia flusso auth.
  - `sync()`: Esegue upload se locale > cloud, o download viceversa (con logica conflitti).
  - `loadFromCloud()`: Usato nel Landing per il ripristino rapido.

### 3. UI Components

- **StepCloud (`src/components/modals/configuration/`)**: Step nel wizard di configurazione iniziale.
- **CloudConnectModal (`src/components/modals/`)**: Modale di gestione accessibile dall'header.
- **LandingGate (`src/pages/`)**: Integrazione "Accedi con Drive".

---

## Flusso Dati

### 1. Connessione

1. Utente inserisce Google Client ID.
2. `GoogleDriveProvider` inizializza GIS/GAPI scripts.
3. Popup OAuth chiede permesso scope `drive.file` (accesso solo ai file creati dall'app).
4. Al successo, recuperiamo profilo utente per la UI.

### 2. Sincronizzazione

1. **Check**: Confronta `lastModified` locale vs cloud.
2. **Upload**: Se locale è più recente -> Upload su Drive.
3. **Download**: Se cloud è più recente -> Download + Replace `localStorage` + Reload App.
4. **Conflitto**: Se entrambi modificati recentemente -> Apre `ConflictResolverModal`.

---

## Sicurezza e Privacy

- **Client ID**: L'utente fornisce il proprio Client ID (o se ne usa uno di default se configurato via ENV).
- **Scope Minimo**: Richiede solo `https://www.googleapis.com/auth/drive.file`. L'app NON può leggere altri file del Drive dell'utente.
- **Dati Locali**: I dati sensibili rimangono nel browser (localStorage) e vengono inviati solo al Drive dell'utente. Nessun server intermedio.
- **Crittografia**: Se l'utente attiva la password in VaultFlow, il JSON caricato su Drive è crittografato (AES).

---

## Configurazione Sviluppo

Per abilitare il sync in locale:

1. Creare progetto su Google Cloud Console.
2. Abilitare **Google Drive API**.
3. Creare credenziali **OAuth 2.0 Client ID** (Web Application).
4. Aggiungere `http://localhost:5173` a "Authorized JavaScript origins".
5. Copiare Client ID in `.env` come `VITE_GOOGLE_CLIENT_ID` o inserirlo nella UI.

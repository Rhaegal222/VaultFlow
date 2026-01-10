# Configurazione Feature Flags

Il file `feature_flags.dart` funge da centro di controllo per abilitare o disabilitare le funzionalità principali dell'applicazione **VaultFlow App**.

Questo approccio permette di sviluppare e testare l'app in contesti diversi (es. senza backend configurato, senza Firebase, o senza permessi di posizione) senza dover modificare la logica del codice sparso per il progetto.

## 📋 Come Funziona
I flag sono definiti come costanti booleane (`static const bool`).
Poiché sono costanti a tempo di compilazione (o inizializzazione statica), qualsiasi modifica richiede un **Hot Restart** o un nuovo avvio dell'app per avere effetto. Il semplice Hot Reload *non* è sufficiente.

## 🚩 Flags Disponibili

### 🔥 Firebase (`firebaseEnabled`)
Interruttore principale per l'integrazione con Firebase.
- **true**: L'app tenterà di inizializzare Firebase all'avvio. Richiede un file `google-services.json` (Android) o `GoogleService-Info.plist` (iOS) valido.
- **false**: Tutti i servizi dipendenti da Firebase (Notifiche Push, Crashlytics, etc.) vengono disabilitati e le relative dipendenze non vengono registrate nel container DI.

### 📱 Push Notifications (`pushNotificationsEnabled`)
- Dipende direttamente da `firebaseEnabled`.
- Se Firebase è disabilitato, anche le notifiche push lo sono automaticamente.

### 🔐 Authentication (`autoRestoreSession`)
- **true**: All'avvio, l'app tenta di ripristinare la sessione utente salvata (token) e navigare alla Dashboard.
- **false**: L'app ignora la sessione salvata e parte sempre dalla schermata di Login. Utile per debuggare il flusso di autenticazione iniziale.

### 🔔 Real-time Notifications (`realtimeNotificationsEnabled`)
Abilita la connessione WebSocket (tramite Reverb/Laravel Echo).
- **true**: L'app si connette al socket server per ricevere aggiornamenti in tempo reale.
- **false**: Nessuna connessione socket viene stabilita.

### 📍 Background Tasks (`backgroundTasksEnabled`)
- **true**: Registra ed esegue task in background (es. WorkManager) per sincronizzazioni o invio dati.
- **false**: Disabilita l'esecuzione di job in background.

### 📍 Location Services (`requireLocationPermission`)
Determina se la posizione è un requisito bloccante per l'uso dell'app.
- **true**: L'app verifica i permessi di posizione e i servizi attivi nelle Guardie di navigazione. Se negati, blocca l'accesso alla Dashboard.
- **false**: I controlli di posizione vengono ignorati o diventano facoltativi. L'utente può accedere all'app anche senza GPS.

### 🩺 System Health (`systemHealthChecksEnabled`)
- **true**: Esegue controlli preliminari (connettività server, versione app, orologio sync) all'avvio.
- **false**: Salta i controlli di avvio rapido.

## 🛠 Utilizzo Tipico
- **Nuovo Setup / Clone**: Impostare `firebaseEnabled = false` se non si ha ancora il file di configurazione Firebase.
- **Sviluppo UI**: Impostare `requireLocationPermission = false` per lavorare sulla UI (es. Dashboard) direttamente nell'emulatore senza configurare il GPS.
- **Test Login**: Impostare `autoRestoreSession = false` per forzare il login manuale ad ogni avvio.

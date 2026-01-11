# Guida all'Implementazione di Firebase e Reverb in VaultFlow App

Questa guida documenta i passaggi necessari per configurare e implementare le notifiche push (tramite Firebase Cloud Messaging - FCM) e la comunicazione WebSocket in tempo reale (tramite Laravel Reverb) nell'applicazione mobile VaultFlow.

## 1. Firebase Cloud Messaging (FCM)

### Prerequisiti

1.  Un progetto Firebase attivo sulla [Firebase Console](https://console.firebase.google.com/).
2.  Accesso al repository del codice sorgente (App e Backend).

### Configurazione Progetto Android (Flutter)

1.  Scarica il file `google-services.json` dalla console di Firebase (Impostazioni progetto -> Generali -> Le tue app -> Android).
2.  Posiziona il file in `android/app/google-services.json`.
3.  Verifica che nel file `android/build.gradle` sia presente la dipendenza per i servizi Google:
    ```gradle
    dependencies {
        classpath 'com.google.gms:google-services:4.4.2' // O versione recente
    }
    ```
4.  Verifica che nel file `android/app/build.gradle` sia applicato il plugin:
    ```gradle
    apply plugin: 'com.google.gms.google-services'
    ```

### Configurazione Progetto iOS (Flutter)

1.  Scarica il file `GoogleService-Info.plist` dalla console di Firebase (iOS).
2.  Posiziona il file in `ios/Runner/GoogleService-Info.plist`.
3.  Apri `ios/Runner.xcworkspace` in Xcode e aggiungi il file al progetto (drag & drop in Runner).
4.  Abilita le capability "Push Notifications" e "Background Modes" -> "Remote notifications" in Xcode.

### Implementazione Flutter

1.  **Dipendenze**: Assicurati che `pubspec.yaml` includa:
    ```yaml
    firebase_core: ^3.8.0
    firebase_messaging: ^15.1.6
    flutter_local_notifications: ^18.0.1
    ```
2.  **Inizializzazione**:
    In `lib/app/initializers/app_initializer.dart` (o `main.dart`):
    ```dart
    await Firebase.initializeApp(
      options: DefaultFirebaseOptions.currentPlatform, // Generato da flutterfire configure
    );
    ```
3.  **Gestione Token**:
    Utilizza un service (es. `FCMService` in `lib/core/notifications/fcm/fcm_service.dart`) per recuperare il token FCM:
    ```dart
    String? token = await FirebaseMessaging.instance.getToken();
    ```
4.  **Device Info**:
    Utilizza `DeviceInfoService` per recuperare `deviceId`, `platform`, ecc. da inviare al backend durante la registrazione del token.

---

## 2. Laravel Reverb (WebSocket)

### Configurazione Backend (Laravel)

1.  **Installazione**:
    ```bash
    php artisan install:broadcasting
    ```
2.  **Variabili d'ambiente (.env)**:

    ```env
    REVERB_APP_ID=...
    REVERB_APP_KEY=...
    REVERB_APP_SECRET=...
    REVERB_HOST="0.0.0.0" (o dominio prod)
    REVERB_PORT=8080
    REVERB_SCHEME=http (o https in prod)

    BROADCAST_CONNECTION=reverb
    ```

3.  **Avvio Server**:
    ```bash
    php artisan reverb:start
    ```
    (In produzione usare Supervisor per mantenerlo attivo).

### Configurazione Flutter

1.  **Configurazione**:
    Definire i parametri in `assets/config/app_config.yaml` e `lib/app/app_config.dart`.
    - **Prod**: `REVERB_HOST: "api.vaultflow.app"`, `REVERB_USE_TLS: "true"`.
    - **Debug**: `REVERB_HOST` fallback a IP locale (es. `10.0.2.2`), TLS `false`.
2.  **Client WebSocket**:
    Utilizzare un'implementazione custom o compatibile con Pusher (es. `dart_pusher_channels` o gestione raw websocket) per connettersi a:
    `wss://<REVERB_HOST>/app/<REVERB_KEY>`

3.  **Autenticazione Canali Privati**:
    Per iscriversi a canali privati (es. `private-user.{id}`), Reverb richiede autenticazione.
    - L'app deve inviare una richiesta POST a `/api/broadcasting/auth` con il token Sanctum dell'utente.
    - Il backend restituisce un token di autorizzazione che l'app usa per completare l'handshake WebSocket.

---

## 3. Gestione Dispositivi e Autenticazione (Integrazione)

Per garantire che le notifiche raggiungano il dispositivo corretto, abbiamo implementato una logica di collegamento (Linking).

### Flusso di Login

1.  **App**: Durante il login, invia `device_id` e `device_name` al backend.
2.  **Backend (`AuthService`)**:
    - Autentica l'utente.
    - Chiama `UserDeviceService::linkTokenToDevice($userId, $deviceId, $tokenId)`.
    - Crea o aggiorna il record in `user_devices`, associando il `token_id` (Sanctum) al dispositivo.

### Flusso FCM Token Update

1.  **App**: Al primo avvio o refresh del token FCM:
    - Chiama `/api/mobile/fcm/token`.
    - Invia `fcm_token`, `device_id`, `device_name`, `platform`.
2.  **Backend**: Aggiorna il token FCM nel record `user_devices` corrispondente al `device_id` autenticato.

### Flusso Logout

1.  **App**: Chiama il logout passando opzionalmente il `device_id`.
2.  **Backend**:
    - Revoca il token Sanctum.
    - Se presente `device_id`, chiama `UserDeviceService::removeToken` per disattivare il dispositivo e rimuovere il token FCM.
    - Questo previene l'invio di notifiche a dispositivi disconnessi.

## Troubleshooting

- **FCM 401 Unauthorized**: Verifica che la chiamata per inviare il token FCM includa l'header `Authorization: Bearer <token>`.
- **Reverb Connection Refused**:
  - Android Emulator: usa `10.0.2.2` come host, non `localhost`.
  - iOS Simulator: usa `localhost` o IP locale del Mac.
  - Prod: Verifica che la porta (es. 443 wss) sia aperta e il certificato SSL valido.
- **Log**:
  - Backend: `storage/logs/laravel.log`.
  - App: Console Flutter (cerca tag `FCM`, `Reverb`, `Auth`).

---

## 4. File da Trasferire Manualmente (Non in Git)

Questi file contengono chiavi segrete o configurazioni specifiche per l'ambiente e **NON sono inclusi nel repository Git**.
Se cambi computer o configuri l'ambiente su una nuova macchina, devi copiare manualmente questi file:

### App (VaultFlow)

- **Firebase Config**:
  - `android/app/google-services.json`
  - `ios/Runner/GoogleService-Info.plist`
- **Android Signing & Config**:
  - `android/key.properties`
  - `android/local.properties` (contiene percorso SDK)
  - `android/app/keystore/keystore.txt` (o path configurato per keystore)
  - `*.jks` o `*.keystore` (es. `android/upload-keystore.jks`)
- **File Specifici Ignorati** (verifica se necessari o rigenerabili):
  - `vaultflow_app.dart`
  - `app_bundle.dart`

### Backend (VaultFlow Backend)

- **Environment**:
  - `.env`
  - `.env.production`
- **Credenziali & Chiavi**:
  - `storage/firebase_credentials.json` (Service Account Firebase)
  - `storage/*.key` (Chiavi OAuth: `oauth-private.key`, `oauth-public.key`)
- **Storage Links** (da ricreare con `php artisan storage:link`):
  - `public/storage`
  - `public/CRM`

> **Nota Importante**: Non committare mai questi file su GitHub per evitare di esporre dati sensibili.

# Template Setup Guide

Guida per inizializzare un nuovo progetto Flutter partendo da questo template.

---

## Prerequisiti

- Flutter SDK ≥ 3.5.0
- PowerShell 7+ (Windows) o pwsh (macOS/Linux)
- Android Studio / Xcode (per build native)

---

## Quick Start

### 1. Copia il Template

```powershell
# Copia la cartella del template nella tua destinazione
Copy-Item -Path "vaultflow_app" -Destination "path/to/new_project" -Recurse
cd path/to/new_project
```

### 2. Esegui lo Script di Inizializzazione

```powershell
.\init_project.ps1 `
    -AppName "NomeApp" `
    -PackageName "nome_app" `
    -BundleId "com.example.nomeapp" `
    -DeepLinkScheme "nomeapp"
```

**Parametri:**

| Parametro | Descrizione | Esempio |
|-----------|-------------|---------|
| `-AppName` | Nome visualizzato dell'app | "MyApp" |
| `-PackageName` | Nome package Dart (snake_case) | "my_app" |
| `-BundleId` | Bundle ID Android/iOS | "com.example.myapp" |
| `-DeepLinkScheme` | Schema deep link | "myapp" |
| `-Description` | Descrizione pubspec (opzionale) | "My Flutter App" |
| `-ApiUrl` | URL API produzione (opzionale) | "https://api.example.com" |
| `-ResetVersion` | Reset versione a 1.0.0+1 (default: true) | - |
| `-WhatIf` | Simula senza modificare | - |

> **Note v2.0:** Lo script ora processa automaticamente anche `docs/` e `protocols/`, sostituendo placeholder come `{{APP_NAME}}`, `{{DEEP_LINK_SCHEME}}`, etc. La versione viene resettata automaticamente a `1.0.0+1`.

### 3. Configura Assets

Sostituisci i file in `assets/logo/`:

| File | Dimensione | Uso |
|------|------------|-----|
| `icon.png` | 1024x1024 | Icona app |
| `icon_notification.png` | 96x96 | Notifiche Android |
| `splash.png` | 1242x2688 | Splash screen |

### 4. Configura App Config

Crea `assets/config/app_config.local.yaml`:

```yaml
API_DEBUG_PORT: "8080"
API_RELEASE_URL: "https://api.tuodominio.com"
REVERB_HOST: "ws.tuodominio.com"
REVERB_KEY: "tua_chiave_reverb"
```

### 5. Primo Build

```powershell
flutter pub get
flutter analyze
flutter run
```

---

## Configurazione Firebase (Opzionale)

Se il tuo progetto usa Firebase:

```powershell
# Installa FlutterFire CLI
dart pub global activate flutterfire_cli

# Configura Firebase
flutterfire configure
```

Questo sovrascriverà `lib/firebase_options.dart` con le tue configurazioni.

---

## Risoluzione Problemi

### Errore: "package not found"

```powershell
flutter clean
flutter pub get
```

### Errore iOS: "No signing certificate"

Apri `ios/Runner.xcworkspace` in Xcode e configura il team di sviluppo in Signing & Capabilities.

### Errore Android: "namespace not specified"

Verifica che `android/app/build.gradle.kts` contenga:
```kotlin
namespace = "com.tuo.bundleid"
```

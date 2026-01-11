# Assets

Guida per la sostituzione degli asset del template.

---

## Logo e Icone

### Icona App (`logo/icon.png`)

| Piattaforma | Dimensione | Note |
|-------------|------------|------|
| Sorgente | 1024x1024 | PNG trasparente |
| Android | Auto-generato | Usa `flutter_launcher_icons` |
| iOS | Auto-generato | Usa `flutter_launcher_icons` |

**Generazione automatica:**
```powershell
flutter pub run flutter_launcher_icons
```

### Icona Notifiche (`logo/icon_notification.png`)

| Piattaforma | Dimensione | Note |
|-------------|------------|------|
| Android | 96x96 | Monocromatica, sfondo trasparente |
| iOS | N/A | Usa icona app |

---

## Fonts

I font sono configurati in `pubspec.yaml` e situati in `fonts/`:

| Font | Uso |
|------|-----|
| Outfit | Titoli, heading |
| Inter | Testo body |
| JetBrains Mono | Codice, monospace |

Per aggiungere font:
1. Copia i file `.ttf` in `assets/fonts/`
2. Aggiungi la configurazione in `pubspec.yaml`

---

## Configurazione

### `config/app_config.yaml`

Configurazione base dell'app. **Non modificare direttamente** - usa invece `app_config.local.yaml` per override locali.

### `config/app_config.local.yaml`

File per configurazione locale (gitignored). Copia `app_config.local.yaml.example` come template.

### `config/routes_config.yaml`

Configurazione delle route dell'applicazione.

---

## Icone SVG/PNG

Le icone custom vanno in `icons/`. Usa il naming convention:

```
ic_[nome]_[variante].png
```

Esempio: `ic_notification_filled.png`, `ic_menu_outline.png`

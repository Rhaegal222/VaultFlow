<div align="center">
<img width="1200" height="475" alt="VaultFlow Banner" src="https://github.com/user-attachments/assets/0aa67016-6eaf-458a-adb2-6e31a0763ed6" />

# 🔐 VaultFlow

**La cassaforte digitale per la gestione finanziaria personale**

[![React](https://img.shields.io/badge/React-19.x-61DAFB?logo=react)](https://reactjs.org/)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.8-3178C6?logo=typescript)](https://www.typescriptlang.org/)
[![Vite](https://img.shields.io/badge/Vite-4.x-646CFF?logo=vite)](https://vitejs.dev/)
[![i18n](https://img.shields.io/badge/i18n-IT%20%7C%20EN-green)](/)

_Piattaforma stateless. Nessun database. I tuoi dati, il tuo file._

</div>

---

## 📖 Cos'è VaultFlow?

**VaultFlow** è un'applicazione web per la **gestione finanziaria personale** progettata con un approccio unico: **zero backend, zero database**. Tutti i tuoi dati finanziari sono salvati in un unico file crittografato (`.vaultflow`) che rimane sempre sotto il tuo controllo.

### 🎯 Filosofia

> _"I tuoi dati finanziari appartengono solo a te."_

A differenza delle app tradizionali che salvano i dati su server esterni, VaultFlow adotta un modello **stateless**:

- Nessuna registrazione richiesta
- Nessun dato inviato a server esterni
- Crittografia AES-256-GCM lato client
- Il tuo file `.vaultflow` è l'unica fonte di verità

---

## ✨ Funzionalità Principali

### 💰 Gestione Asset & Conti

- Traccia conti correnti, investimenti, crypto, salvadanai fisici
- Monitoraggio saldi in tempo reale
- Storico transazioni completo
- Supporto tassi d'interesse (semplici/composti)

### 🎯 Fondi & Obiettivi (Sinking Funds)

- Crea fondi per obiettivi specifici (vacanze, emergenze, acquisti)
- Allocazione automatica basata su frequenza (mensile, trimestrale, annuale)
- Collegamento con veicoli del garage
- Progress bar visive per ogni obiettivo

### 📊 Dashboard & Analytics

- Patrimonio netto in tempo reale
- Ripartizione liquidità vs investimenti
- Progresso mensile e annuale
- KPI finanziari a colpo d'occhio

### 🚗 Garage Module

- Gestione veicoli e relativi costi (bollo, assicurazione, revisione)
- Calcolo automatico accantonamento mensile
- Collegamento con fondi dedicati

### 📅 Budget & Lifestyle

- Gestione abbonamenti e costi ricorrenti
- Categorie di spesa personalizzabili
- Calcolo impatto mensile automatico

### 🧠 Strategy Engine

- Definizione strategie finanziarie personalizzate
- Checklist mensili per seguire il protocollo
- Task guidati passo-passo

### 🔐 Sicurezza

- **Crittografia AES-256-GCM** per tutti i file di salvataggio
- Derivazione chiave con **PBKDF2** (100k iterazioni)
- Password mai salvata in chiaro
- Compatibilità retroattiva con file `.json` legacy

### 🌐 Multilingua

- Interfaccia disponibile in **Italiano** e **English**
- Cambio lingua istantaneo senza refresh

---

## 🚀 Quick Start

### Prerequisiti

- **Node.js** 18+

### Installazione

```bash
# 1. Clona il repository
git clone https://github.com/Rhaegal222/VaultFlow.git
cd VaultFlow

# 2. Installa le dipendenze
npm install

# 3. Avvia in modalità sviluppo
npm run dev
```

L'app sarà disponibile su `http://localhost:5173`

### Build di Produzione

```bash
npm run build
npm run preview
```

---

## 📁 Struttura Progetto

```
VaultFlow/
├── App.tsx                 # Entry point React
├── index.tsx               # Bootstrap applicazione
├── types.ts                # TypeScript interfaces
├── constants.ts            # Configurazioni default
│
├── components/
│   ├── Layout.tsx          # Layout principale + sidebar
│   ├── modals/             # Modal dialogs (Password, Config, etc.)
│   ├── dashboard/          # Componenti dashboard
│   ├── modules/            # Moduli funzionali
│   └── ui/                 # Componenti UI riutilizzabili
│
├── pages/
│   ├── LandingGate.tsx     # Landing page + upload file
│   ├── Dashboard.tsx       # Dashboard principale
│   ├── Assets.tsx          # Gestione asset/conti
│   ├── Funds.tsx           # Fondi e obiettivi
│   ├── Budget.tsx          # Budget e lifestyle
│   ├── Garage.tsx          # Gestione veicoli
│   └── Strategy.tsx        # Strategia finanziaria
│
├── context/
│   └── FinanceContext.tsx  # State management globale
│
├── services/
│   ├── financeService.ts   # Business logic finanziaria
│   └── cryptoService.ts    # Crittografia AES-256-GCM
│
└── locales/
    └── translations.ts     # Traduzioni IT/EN
```

---

## 💾 Formato File

### File Crittografato (`.vaultflow`)

```json
{
  "magic": "VAULTFLOW_ENC_V1",
  "version": 1,
  "salt": "base64...",
  "iv": "base64...",
  "passwordHash": "base64...",
  "ciphertext": "base64..."
}
```

### Dati Interni Decifrati

```json
{
  "meta": {
    "version": "0.2.0-alpha",
    "timestamp": 1703376000000
  },
  "activeYear": 2025,
  "yearsData": {
    "2025": {
      "financials": { ... },
      "configuration": { ... },
      "transactions": [ ... ],
      "isFinalized": false
    }
  },
  "notifications": [ ... ],
  "auctions": [ ... ]
}
```

---

## 🛠️ Stack Tecnologico

| Tecnologia         | Uso                    |
| ------------------ | ---------------------- |
| **React 19**       | UI Framework           |
| **TypeScript 5.8** | Type Safety            |
| **Vite 4**         | Build Tool             |
| **React Router 7** | Routing                |
| **i18next**        | Internazionalizzazione |
| **Recharts**       | Grafici                |
| **Lucide React**   | Icone                  |
| **Web Crypto API** | Crittografia nativa    |

---

## 🔒 Sicurezza

VaultFlow implementa best practice di sicurezza:

- ✅ **Zero Trust Architecture**: Nessun backend, nessun dato su server
- ✅ **Client-Side Encryption**: Crittografia eseguita interamente nel browser
- ✅ **AES-256-GCM**: Standard di crittografia di livello militare
- ✅ **PBKDF2 Key Derivation**: 100.000 iterazioni per resistere a brute force
- ✅ **Password Hash Verification**: Feedback immediato su password errata

---

## 🤝 Contributing

Contribuzioni sono benvenute! Per favore:

1. Fai fork del repository
2. Crea un branch per la tua feature (`git checkout -b feature/NuovaFeature`)
3. Committa le modifiche (`git commit -m 'Aggiunge NuovaFeature'`)
4. Pusha sul branch (`git push origin feature/NuovaFeature`)
5. Apri una Pull Request

---

## 📄 License

Questo progetto è privato e riservato.

---

<div align="center">

**Sviluppato con 💚 per la libertà finanziaria**

</div>

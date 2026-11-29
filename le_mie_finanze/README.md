# Le mie finanze

App di finanza personale (un solo file HTML, artefatto Claude installabile come app desktop) sviluppata a novembre 2026 come base di funzionalità per VaultFlow.

- `app/index.html` — app v11 con lo stato salvato; `app/index.senza-stato.html` — stessa app senza dati salvati.
- `versioni/` — versioni precedenti (v3–v10).
- `docs/` — specifiche: FEATURES, FONTI (registro fonti e livelli Certo/A/B/C), RICONCILIAZIONE (buste ↔ estratti), VERIFICA (21 regole di verifica incrociata), ARCHITETTURA, MAPPA_FEATURES, CHANGELOG, PROMPT, DOWNLOADS_API.
- `tests/` — test Node/Playwright dei parser BancoPosta e Trade Republic e degli scenari (i PDF reali non sono inclusi: passarne la cartella come argomento).
- `verifica/` — script di analisi della verifica incrociata.
- `patch_v11/` — patch ripetibili del refactoring v11.
- `screenshots/v11/` — schermate della v11.
- `riferimenti/figma/` — riferimenti visivi del kit E-Wallet.

Contiene dati finanziari personali reali.

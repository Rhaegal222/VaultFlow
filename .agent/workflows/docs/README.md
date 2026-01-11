# VaultFlow Agent Workflows

This directory contains automated workflows for the VaultFlow project.

---

## ⛔ Anti-Patterns (DO NOT DO)

> [!CAUTION]
> These patterns have caused issues and are FORBIDDEN:

| Anti-Pattern | Why It's Bad | Correct Pattern |
|--------------|--------------|-----------------|
| `src/pages/` folder | Breaks Clean Architecture | `features/{name}/presentation/pages/` |
| `@pages/*` alias | Deprecated, removed | Import from feature barrels |
| Hardcoded Italian strings | No i18n support | Use `locales/it.ts` + `locales/en.ts` |
| Duplicating UI components | Inconsistent design | Use `@/core/ui` components |

---

## Workflow Categories

### Singles (`/singles`)
Single-step workflows for specific tasks:

| Command | Purpose |
|---------|---------|
| `/scaffold_feature` | Create new feature module |
| `/scaffold_api` | Create Laravel API endpoint |
| `/localize_feature` | Add translations to feature |
| `/lint_fix` | Fix code style issues |
| `/run_tests` | Execute test suites |
| `/build_frontend` | Production build |
| `/health_check` | System health verification |

### Packets (`/packets`)
Multi-workflow pipelines:

| Command | Purpose |
|---------|---------|
| `/new_feature` | Full feature creation pipeline |
| `/pre_deploy` | Complete verification before deploy |
| `/qa_full` | Full quality assurance suite |

---

## Key Documents

- [ARCHITECTURE.md](../../vaultflow_frontend/ARCHITECTURE.md) - Frontend structure docs
- [Protocol V7](../protocols/protocol_v7.md) - Clean Architecture rules

---

## Using Workflows

Invoke workflows using slash commands:
```
/scaffold_feature
/build_frontend
/pre_deploy
```

Workflows marked with `// turbo` will auto-run safely.

- **Clean Architecture**: domain → application → presentation
- **Localization**: Ogni feature ha `locales/it.ts` e `en.ts`
- **UI Components**: Sempre da `@/core/ui`
- **Dark Mode**: Tutti i colori con variante `dark:`
- **Privacy Mode**: Usare `usePrivacy()` per dati sensibili
- **Offline First**: L'app funziona 100% senza connessione

## 🔑 Annotazioni

- `// turbo` - Comando auto-eseguibile (safe)
- `// turbo-all` - Tutti i comandi del file sono auto-eseguibili

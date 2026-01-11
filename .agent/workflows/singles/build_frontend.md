---
description: Build Frontend - Production build for web SPA
---

This workflow creates a production build of the VaultFlow frontend.

## 1. Pre-Build Checks

### TypeScript Compilation
// turbo
```bash
cd vaultflow_frontend
npx tsc --noEmit
```

### Lint Check
// turbo
```bash
cd vaultflow_frontend
npm run lint
```

## 2. Production Build
// turbo
```bash
cd vaultflow_frontend
npm run build
```

Expected output:
- `dist/` folder with optimized assets
- No TypeScript errors
- No unresolved imports

## 3. Build Analysis

### Check Bundle Size
```bash
cd vaultflow_frontend
npm run build -- --report
```

### Key Metrics
| Metric | Target |
|--------|--------|
| Initial JS | < 300KB gzipped |
| Largest chunk | < 200KB |
| CSS | < 50KB gzipped |

## 4. Preview Production Build
// turbo
```bash
cd vaultflow_frontend
npm run preview
```

Access at: `http://localhost:4173`

## 5. Docker Production Build

### Build Image
```bash
cd vaultflow_frontend
docker build -t vaultflow-frontend:latest .
```

### Run Container
```bash
docker run -p 80:80 vaultflow-frontend:latest
```

## 6. Deployment Checklist

- [ ] All TypeScript errors resolved
- [ ] No console.log statements
- [ ] Environment variables configured
- [ ] Assets optimized
- [ ] Service worker updated (if PWA)

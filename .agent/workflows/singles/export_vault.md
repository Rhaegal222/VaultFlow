---
description: Vault Export/Import - Guidelines for vault file handling
---

This workflow documents the VaultFlow vault file export and import functionality.

## 1. Vault File Format

VaultFlow uses `.vaultflow` files for data portability.

### File Types
| Type | Description |
|------|-------------|
| Legacy JSON | Unencrypted, backward compatible |
| Encrypted | AES-256 encrypted with user password |

### Structure (Decrypted)
```json
{
  "meta": {
    "version": "1.0.0",
    "createdAt": "2026-01-11T00:00:00Z",
    "lastModified": "2026-01-11T12:00:00Z"
  },
  "yearsData": {
    "2026": {
      "months": {...},
      "accounts": [...],
      "categories": [...]
    }
  }
}
```

## 2. Export Workflow

### Manual Export
1. User clicks "Export" in Settings
2. System prompts for encryption password
3. Data is encrypted client-side
4. File downloaded as `vaultflow_backup_YYYYMMDD.vaultflow`

### Implementation Check
- Location: `src/features/*/application/` or `src/context/FinanceContext.tsx`
- Must use `cryptoService.encryptData()` before download
- Must handle large datasets without blocking UI

## 3. Import Workflow

### File Loading (LandingGate)
1. User selects or drags `.vaultflow` file
2. System detects if encrypted:
   - `isEncryptedVaultFile()` checks header
3. If encrypted → Password modal
4. Decrypt with `decryptData(content, password)`
5. Validate structure (`meta` and `yearsData` required)
6. Load into `FinanceContext`

### Implementation Check
- Location: `src/pages/LandingGate.tsx`
- Must show clear error for invalid files
- Must show legacy warning for unencrypted files

## 4. Cloud Sync Export

For Premium users with cloud sync:

### Export to Google Drive
1. Encrypt data locally
2. Upload to user's Drive via API
3. Store reference in local settings

### Implementation Check
- Location: `src/context/SyncContext.tsx`
- Must handle offline queue
- Must use user's own Drive (not VaultFlow storage)

## 5. Testing Export/Import

### Manual Test
1. Create sample data
2. Export file
3. Clear localStorage
4. Import file
5. Verify all data restored

### Validation Points
- [ ] Encrypted files require password
- [ ] Wrong password shows error
- [ ] Invalid JSON shows error
- [ ] Legacy files show warning
- [ ] All year data restored
- [ ] Account balances correct

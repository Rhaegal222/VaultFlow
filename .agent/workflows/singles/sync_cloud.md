---
description: Cloud Sync Testing - Verify cloud synchronization functionality
---

This workflow tests the cloud sync functionality for Premium users.

## 1. Prerequisites

- Google Cloud Console project with OAuth configured
- `VITE_GOOGLE_CLIENT_ID` set in frontend `.env`
- Premium subscription active (or mock for testing)

## 2. Initial Setup Test

### 2.1 Client ID Configuration
1. In LandingGate, click "Login with Drive"
2. If no client ID: Modal should appear
3. Enter valid Google Client ID
4. Should redirect to Google OAuth

### 2.2 OAuth Flow
1. User authorizes VaultFlow
2. Callback receives access token
3. Token stored securely (not in localStorage)
4. UI shows "Connected" status

## 3. Upload Test

### 3.1 Manual Sync
1. Make changes to vault data
2. Trigger sync (Settings → Sync Now)
3. Verify file appears in Google Drive

### Check Points
- [ ] Data encrypted before upload
- [ ] File named correctly
- [ ] Old backups not overwritten (versioning)

## 4. Download Test

### 4.1 Restore from Cloud
1. Clear local data
2. Go to LandingGate
3. Click "Login with Drive"
4. Should find existing backup
5. Should restore all data

### Check Points
- [ ] Latest backup detected
- [ ] Decryption works with password
- [ ] All data restored correctly

## 5. Conflict Resolution

### 5.1 Simulate Conflict
1. Open app on two devices (or browser tabs)
2. Make different changes on each
3. Both try to sync

### Expected Behavior
- Last-Write-Wins (timestamp comparison)
- User notified of conflict
- Option to keep local or cloud version

## 6. Offline Queue

### 6.1 Offline Edit
1. Disconnect network
2. Make changes
3. Reconnect
4. Changes should auto-sync

### Implementation Check
- Location: `src/context/SyncContext.tsx`
- Queue stored in localStorage
- Retries with exponential backoff

## 7. Error Scenarios

| Scenario | Expected Behavior |
|----------|-------------------|
| Invalid token | Prompt re-authentication |
| Network error | Queue for retry |
| Drive quota exceeded | Show user-friendly error |
| File corrupted | Fallback to local |

## 8. Security Verification

- [ ] Password never sent to server
- [ ] Data encrypted client-side only
- [ ] OAuth tokens secured
- [ ] No sensitive data in logs

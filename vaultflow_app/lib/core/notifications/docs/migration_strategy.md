# Notification System Migration Strategy

## Overview

This document outlines the strategy for migrating from legacy notification implementations to the new `NOTIFICATION_PROTOCOL_V3`.

## Legacy Components

- `OldNotificationService` (Deprecated)
- Direct usage of `flutter_local_notifications` in UI code.
- Hardcoded channel IDs.

## Migration Steps

### 1. Parallel Run (Canary)

- Deploy new `NotificationManager` alongside legacy service.
- Use feature flags to route specific notification types to the new system.

### 2. Channel Migration

- Ensure new channel IDs match old ones if possible to avoid re-creating channels on user devices (or handle cleanup).
- If new channels are needed, register them on app start.

### 3. Token Migration

- The new `PushTokenPort` handles token registration.
- Ensure the backend accepts tokens from the new service.

### 4. Deprecation

- Mark old services as `@deprecated`.
- Remove old code after 1-2 release cycles.

## Rollback Plan

- If critical issues arise, disable the `FF_NEW_NOTIFICATIONS` feature flag to revert to legacy logic.

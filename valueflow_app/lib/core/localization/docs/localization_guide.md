# Localization Guide

## Overview

This project uses a **Distributed ARB + Merge** strategy for localization.

- **Source**: `lib/features/{feature}/l10n/*.arb` and `lib/core/localization/l10n/*.arb`
- **Merge**: `dart lib/tools/merge_l10n.dart` -> `lib/l10n/app_*.arb`
- **Generate**: `flutter gen-l10n` -> `AppLocalizations`

## Workflow

1.  **Add Keys**: Create or edit ARB files in the feature's `l10n` directory.
    - Naming: `{feature}_{key}` (e.g., `auth_loginTitle`).
    - Metadata: Always add `@{key}` with `description`.
2.  **Merge**: Run `dart lib/tools/merge_l10n.dart` (or `npm run merge-l10n` if configured).
3.  **Generate**: Run `flutter gen-l10n`.
4.  **Use**: `context.l10n.auth_loginTitle`.

## Rules

- **English First**: Always create `_en.arb` first.
- **Namespacing**: Strict `{feature}_` prefix.
- **No Manual Edits**: DO NOT edit `lib/l10n/app_*.arb` manually. They are generated.

## Plurals & Selects

Use standard ICU syntax:

```json
"dashboard_notifications": "{count, plural, =0{No notifications} =1{1 notification} other{{count} notifications}}"
```

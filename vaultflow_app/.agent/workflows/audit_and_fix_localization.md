---
description: Audit hardcoded strings and apply localization protocol
---

# Audit and Fix Localization Workflow

This workflow guides you through identifying hardcoded strings in the codebase and moving them to the localization system (ARB files) following the `UI_TRANSLATION_PROTOCOL_V1`.

## 1. Scan for Hardcoded Strings

Run the dedicated PowerShell script to find potential hardcoded strings in `lib/`.

// turbo
pwsh protocols/architecture/localization/tools/scan_hardcoded_strings.ps1

## 2. Analyze Report

Read the generated report file to identify strings that need localization.

// turbo
cat hardcoded_strings_report.md

## 3. Apply Localization Protocol (Iterative)

For each valid hardcoded string found in the report:

1.  **Identify Feature**: Determine which feature the file belongs to (e.g., `lib/features/auth/...` -> `auth`).

    - If correctly placed in a feature: Use `lib/features/{feature}/l10n/{feature}_it.arb` and `_en.arb`.
    - If in specific app folder (presentation/pages): Use core or app-specific logic (check if `lib/app` has its own ARB or use core if generic). _Note: Protocol suggests feature-based._

2.  **Define Key**: Create a unique key following conventions: `{feature}_{component}_{element}`.

    - Example: `auth_loginPage_welcomeMessage`

3.  **Update ARB Files**:

    - Add key to `{feature}_it.arb`.
    - Add key to `{feature}_en.arb` (with `@{key}` metadata).

4.  **Update Code**:
    - Replace string literal with `context.l10n.keyName`.
    - **Crucial**: Remove `const` from the widget constructor and parent widgets if present.
    - Ensure `import 'package:vaultflow/core/localization/l10n_extensions.dart';` is present.

## 4. Compile Translations

After processing a batch of strings, update the generated localizations.

// turbo
dart lib/tools/merge_l10n.dart

// turbo
flutter gen-l10n

## 5. Verification

Verify that the application compiles and runs without errors.

// turbo
flutter analyze

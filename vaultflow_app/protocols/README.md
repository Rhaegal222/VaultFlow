# Protocols Directory Structure

This directory contains architectural and implementation protocols for the KMS Mobile application.

## Directory Organization

### `/architecture`

Core architectural patterns and refactoring protocols:

- `CORE_REFACTORING_PROTOCOL.json` - Core layer refactoring guidelines
- `DI_INFRASTRUCTURE_PROTOCOL.json` - Dependency Injection infrastructure setup
- `DI_REFACTORING_PROTOCOL.json` - DI refactoring patterns
- `DATABASE_MODULARIZATION_PROTOCOL.json` - Database modularization strategy
- `NAMING_AND_STRUCTURE_PROTOCOL.json` - Naming conventions and structure
- `VIEWMODELS_AND_SERVICES_REFACTORING_PROTOCOL.json` - ViewModel/Service patterns
- `FREEZED_TO_EQUATABLE_PROTOCOL.json` - State management migration
- `GLOBAL_MIGRATION_PROTOCOL.json` - Global migration strategies

### `/core`

Core infrastructure protocols:

- `LOGGING_REDESIGN_PROTOCOL_V2.json` - Logging system v2
- `LOGGING_REDESIGN_PROTOCOL_V3.json` - Logging system v3
- `LOGGING_REDESIGN_PROTOCOL_V4.json` - Logging system v4 (current)
- `LOGGING_REDESIGN_EXECUTION.json` - Logging implementation guide

### `/features`

Feature-specific protocols:

- `AUTH_PROTOCOL_V1.json` - Authentication system v1
- `AUTH_PROTOCOL_V2.json` - Authentication system v2 (Enterprise-Grade)

## Protocol Versioning

Protocols follow semantic versioning where applicable. When a new version is created:

1. The old version is kept for reference
2. The new version includes a changelog in its meta section
3. Implementation should always use the latest version unless specified otherwise

## Usage

Each protocol contains:

- **meta**: Version, date, strategy, and objectives
- **target_structure**: File organization and architecture
- **execution_workflow**: Step-by-step implementation phases
- **validation_checklist**: Verification criteria

Refer to individual protocols for detailed implementation guidelines.

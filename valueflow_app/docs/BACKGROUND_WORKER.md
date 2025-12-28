# Background Worker System

This document explains how background tasks work in the KMS Mobile app.

## Overview

The app uses two complementary systems for background execution:

| System                | Package                   | Purpose                                           |
| --------------------- | ------------------------- | ------------------------------------------------- |
| **ForegroundService** | `flutter_foreground_task` | Live GPS tracking with persistent notification    |
| **WorkManager**       | `workmanager`             | Data sync, cache cleanup, non-time-critical tasks |

## Architecture

```mermaid
flowchart TB
    subgraph Flutter["Flutter App"]
        TS[TimestampCubit]
        FS[ForegroundService]
        WM[WorkManager]
        TB[AppTaskBootstrap]
    end

    subgraph Native["Native Layer"]
        AN["Android ForegroundService<br/>+ WorkManager"]
        IO["iOS BGTaskScheduler"]
    end

    subgraph Tasks["Task Classes"]
        LT[LocationBackgroundTask<br/>GPS Tracking]
        DT[DataSyncTask<br/>Sync Pending Data]
    end

    TS -->|"Start Tracking"| FS
    FS -->|"onRepeatEvent<br/>(2min debug / 1hr prod)"| TB
    TB -->|"execute"| LT

    WM -->|"Scheduled Tasks"| TB
    TB -->|"execute"| DT

    FS --> AN
    WM --> AN
    WM --> IO
```

## Service Responsibilities

### ForegroundService (GPS Tracking)

- **Purpose**: Reliable, time-sensitive GPS position tracking
- **When**: While user has an active timestamp (working)
- **Interval**: 2 minutes (debug) / 1 hour (production)
- **Key Feature**: Persistent notification prevents OS killing the process

```dart
// Starts with timestamp
await foregroundService.startService();

// Stops when timestamp ends
await foregroundService.stopService();

// GPS tracked automatically via onRepeatEvent callback
```

### WorkManager (Background Sync)

- **Purpose**: Non-urgent background tasks that can be deferred
- **When**: System decides based on constraints (battery, network)
- **Examples**: Sync pending locations, clean cache
- **Minimum Interval**: 15 minutes (Android limitation)

```dart
await backgroundTaskRepository.schedulePeriodic(
  taskId: 'data_sync',
  frequency: const Duration(hours: 1),
  constraints: TaskConstraints(networkType: NetworkType.connected),
);
```

## Flow Diagrams

### GPS Tracking Flow

```mermaid
sequenceDiagram
    participant U as User
    participant TC as TimestampCubit
    participant FS as ForegroundService
    participant TB as TaskBootstrap
    participant GPS as Geolocator

    U->>TC: Start Timestamp
    TC->>FS: startService()
    FS-->>U: Show Notification

    loop Every 2min (debug) / 1hr (prod)
        FS->>TB: onRepeatEvent
        TB->>GPS: getCurrentPosition()
        GPS-->>TB: Position
        TB->>TB: savePosition()
    end

    U->>TC: End Timestamp
    TC->>FS: stopService()
    FS-->>U: Hide Notification
```

### Why This Architecture?

| Challenge                           | Solution                                  |
| ----------------------------------- | ----------------------------------------- |
| Samsung kills background apps       | ForegroundService with notification       |
| WorkManager unreliable on some OEMs | ForegroundService for time-critical tasks |
| Battery drain from constant GPS     | Configurable interval (prod = 1hr)        |
| Debug/testing needs faster updates  | 2min interval in debug mode               |

## Creating New Background Tasks

### WorkManager Tasks (Non-Critical)

1. Create task class extending `PeriodicBackgroundTask`
2. Register in `app_task_bootstrap.dart`
3. Schedule via `backgroundTaskRepository.schedulePeriodic()`
4. Add iOS identifier to `Info.plist` and `AppDelegate.swift`

### ForegroundService Tasks (Time-Critical)

Tasks executed by ForegroundService are triggered in `onRepeatEvent`:

```dart
// lib/app/worker/app_foreground_task_handler.dart
@override
void onRepeatEvent(DateTime timestamp) async {
  await AppTaskBootstrap.execute('location_tracking');
}
```

## Debug Tools

The Debug Worker page (`DebugWorkerPage`) shows:

- **ForegroundService Card**: Status, GPS interval, execution count, controls
- **WorkManager Cards**: Scheduled tasks, last execution, force run

Access: Settings → Debug → Worker Status

## Reference Files

| File                                                          | Purpose                          |
| ------------------------------------------------------------- | -------------------------------- |
| `lib/core/tasks/data/services/foreground_service_impl.dart`   | ForegroundService implementation |
| `lib/app/worker/app_foreground_task_handler.dart`             | Handler with onRepeatEvent       |
| `lib/core/tasks/data/datasources/workmanager_datasource.dart` | WorkManager wrapper              |
| `lib/app/worker/app_task_bootstrap.dart`                      | Task execution coordinator       |

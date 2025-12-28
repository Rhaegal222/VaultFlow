import 'package:equatable/equatable.dart';

/// Defines constraints for background task execution
class TaskConstraints extends Equatable {
  /// Type of network connection required
  final NetworkType networkType;

  /// Whether task requires device not to be in low battery mode
  final bool requiresBatteryNotLow;

  /// Whether task requires device to be charging
  final bool requiresCharging;

  /// Whether task requires device storage not to be low
  final bool requiresStorageNotLow;

  /// Whether task requires device to be idle (Android only)
  final bool requiresDeviceIdle;

  const TaskConstraints({
    this.networkType = NetworkType.notRequired,
    this.requiresBatteryNotLow = false,
    this.requiresCharging = false,
    this.requiresStorageNotLow = false,
    this.requiresDeviceIdle = false,
  });

  /// No constraints - task can run anytime
  const TaskConstraints.none()
      : networkType = NetworkType.notRequired,
        requiresBatteryNotLow = false,
        requiresCharging = false,
        requiresStorageNotLow = false,
        requiresDeviceIdle = false;

  /// Requires network connectivity
  const TaskConstraints.networkRequired()
      : networkType = NetworkType.connected,
        requiresBatteryNotLow = false,
        requiresCharging = false,
        requiresStorageNotLow = false,
        requiresDeviceIdle = false;

  /// Battery-friendly constraints
  const TaskConstraints.batteryFriendly()
      : networkType = NetworkType.notRequired,
        requiresBatteryNotLow = true,
        requiresCharging = false,
        requiresStorageNotLow = false,
        requiresDeviceIdle = false;

  @override
  List<Object?> get props => [
        networkType,
        requiresBatteryNotLow,
        requiresCharging,
        requiresStorageNotLow,
        requiresDeviceIdle,
      ];
}

/// Type of network connection required for task execution
enum NetworkType {
  /// No network required
  notRequired,

  /// Any network connection (WiFi or cellular)
  connected,

  /// Unmetered network only (typically WiFi)
  unmetered,

  /// Metered network allowed
  metered,
}

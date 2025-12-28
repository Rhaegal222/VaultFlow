import 'package:vaultflow/features/debug/domain/entities/foreground_service_debug_info.dart';

/// Stub for ForegroundService debugging - worker infrastructure ready.
/// Provides debug info and controls for foreground service.

abstract class ForegroundServiceDebugDataSource {
  /// Get debug information about the foreground service
  Future<ForegroundServiceDebugInfo?> getDebugInfo();

  /// Start the foreground service
  Future<void> startService();

  /// Stop the foreground service
  Future<void> stopService();
}

/// No-op implementation until worker infrastructure is fully implemented
class ForegroundServiceDebugDataSourceImpl
    implements ForegroundServiceDebugDataSource {
  @override
  Future<ForegroundServiceDebugInfo?> getDebugInfo() async {
    // TODO: Implement when ForegroundService is available
    // Return null to indicate service is not available
    return null;
  }

  @override
  Future<void> startService() async {
    // TODO: Implement when ForegroundService is available
  }

  @override
  Future<void> stopService() async {
    // TODO: Implement when ForegroundService is available
  }
}

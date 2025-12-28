import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:equatable/equatable.dart';

/// Stub implementation - SystemHealth feature not yet implemented.
/// Provides minimal interface for system health monitoring.
/// Infrastructure ready for future implementation.

// --- State ---
abstract class SystemHealthState extends Equatable {
  const SystemHealthState();
  @override
  List<Object?> get props => [];
}

class SystemHealthInitial extends SystemHealthState {}

class SystemHealthChecking extends SystemHealthState {}

class SystemHealthOk extends SystemHealthState {}

class SystemHealthIssue extends SystemHealthState {
  final String issueCode;
  const SystemHealthIssue(this.issueCode);
  @override
  List<Object?> get props => [issueCode];
}

// --- Cubit ---
class SystemHealthCubit extends Cubit<SystemHealthState> {
  SystemHealthCubit() : super(SystemHealthInitial());

  /// Whether the user has manually enabled offline mode
  bool get isManualOffline => false;

  /// Current issue code, if any
  String? get currentIssueCode {
    final s = state;
    if (s is SystemHealthIssue) return s.issueCode;
    return null;
  }

  /// Check system health (connectivity, time sync, etc.)
  /// Currently a no-op stub - returns healthy status.
  Future<void> checkHealth() async {
    emit(SystemHealthChecking());
    // TODO: Implement actual health checks:
    // - Network connectivity
    // - Server reachability
    // - Time synchronization
    // - Required permissions
    await Future.delayed(const Duration(milliseconds: 100));
    emit(SystemHealthOk());
  }

  /// Report a system issue
  void reportIssue(String issueCode) {
    emit(SystemHealthIssue(issueCode));
  }

  /// Clear current issue
  void clearIssue() {
    emit(SystemHealthOk());
  }
}

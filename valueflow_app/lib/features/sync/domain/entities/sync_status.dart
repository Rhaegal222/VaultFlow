import 'package:equatable/equatable.dart';

enum SyncState {
  idle,
  syncing,
  success,
  error,
  offline,
}

class SyncStatus extends Equatable {
  final SyncState state;
  final DateTime? lastSyncTime;
  final String? errorMessage;
  final int pendingChanges;

  const SyncStatus({
    required this.state,
    this.lastSyncTime,
    this.errorMessage,
    this.pendingChanges = 0,
  });

  factory SyncStatus.initial() {
    return const SyncStatus(state: SyncState.idle);
  }

  SyncStatus copyWith({
    SyncState? state,
    DateTime? lastSyncTime,
    String? errorMessage,
    int? pendingChanges,
  }) {
    return SyncStatus(
      state: state ?? this.state,
      lastSyncTime: lastSyncTime ?? this.lastSyncTime,
      errorMessage: errorMessage ?? this.errorMessage,
      pendingChanges: pendingChanges ?? this.pendingChanges,
    );
  }

  @override
  List<Object?> get props =>
      [state, lastSyncTime, errorMessage, pendingChanges];
}

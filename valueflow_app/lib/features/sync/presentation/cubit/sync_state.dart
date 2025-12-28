import 'package:equatable/equatable.dart';
import 'package:vaultflow/features/sync/domain/entities/sync_status.dart';

abstract class SyncState extends Equatable {
  const SyncState();
  @override
  List<Object?> get props => [];
}

class SyncInitial extends SyncState {}

class SyncUpdate extends SyncState {
  final SyncStatus status;
  const SyncUpdate(this.status);
  @override
  List<Object?> get props => [status];
}

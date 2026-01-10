// lib/features/debug/presentation/debug_database/cubit/database_debug_state.dart

import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/debug/domain/entities/database_debug_info.dart';

abstract class DatabaseDebugState extends Equatable {
  const DatabaseDebugState();

  @override
  List<Object?> get props => [];
}

class DatabaseDebugInitial extends DatabaseDebugState {}

class DatabaseDebugLoading extends DatabaseDebugState {}

class DatabaseDebugLoaded extends DatabaseDebugState {
  final DatabaseDebugInfo info;
  final bool isLoadingMore;

  const DatabaseDebugLoaded(this.info, {this.isLoadingMore = false});

  bool get canGoPrevious => info.pageIndex > 0;
  bool get canGoNext => (info.pageIndex + 1) * 20 < info.visibleCount;

  @override
  List<Object?> get props => [info, isLoadingMore];
}

class DatabaseDebugError extends DatabaseDebugState {
  final String message;

  const DatabaseDebugError(this.message);

  @override
  List<Object?> get props => [message];
}

class DatabaseDebugTableClearing extends DatabaseDebugState {}

class DatabaseDebugTableCleared extends DatabaseDebugState {
  final String tableName;

  const DatabaseDebugTableCleared(this.tableName);

  @override
  List<Object?> get props => [tableName];
}

class DatabaseDebugQueryExecuting extends DatabaseDebugState {}


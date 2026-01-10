// lib/features/system_health/presentation/cubit/system_health_state.dart

import 'package:equatable/equatable.dart';

abstract class SystemHealthState extends Equatable {
  const SystemHealthState();

  @override
  List<Object?> get props => [];
}

class SystemHealthHealthy extends SystemHealthState {
  const SystemHealthHealthy();
}

class SystemHealthChecking extends SystemHealthState {
  const SystemHealthChecking();
}

class SystemHealthIssue extends SystemHealthState {
  final String code;

  const SystemHealthIssue(this.code);

  @override
  List<Object?> get props => [code];
}

class SystemHealthError extends SystemHealthState {
  final String message;

  const SystemHealthError(this.message);

  @override
  List<Object?> get props => [message];
}

part of 'permission_action_cubit.dart';

abstract class PermissionActionState extends Equatable {
  const PermissionActionState();

  @override
  List<Object> get props => [];
}

class PermissionActionInitial extends PermissionActionState {}

class PermissionActionLoading extends PermissionActionState {}

class PermissionActionSuccess extends PermissionActionState {}

class PermissionActionError extends PermissionActionState {
  final String message;

  const PermissionActionError(this.message);

  @override
  List<Object> get props => [message];
}

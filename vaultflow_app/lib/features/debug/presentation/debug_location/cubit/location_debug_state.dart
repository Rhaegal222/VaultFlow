import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/debug/domain/entities/location_debug_info.dart';

abstract class LocationDebugState extends Equatable {
  const LocationDebugState();

  @override
  List<Object?> get props => [];
}

class LocationDebugInitial extends LocationDebugState {}

class LocationDebugLoading extends LocationDebugState {}

class LocationDebugLoaded extends LocationDebugState {
  final LocationDebugInfo info;

  const LocationDebugLoaded(this.info);

  @override
  List<Object?> get props => [info];
}

class LocationDebugError extends LocationDebugState {
  final String message;

  const LocationDebugError(this.message);

  @override
  List<Object?> get props => [message];
}


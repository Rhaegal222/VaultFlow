// FILE: lib/features/activities/presentation/cubit/activities_bootstrap/activities_bootstrap_state.dart
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';

abstract class ActivitiesBootstrapState extends Equatable {
  const ActivitiesBootstrapState();

  @override
  List<Object?> get props => [];
}

class ActivitiesBootstrapInitial extends ActivitiesBootstrapState {
  const ActivitiesBootstrapInitial();
}

class ActivitiesBootstrapLoading extends ActivitiesBootstrapState {
  const ActivitiesBootstrapLoading();
}

class ActivitiesBootstrapLoaded extends ActivitiesBootstrapState {
  final ActivitiesBootstrapEntity data;

  const ActivitiesBootstrapLoaded(this.data);

  @override
  List<Object?> get props => [data];
}

class ActivitiesBootstrapFailure extends ActivitiesBootstrapState {
  final String message;

  const ActivitiesBootstrapFailure(this.message);

  @override
  List<Object?> get props => [message];
}


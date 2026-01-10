// FILE: lib/features/activities/presentation/cubit/activity_detail/activity_detail_state.dart
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';

/// Base state for activity detail
abstract class ActivityDetailState extends Equatable {
  const ActivityDetailState();

  @override
  List<Object?> get props => [];
}

/// Initial state
class ActivityDetailInitial extends ActivityDetailState {
  const ActivityDetailInitial();
}

/// Loading state
class ActivityDetailLoading extends ActivityDetailState {
  const ActivityDetailLoading();
}

/// Success state with loaded activity
class ActivityDetailLoaded extends ActivityDetailState {
  final Activity activity;

  const ActivityDetailLoaded(this.activity);

  @override
  List<Object?> get props => [activity];
}

/// Failure state
class ActivityDetailFailure extends ActivityDetailState {
  final String message;

  const ActivityDetailFailure(this.message);

  @override
  List<Object?> get props => [message];
}


import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/daily_update.dart';

abstract class TimestampCubitState extends Equatable {
  const TimestampCubitState();

  @override
  List<Object?> get props => [];
}

class TimestampInitial extends TimestampCubitState {}

class TimestampLoading extends TimestampCubitState {}

class TimestampLoaded extends TimestampCubitState {
  final TimestampState state;
  final OfflineStatus? offlineStatus;
  final DailyUpdate? dailyUpdate;

  const TimestampLoaded(this.state, {this.offlineStatus, this.dailyUpdate});

  @override
  List<Object?> get props => [state, offlineStatus, dailyUpdate];
}

class TimestampError extends TimestampCubitState {
  final String message;
  final String? code;
  final String? uiMessageKey;

  const TimestampError(this.message, {this.code, this.uiMessageKey});

  @override
  List<Object?> get props => [message, code, uiMessageKey];
}


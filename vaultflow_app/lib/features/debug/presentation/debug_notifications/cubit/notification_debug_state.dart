import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/notifications/domain/models/pending_notification.dart';

abstract class NotificationDebugState extends Equatable {
  const NotificationDebugState();

  @override
  List<Object?> get props => [];
}

class NotificationDebugInitial extends NotificationDebugState {
  const NotificationDebugInitial();
}

class NotificationDebugLoading extends NotificationDebugState {
  const NotificationDebugLoading();
}

class NotificationDebugSuccess extends NotificationDebugState {
  final String message;

  const NotificationDebugSuccess(this.message);

  @override
  List<Object?> get props => [message];
}

class NotificationDebugError extends NotificationDebugState {
  final String error;

  const NotificationDebugError(this.error);

  @override
  List<Object?> get props => [error];
}

class NotificationDebugLoaded extends NotificationDebugState {
  final List<PendingNotification> pendingNotifications;

  const NotificationDebugLoaded(this.pendingNotifications);

  @override
  List<Object?> get props => [pendingNotifications];
}


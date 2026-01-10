import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/notifications/errors/notification_exceptions.dart';

class NotificationRetryPolicy {
  final int maxRetries;
  final Duration initialDelay;
  final double backoffFactor;
  final LogMessageUseCase? logger;

  const NotificationRetryPolicy({
    this.maxRetries = 3,
    this.initialDelay = const Duration(seconds: 2),
    this.backoffFactor = 2.0,
    this.logger,
  });

  Future<T> execute<T>(Future<T> Function() operation,
      {String? operationName}) async {
    int attempts = 0;
    Duration currentDelay = initialDelay;

    while (true) {
      try {
        attempts++;
        return await operation();
      } catch (e, st) {
        if (attempts >= maxRetries) {
          logger?.error(
            'Operation ${operationName ?? 'unknown'} failed after $attempts attempts',
            error: e,
            stackTrace: st,
          );
          if (e is NotificationException) rethrow;
          throw GenericNotificationException('Operation failed: $e', e);
        }

        logger?.warning(
          'Operation ${operationName ?? 'unknown'} failed (attempt $attempts/$maxRetries). Retrying in ${currentDelay.inSeconds}s...',
        );

        await Future.delayed(currentDelay);
        currentDelay *= backoffFactor;
      }
    }
  }
}


import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';

/// Extension methods for convenient logging with LogMessageUseCase
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';

/// Extension methods for convenient logging with LogMessageUseCase
extension LoggerExtensions on LogMessageUseCase {
  Future<void> debug(
    String message, {
    String? tag,
    Object? error,
    StackTrace? stackTrace,
    String? loggerName,
    String? category,
    LogOrigin? origin,
    String? workerName,
    String? correlationId,
    Map<String, dynamic>? data,
  }) {
    return call(LogEntry(
      level: LogLevel.debug,
      message: tag != null ? '[$tag] $message' : message,
      timestamp: DateTime.now(),
      error: error,
      stackTrace: stackTrace,
      tag: tag,
      loggerName: loggerName,
      category: category,
      origin: origin ?? LogOrigin.app,
      workerName: workerName,
      correlationId: correlationId,
      data: data,
    ));
  }

  Future<void> info(
    String message, {
    String? tag,
    Object? error,
    StackTrace? stackTrace,
    String? loggerName,
    String? category,
    LogOrigin? origin,
    String? workerName,
    String? correlationId,
    Map<String, dynamic>? data,
  }) {
    return call(LogEntry(
      level: LogLevel.info,
      message: tag != null ? '[$tag] $message' : message,
      timestamp: DateTime.now(),
      error: error,
      stackTrace: stackTrace,
      tag: tag,
      loggerName: loggerName,
      category: category,
      origin: origin ?? LogOrigin.app,
      workerName: workerName,
      correlationId: correlationId,
      data: data,
    ));
  }

  Future<void> warning(
    String message, {
    String? tag,
    Object? error,
    StackTrace? stackTrace,
    String? loggerName,
    String? category,
    LogOrigin? origin,
    String? workerName,
    String? correlationId,
    Map<String, dynamic>? data,
  }) {
    return call(LogEntry(
      level: LogLevel.warning,
      message: tag != null ? '[$tag] $message' : message,
      timestamp: DateTime.now(),
      error: error,
      stackTrace: stackTrace,
      tag: tag,
      loggerName: loggerName,
      category: category,
      origin: origin ?? LogOrigin.app,
      workerName: workerName,
      correlationId: correlationId,
      data: data,
    ));
  }

  Future<void> error(
    String message, {
    String? tag,
    Object? error,
    StackTrace? stackTrace,
    String? loggerName,
    String? category,
    LogOrigin? origin,
    String? workerName,
    String? correlationId,
    Map<String, dynamic>? data,
  }) {
    return call(LogEntry(
      level: LogLevel.error,
      message: tag != null ? '[$tag] $message' : message,
      timestamp: DateTime.now(),
      error: error,
      stackTrace: stackTrace,
      tag: tag,
      loggerName: loggerName,
      category: category,
      origin: origin ?? LogOrigin.app,
      workerName: workerName,
      correlationId: correlationId,
      data: data,
    ));
  }

  Future<void> fatal(
    String message, {
    String? tag,
    Object? error,
    StackTrace? stackTrace,
    String? loggerName,
    String? category,
    LogOrigin? origin,
    String? workerName,
    String? correlationId,
    Map<String, dynamic>? data,
  }) {
    return call(LogEntry(
      level: LogLevel.fatal,
      message: tag != null ? '[$tag] $message' : message,
      timestamp: DateTime.now(),
      error: error,
      stackTrace: stackTrace,
      tag: tag,
      loggerName: loggerName,
      category: category,
      origin: origin ?? LogOrigin.app,
      workerName: workerName,
      correlationId: correlationId,
      data: data,
    ));
  }
}


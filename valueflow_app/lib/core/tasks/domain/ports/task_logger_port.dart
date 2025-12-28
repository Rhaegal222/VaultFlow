/// Port for logging operations within background tasks.
/// This interface allows the background_tasks module to log messages
/// without depending directly on the logging module.
abstract class TaskLoggerPort {
  /// Log a debug message
  void debug(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data});

  /// Log an info message
  void info(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data});

  /// Log a warning message
  void warning(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data});

  /// Log an error message
  void error(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data});

  /// Log a fatal message
  void fatal(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data});
}

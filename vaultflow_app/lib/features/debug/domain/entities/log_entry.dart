import 'package:equatable/equatable.dart';

class LogEntry extends Equatable {
  final int id;
  final String level;
  final String tag;
  final String message;
  final String? error;
  final String? stackTrace;
  final DateTime timestamp;

  const LogEntry({
    required this.id,
    required this.level,
    required this.tag,
    required this.message,
    this.error,
    this.stackTrace,
    required this.timestamp,
  });

  @override
  List<Object?> get props => [
        id,
        level,
        tag,
        message,
        error,
        stackTrace,
        timestamp,
      ];
}

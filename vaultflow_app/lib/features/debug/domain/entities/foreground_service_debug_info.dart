import 'package:equatable/equatable.dart';

/// Entity representing debug information for the Foreground Service
class ForegroundServiceDebugInfo extends Equatable {
  final bool isRunning;
  final Duration gpsInterval;
  final int gpsExecutionCount;
  final String? lastGpsExecution;
  final String? lastGpsStatus;

  const ForegroundServiceDebugInfo({
    required this.isRunning,
    required this.gpsInterval,
    this.gpsExecutionCount = 0,
    this.lastGpsExecution,
    this.lastGpsStatus,
  });

  String get statusText => isRunning ? 'RUNNING' : 'STOPPED';

  String get intervalText {
    if (gpsInterval.inMinutes < 60) {
      return 'Ogni ${gpsInterval.inMinutes} min';
    }
    return 'Ogni ${gpsInterval.inHours} ora';
  }

  @override
  List<Object?> get props => [
        isRunning,
        gpsInterval,
        gpsExecutionCount,
        lastGpsExecution,
        lastGpsStatus,
      ];
}

import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/daily_update.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';

class TimestampState extends Equatable {
  final List<Timestamp> dailyTimestamps;
  final Timestamp? activeTimestamp;
  final bool isOffline;
  final int anomalyPercentage;
  final JustificationType? requiredJustification;
  final Timestamp? timestampToJustify;
  final DailyUpdate? dailyUpdate;
  final Map<DateTime, DailyUpdate>? weeklySchedule;

  const TimestampState({
    required this.dailyTimestamps,
    this.activeTimestamp,
    this.isOffline = false,
    this.anomalyPercentage = 0,
    this.requiredJustification,
    this.timestampToJustify,
    this.dailyUpdate,
    this.weeklySchedule,
  });

  @override
  List<Object?> get props => [
        dailyTimestamps,
        activeTimestamp,
        isOffline,
        anomalyPercentage,
        requiredJustification,
        timestampToJustify,
        dailyUpdate,
        weeklySchedule,
      ];

  bool get isActive => activeTimestamp != null;
  bool get isJustificationRequired => requiredJustification != null;

  TimestampState copyWith({
    List<Timestamp>? dailyTimestamps,
    Timestamp? activeTimestamp,
    bool? isOffline,
    int? anomalyPercentage,
    JustificationType? requiredJustification,
    Timestamp? timestampToJustify,
    DailyUpdate? dailyUpdate,
    Map<DateTime, DailyUpdate>? weeklySchedule,
    bool forceNullActiveTimestamp = false,
  }) {
    return TimestampState(
      dailyTimestamps: dailyTimestamps ?? this.dailyTimestamps,
      activeTimestamp: forceNullActiveTimestamp
          ? null
          : (activeTimestamp ?? this.activeTimestamp),
      isOffline: isOffline ?? this.isOffline,
      anomalyPercentage: anomalyPercentage ?? this.anomalyPercentage,
      requiredJustification:
          requiredJustification ?? this.requiredJustification,
      timestampToJustify: timestampToJustify ?? this.timestampToJustify,
      dailyUpdate: dailyUpdate ?? this.dailyUpdate,
      weeklySchedule: weeklySchedule ?? this.weeklySchedule,
    );
  }
}


import 'package:intl/intl.dart';
import 'package:vaultflow_app/features/timestamp/data/models/daily_update_model.dart';
import 'package:vaultflow_app/features/timestamp/data/models/timestamp_model.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart'; // Assicurati che l'import sia corretto per JustificationType

class TimestampStateModel extends TimestampState {
  final bool hasPendingSync;
  final DateTime? lastSyncAt;

  const TimestampStateModel({
    required super.dailyTimestamps,
    super.activeTimestamp,
    super.isOffline,
    super.anomalyPercentage,
    super.requiredJustification,
    super.timestampToJustify,
    super.dailyUpdate,
    super.weeklySchedule,
    this.hasPendingSync = false,
    this.lastSyncAt,
  });

  factory TimestampStateModel.fromJson(Map<String, dynamic> json) {
    // 1. Parse Active Timestamp
    final activeJson = json['marcatempo_attivo'];
    final Timestamp? activeTimestamp = activeJson != null
        ? TimestampModel.fromJson(activeJson as Map<String, dynamic>)
        : null;

    // 2. Parse Daily Timestamps
    final dailyJson = json['marcatempi_giornalieri'] as List<dynamic>?;
    final List<Timestamp> dailyTimestamps = dailyJson
            ?.map(
                (item) => TimestampModel.fromJson(item as Map<String, dynamic>))
            .toList() ??
        [];

    // 3. Parse Anomaly
    final int anomalyPercentage = (json['anomalia'] as num?)?.toInt() ?? 0;

    // 4. Parse Weekly Schedule & Extract Daily Update
    final Map<DateTime, DailyUpdateModel>? weeklySchedule;
    DailyUpdateModel? dailyUpdateFromMap;

    final weeklyScheduleJson = json['weekly_schedule'] as Map<String, dynamic>?;

    if (weeklyScheduleJson != null) {
      weeklySchedule = {};
      final now = DateTime.now();
      // Formatta oggi come fa il backend: yyyy-MM-dd
      final todayStr = DateFormat('yyyy-MM-dd').format(now);

      weeklyScheduleJson.forEach((key, value) {
        if (value != null) {
          final date = DateTime.parse(key);
          final model =
              DailyUpdateModel.fromJson(value as Map<String, dynamic>);
          weeklySchedule![date] = model;

          // Se la chiave corrisponde a oggi, usalo come dailyUpdate
          if (key == todayStr) {
            dailyUpdateFromMap = model;
          }
        }
      });
    } else {
      weeklySchedule = null;
    }

    // 5. Determine Daily Update (Fallback al campo root se esiste ancora, altrimenti usa quello estratto)
    final dailyUpdateJson = json['daily_update'];
    final dailyUpdate = dailyUpdateJson != null
        ? DailyUpdateModel.fromJson(dailyUpdateJson as Map<String, dynamic>)
        : dailyUpdateFromMap;

    // 6. Determine Justification Requirements
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);

    final allTimestampsToCheck = [
      if (activeTimestamp != null) activeTimestamp,
      ...dailyTimestamps,
    ];

    final timestampsRequiringJustification = allTimestampsToCheck.where(
      (t) {
        if (t.start.isBefore(today)) return false;
        return t.requiredJustification != null;
      },
    );

    final Timestamp? timestampToJustify =
        timestampsRequiringJustification.isNotEmpty
            ? timestampsRequiringJustification.first
            : null;

    final JustificationType? requiredJustification =
        timestampToJustify?.requiredJustification;

    return TimestampStateModel(
      dailyTimestamps: dailyTimestamps,
      activeTimestamp: activeTimestamp,
      isOffline: false,
      anomalyPercentage: anomalyPercentage,
      requiredJustification: requiredJustification,
      timestampToJustify: timestampToJustify,
      dailyUpdate: dailyUpdate,
      weeklySchedule: weeklySchedule,
      hasPendingSync: false,
      lastSyncAt: DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'marcatempo_attivo': activeTimestamp != null
          ? (activeTimestamp as TimestampModel).toJson()
          : null,
      'marcatempi_giornalieri':
          dailyTimestamps.map((t) => (t as TimestampModel).toJson()).toList(),
      'anomalia': anomalyPercentage,
      'daily_update': (dailyUpdate as DailyUpdateModel?)?.toJson(),
      'weekly_schedule': weeklySchedule?.map((key, value) => MapEntry(
          DateFormat('yyyy-MM-dd').format(key),
          (value as DailyUpdateModel).toJson())),
    };
  }
}


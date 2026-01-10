import 'package:freezed_annotation/freezed_annotation.dart';

part 'time_models.freezed.dart';
part 'time_models.g.dart';

@freezed
abstract class TimeState with _$TimeState {
  const factory TimeState({
    @JsonKey(name: 'server_time') required String serverTime,
    @JsonKey(name: 'timezone') required String timezone,
    @JsonKey(name: 'is_dst') required bool isDst,
    @JsonKey(name: 'offset') required String offset,
    @JsonKey(name: 'server_timestamp') required String serverTimestamp,
  }) = _TimeState;

  factory TimeState.fromJson(Map<String, dynamic> json) =>
      _$TimeStateFromJson(json);
}

/// time/detailed: mantiene i campi base + sezioni extra.
@freezed
abstract class TimeDetailed with _$TimeDetailed {
  const factory TimeDetailed({
    // Base uniforme
    @JsonKey(name: 'server_time') required String serverTime,
    @JsonKey(name: 'timezone') required String timezone,
    @JsonKey(name: 'is_dst') required bool isDst,
    @JsonKey(name: 'offset') required String offset,
    @JsonKey(name: 'server_timestamp') required String serverTimestamp,

    // Extra di debug
    TimeDebugInfo? debug,

    // Info server
    @JsonKey(name: 'server_info') ServerInfo? serverInfo,
  }) = _TimeDetailed;

  factory TimeDetailed.fromJson(Map<String, dynamic> json) =>
      _$TimeDetailedFromJson(json);
}

@freezed
abstract class TimeDebugInfo with _$TimeDebugInfo {
  const factory TimeDebugInfo({
    @JsonKey(name: 'formatted_date')
    required String formattedDate, // dd/MM/YYYY
    @JsonKey(name: 'formatted_time') required String formattedTime, // HH:mm:ss
    @JsonKey(name: 'day_of_week') required String dayOfWeek, // Monday
    @JsonKey(name: 'day_of_week_italian') required String dayOfWeekItalian,
    @JsonKey(name: 'week_number') required int weekNumber,
    @JsonKey(name: 'month_name') required String monthName, // February
    @JsonKey(name: 'month_name_italian') required String monthNameItalian,
    @JsonKey(name: 'unix_timestamp') required int unixTimestamp,
    @JsonKey(name: 'iso_date') required String isoDate, // YYYY-MM-DD
    @JsonKey(name: 'iso_time') required String isoTime, // HH:mm:ss
    @JsonKey(name: 'quarter') required int quarter, // 1..4
    @JsonKey(name: 'is_weekend') required bool isWeekend,
    @JsonKey(name: 'days_in_month') required int daysInMonth,
  }) = _TimeDebugInfo;

  factory TimeDebugInfo.fromJson(Map<String, dynamic> json) =>
      _$TimeDebugInfoFromJson(json);
}

@freezed
abstract class ServerInfo with _$ServerInfo {
  const factory ServerInfo({
    @JsonKey(name: 'php_timezone') required String phpTimezone,
    @JsonKey(name: 'server_name') required String serverName,
    @JsonKey(name: 'php_version') required String phpVersion,
    @JsonKey(name: 'laravel_version') required String laravelVersion,
  }) = _ServerInfo;

  factory ServerInfo.fromJson(Map<String, dynamic> json) =>
      _$ServerInfoFromJson(json);
}

/// time/compare: campi base + differenze vs client.
@freezed
abstract class TimeCompareResult with _$TimeCompareResult {
  const factory TimeCompareResult({
    // Base uniforme (server)
    @JsonKey(name: 'server_time') required String serverTime,
    @JsonKey(name: 'timezone') required String timezone,
    @JsonKey(name: 'is_dst') required bool isDst,
    @JsonKey(name: 'offset') required String offset,
    @JsonKey(name: 'server_timestamp') required String serverTimestamp,

    // Specifici di confronto
    @JsonKey(name: 'client_time') required String clientTime, // ISO8601
    @JsonKey(name: 'difference_seconds') required int differenceSeconds,
    @JsonKey(name: 'difference_minutes') required double differenceMinutes,
    @JsonKey(name: 'is_synced') required bool isSynced,
    @JsonKey(name: 'sync_threshold_seconds') required int syncThresholdSeconds,
    @JsonKey(name: 'client_ahead') required bool clientAhead,
  }) = _TimeCompareResult;

  factory TimeCompareResult.fromJson(Map<String, dynamic> json) =>
      _$TimeCompareResultFromJson(json);
}

/// time/health: campi base + stato servizio.
@freezed
abstract class TimeHealth with _$TimeHealth {
  const factory TimeHealth({
    // Base uniforme
    @JsonKey(name: 'server_time') required String serverTime,
    @JsonKey(name: 'timezone') required String timezone,
    @JsonKey(name: 'is_dst') required bool isDst,
    @JsonKey(name: 'offset') required String offset,
    @JsonKey(name: 'server_timestamp') required String serverTimestamp,

    // Health
    @JsonKey(name: 'status') required String status, // "healthy" | ...
    @JsonKey(name: 'uptime') String? uptime,
    @JsonKey(name: 'version') required String version,
  }) = _TimeHealth;

  factory TimeHealth.fromJson(Map<String, dynamic> json) =>
      _$TimeHealthFromJson(json);
}

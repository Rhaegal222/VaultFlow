// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'time_models.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

_TimeState _$TimeStateFromJson(Map<String, dynamic> json) => _TimeState(
      serverTime: json['server_time'] as String,
      timezone: json['timezone'] as String,
      isDst: json['is_dst'] as bool,
      offset: json['offset'] as String,
      serverTimestamp: json['server_timestamp'] as String,
    );

Map<String, dynamic> _$TimeStateToJson(_TimeState instance) =>
    <String, dynamic>{
      'server_time': instance.serverTime,
      'timezone': instance.timezone,
      'is_dst': instance.isDst,
      'offset': instance.offset,
      'server_timestamp': instance.serverTimestamp,
    };

_TimeDetailed _$TimeDetailedFromJson(Map<String, dynamic> json) =>
    _TimeDetailed(
      serverTime: json['server_time'] as String,
      timezone: json['timezone'] as String,
      isDst: json['is_dst'] as bool,
      offset: json['offset'] as String,
      serverTimestamp: json['server_timestamp'] as String,
      debug: json['debug'] == null
          ? null
          : TimeDebugInfo.fromJson(json['debug'] as Map<String, dynamic>),
      serverInfo: json['server_info'] == null
          ? null
          : ServerInfo.fromJson(json['server_info'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$TimeDetailedToJson(_TimeDetailed instance) =>
    <String, dynamic>{
      'server_time': instance.serverTime,
      'timezone': instance.timezone,
      'is_dst': instance.isDst,
      'offset': instance.offset,
      'server_timestamp': instance.serverTimestamp,
      'debug': instance.debug,
      'server_info': instance.serverInfo,
    };

_TimeDebugInfo _$TimeDebugInfoFromJson(Map<String, dynamic> json) =>
    _TimeDebugInfo(
      formattedDate: json['formatted_date'] as String,
      formattedTime: json['formatted_time'] as String,
      dayOfWeek: json['day_of_week'] as String,
      dayOfWeekItalian: json['day_of_week_italian'] as String,
      weekNumber: (json['week_number'] as num).toInt(),
      monthName: json['month_name'] as String,
      monthNameItalian: json['month_name_italian'] as String,
      unixTimestamp: (json['unix_timestamp'] as num).toInt(),
      isoDate: json['iso_date'] as String,
      isoTime: json['iso_time'] as String,
      quarter: (json['quarter'] as num).toInt(),
      isWeekend: json['is_weekend'] as bool,
      daysInMonth: (json['days_in_month'] as num).toInt(),
    );

Map<String, dynamic> _$TimeDebugInfoToJson(_TimeDebugInfo instance) =>
    <String, dynamic>{
      'formatted_date': instance.formattedDate,
      'formatted_time': instance.formattedTime,
      'day_of_week': instance.dayOfWeek,
      'day_of_week_italian': instance.dayOfWeekItalian,
      'week_number': instance.weekNumber,
      'month_name': instance.monthName,
      'month_name_italian': instance.monthNameItalian,
      'unix_timestamp': instance.unixTimestamp,
      'iso_date': instance.isoDate,
      'iso_time': instance.isoTime,
      'quarter': instance.quarter,
      'is_weekend': instance.isWeekend,
      'days_in_month': instance.daysInMonth,
    };

_ServerInfo _$ServerInfoFromJson(Map<String, dynamic> json) => _ServerInfo(
      phpTimezone: json['php_timezone'] as String,
      serverName: json['server_name'] as String,
      phpVersion: json['php_version'] as String,
      laravelVersion: json['laravel_version'] as String,
    );

Map<String, dynamic> _$ServerInfoToJson(_ServerInfo instance) =>
    <String, dynamic>{
      'php_timezone': instance.phpTimezone,
      'server_name': instance.serverName,
      'php_version': instance.phpVersion,
      'laravel_version': instance.laravelVersion,
    };

_TimeCompareResult _$TimeCompareResultFromJson(Map<String, dynamic> json) =>
    _TimeCompareResult(
      serverTime: json['server_time'] as String,
      timezone: json['timezone'] as String,
      isDst: json['is_dst'] as bool,
      offset: json['offset'] as String,
      serverTimestamp: json['server_timestamp'] as String,
      clientTime: json['client_time'] as String,
      differenceSeconds: (json['difference_seconds'] as num).toInt(),
      differenceMinutes: (json['difference_minutes'] as num).toDouble(),
      isSynced: json['is_synced'] as bool,
      syncThresholdSeconds: (json['sync_threshold_seconds'] as num).toInt(),
      clientAhead: json['client_ahead'] as bool,
    );

Map<String, dynamic> _$TimeCompareResultToJson(_TimeCompareResult instance) =>
    <String, dynamic>{
      'server_time': instance.serverTime,
      'timezone': instance.timezone,
      'is_dst': instance.isDst,
      'offset': instance.offset,
      'server_timestamp': instance.serverTimestamp,
      'client_time': instance.clientTime,
      'difference_seconds': instance.differenceSeconds,
      'difference_minutes': instance.differenceMinutes,
      'is_synced': instance.isSynced,
      'sync_threshold_seconds': instance.syncThresholdSeconds,
      'client_ahead': instance.clientAhead,
    };

_TimeHealth _$TimeHealthFromJson(Map<String, dynamic> json) => _TimeHealth(
      serverTime: json['server_time'] as String,
      timezone: json['timezone'] as String,
      isDst: json['is_dst'] as bool,
      offset: json['offset'] as String,
      serverTimestamp: json['server_timestamp'] as String,
      status: json['status'] as String,
      uptime: json['uptime'] as String?,
      version: json['version'] as String,
    );

Map<String, dynamic> _$TimeHealthToJson(_TimeHealth instance) =>
    <String, dynamic>{
      'server_time': instance.serverTime,
      'timezone': instance.timezone,
      'is_dst': instance.isDst,
      'offset': instance.offset,
      'server_timestamp': instance.serverTimestamp,
      'status': instance.status,
      'uptime': instance.uptime,
      'version': instance.version,
    };

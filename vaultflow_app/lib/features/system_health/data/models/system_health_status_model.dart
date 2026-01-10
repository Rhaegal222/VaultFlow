// lib/features/system_health/data/models/system_health_status_model.dart

import 'package:vaultflow_app/features/system_health/data/models/check_result_model.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_health_status.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';

/// Model for SystemHealthStatus with serialization
class SystemHealthStatusModel extends SystemHealthStatus {
  const SystemHealthStatusModel({
    required super.results,
    required super.timestamp,
  });

  factory SystemHealthStatusModel.fromEntity(SystemHealthStatus entity) {
    return SystemHealthStatusModel(
      results: entity.results,
      timestamp: entity.timestamp,
    );
  }

  Map<String, dynamic> toJson() => {
        'results': results.map(
          (key, value) => MapEntry(
            key.name,
            SystemCheckResultModel.fromEntity(value).toJson(),
          ),
        ),
        'timestamp': timestamp.toIso8601String(),
      };

  factory SystemHealthStatusModel.fromJson(Map<String, dynamic> json) {
    final resultsMap = json['results'] as Map<String, dynamic>;
    final results = resultsMap.map(
      (key, value) => MapEntry(
        CheckId.values.firstWhere((e) => e.name == key),
        SystemCheckResultModel.fromJson(value as Map<String, dynamic>),
      ),
    );

    return SystemHealthStatusModel(
      results: results,
      timestamp: DateTime.parse(json['timestamp'] as String),
    );
  }
}


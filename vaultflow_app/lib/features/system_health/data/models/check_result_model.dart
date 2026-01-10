// lib/features/system_health/data/models/check_result_model.dart

import 'package:vaultflow_app/features/system_health/domain/entities/system_check_result.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';

/// Model for SystemCheckResult with serialization
class SystemCheckResultModel extends SystemCheckResult {
  const SystemCheckResultModel({
    required super.checkId,
    required super.success,
    super.message,
    super.skipped,
    required super.timestamp,
  });

  factory SystemCheckResultModel.fromEntity(SystemCheckResult entity) {
    return SystemCheckResultModel(
      checkId: entity.checkId,
      success: entity.success,
      message: entity.message,
      skipped: entity.skipped,
      timestamp: entity.timestamp,
    );
  }

  Map<String, dynamic> toJson() => {
        'checkId': checkId.name,
        'success': success,
        'message': message,
        'skipped': skipped,
        'timestamp': timestamp.toIso8601String(),
      };

  factory SystemCheckResultModel.fromJson(Map<String, dynamic> json) {
    return SystemCheckResultModel(
      checkId: CheckId.values.firstWhere(
        (e) => e.name == json['checkId'],
      ),
      success: json['success'] as bool,
      message: json['message'] as String?,
      skipped: json['skipped'] as bool? ?? false,
      timestamp: DateTime.parse(json['timestamp'] as String),
    );
  }
}


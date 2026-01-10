import 'package:vaultflow_app/features/activities/data/models/activity_model.dart';
import 'package:vaultflow_app/features/permissions/data/models/permission_model.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/daily_update.dart';

class DailyUpdateModel extends DailyUpdate {
  const DailyUpdateModel({
    required super.isWorkingDay,
    super.activity,
    super.permission,
  });

  factory DailyUpdateModel.fromJson(Map<String, dynamic> json) {
    return DailyUpdateModel(
      isWorkingDay: json['is_lavorativo'] as bool? ?? false,
      activity: json['attivita'] != null
          ? ActivityModel.fromJson(json['attivita'] as Map<String, dynamic>)
          : null,
      permission: json['permesso'] != null
          ? PermissionModel.fromJson(json['permesso'] as Map<String, dynamic>)
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'is_lavorativo': isWorkingDay,
      'attivita':
          activity != null ? (activity as ActivityModel).toJson() : null,
      'permesso':
          permission != null ? (permission as PermissionModel).toJson() : null,
    };
  }
}


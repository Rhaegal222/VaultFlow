import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';

class DailyUpdate extends Equatable {
  final bool isWorkingDay;
  final Activity? activity;
  final Permission? permission;

  const DailyUpdate({
    required this.isWorkingDay,
    this.activity,
    this.permission,
  });

  @override
  List<Object?> get props => [isWorkingDay, activity, permission];
}


import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';
import 'package:vaultflow_app/features/auth/domain/entities/work_schedule.dart';

class ActivityAssignee extends Equatable {
  final int id;
  final int? activityId;
  final int? employeeId;
  final Employee? employee;
  final List<WorkSchedule> orariLavorativi;

  const ActivityAssignee({
    required this.id,
    this.activityId,
    this.employeeId,
    this.employee,
    this.orariLavorativi = const [],
  });

  @override
  List<Object?> get props =>
      [id, activityId, employeeId, employee, orariLavorativi];
}


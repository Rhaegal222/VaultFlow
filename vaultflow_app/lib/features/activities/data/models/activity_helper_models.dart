// Equatable removed
import 'package:vaultflow_app/features/activities/data/models/vehicle_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_assignee.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_manager.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_vehicle.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';
import 'package:vaultflow_app/features/auth/data/models/work_schedule_model.dart';
import 'package:vaultflow_app/features/auth/domain/entities/work_schedule.dart';

class ActivityManagerModel extends ActivityManager {
  final int? managerId;
  final int? ticket;

  const ActivityManagerModel({
    required super.id,
    this.managerId,
    this.ticket,
    super.employee,
  });

  factory ActivityManagerModel.fromJson(Map<String, dynamic> json) {
    return ActivityManagerModel(
      id: json['id'] as int,
      managerId: json['fk_responsabile'] as int?,
      ticket: json['ticket'] is Map
          ? json['ticket']['id'] as int?
          : json['ticket'] as int?,
      employee: json['dipendente'] != null
          ? EmployeeModel.fromJson(json['dipendente'])
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'fk_responsabile': managerId,
      'ticket': ticket,
      'dipendente': (employee as EmployeeModel?)?.toJson(),
    };
  }

  @override
  List<Object?> get props => [id, managerId, ticket, employee];
}

class ActivityAssigneeModel extends ActivityAssignee {
  const ActivityAssigneeModel({
    required super.id,
    super.activityId,
    super.employeeId,
    super.employee,
    super.orariLavorativi,
  });

  factory ActivityAssigneeModel.fromJson(Map<String, dynamic> json) {
    return ActivityAssigneeModel(
      id: json['id'] as int,
      activityId: json['fk_attivita'] as int?,
      employeeId: json['fk_dipendente'] as int?,
      employee: json['dipendente'] != null
          ? EmployeeModel.fromJson(json['dipendente'])
          : null,
      orariLavorativi: json['orari'] != null
          ? (json['orari'] as List)
              .map((e) => WorkScheduleModel.fromJson(e))
              .toList()
              .cast<WorkSchedule>()
          : <WorkSchedule>[],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'fk_attivita': activityId,
      'fk_dipendente': employeeId,
      'dipendente': (employee as EmployeeModel?)?.toJson(),
      'orari': orariLavorativi
          .map((e) => (e as WorkScheduleModel).toJson())
          .toList(),
    };
  }
}

class ActivityVehicleModel extends ActivityVehicle {
  const ActivityVehicleModel({
    required super.id,
    super.activityId,
    super.vehicleId,
    super.vehicle,
  });

  factory ActivityVehicleModel.fromJson(Map<String, dynamic> json) {
    return ActivityVehicleModel(
      id: json['id'] as int,
      activityId: json['fk_attivita'] as int?,
      vehicleId: json['fk_automezzo'] as int?,
      vehicle: json['automezzo'] != null
          ? VehicleModel.fromJson(json['automezzo'])
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'fk_attivita': activityId,
      'fk_automezzo': vehicleId,
      'automezzo': (vehicle as VehicleModel?)?.toJson(),
    };
  }

  @override
  List<Object?> get props => [id, activityId, vehicleId, vehicle];
}


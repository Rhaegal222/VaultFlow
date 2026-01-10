import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/common/models/lookup.dart';
import 'package:vaultflow_app/features/activities/data/models/activity_helper_models.dart';
import 'package:vaultflow_app/features/activities/data/models/job_model.dart';
import 'package:vaultflow_app/features/activities/data/models/planning_model.dart';
import 'package:vaultflow_app/features/activities/data/models/report_model.dart';
import 'package:vaultflow_app/features/activities/data/models/vehicle_model.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';
import 'package:vaultflow_app/features/auth/data/models/user_model.dart';

/// Domain entity representing an activity
class ActivityEntity extends Equatable {
  final int id;
  final int? planningId;
  final int? managerId;
  final int? jobId;
  final int? statusId;
  final String? userId;
  final bool onCall;
  final int? typeId;
  final EmployeeModel? responsibleEmployee;
  final List<VehicleModel>? vehicleList;
  final List<EmployeeModel>? employeeList;
  final PlanningModel? planning;
  final JobModel? job;
  final ActivityManagerModel? manager;
  final Lookup? status;
  final Lookup? type;
  final UserModel? user;
  final ReportModel? report;
  final List<ActivityAssigneeModel>? employees;
  final List<ActivityVehicleModel>? vehicles;
  final bool? consortium;
  final int? ticket;

  const ActivityEntity({
    required this.id,
    this.planningId,
    this.managerId,
    this.jobId,
    this.statusId,
    this.userId,
    this.onCall = false,
    this.typeId,
    this.responsibleEmployee,
    this.vehicleList,
    this.employeeList,
    this.planning,
    this.job,
    this.manager,
    this.status,
    this.type,
    this.user,
    this.report,
    this.employees,
    this.vehicles,
    this.consortium,
    this.ticket,
  });

  @override
  List<Object?> get props => [
        id,
        planningId,
        managerId,
        jobId,
        statusId,
        userId,
        onCall,
        typeId,
        responsibleEmployee,
        vehicleList,
        employeeList,
        planning,
        job,
        manager,
        status,
        type,
        user,
        report,
        employees,
        vehicles,
        consortium,
        ticket,
      ];
}


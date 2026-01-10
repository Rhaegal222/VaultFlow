import 'package:vaultflow_app/features/activities/data/models/activity_helper_models.dart';
import 'package:vaultflow_app/features/activities/data/models/activity_status_model.dart';
import 'package:vaultflow_app/features/activities/data/models/activity_type_model.dart';
import 'package:vaultflow_app/features/activities/data/models/activity_note_model.dart';
import 'package:vaultflow_app/features/activities/data/models/ticket_model.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';
import 'package:vaultflow_app/features/activities/data/models/job_model.dart';
import 'package:vaultflow_app/features/activities/data/models/planning_model.dart';
import 'package:vaultflow_app/features/activities/data/models/report_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_manager.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_vehicle.dart';
import 'package:vaultflow_app/features/activities/domain/entities/report.dart';
import 'package:vaultflow_app/features/auth/data/models/user_model.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/activities/data/models/vehicle_model.dart';

class ActivityModel extends Activity {
  const ActivityModel({
    required super.id,
    super.job,
    super.responsible,
    super.assignees,
    super.status,
    super.type,
    super.planning,
    List<ActivityVehicle>? vehicles,
    ActivityManager? manager,
    UserEntity? user,
    Report? report,
    super.consortium,
    super.ticket,
    super.notes,
  }) : super(
          vehicles: vehicles,
          manager: manager,
          user: user,
          report: report,
        );

  factory ActivityModel.fromJson(Map<String, dynamic> json) {
    return ActivityModel(
      id: json['id'],
      job:
          json['commessa'] != null ? JobModel.fromJson(json['commessa']) : null,
      responsible: json['dipendente_responsabile'] != null
          ? EmployeeModel.fromJson(json['dipendente_responsabile'])
          : null,
      assignees: json['dipendenti'] != null
          ? (json['dipendenti'] as List)
              .map((e) => ActivityAssigneeModel.fromJson(e))
              .toList()
          : [],
      status: json['stato'] != null
          ? ActivityStatusModel.fromJson(json['stato'])
          : null,
      type: json['tipo'] != null
          ? ActivityTypeModel.fromJson(json['tipo'])
          : null,
      planning: json['pianificazione'] != null
          ? PlanningModel.fromJson(json['pianificazione'])
          : null,
      vehicles: json['lista_automezzi'] != null
          ? (json['lista_automezzi'] as List)
              .map((e) => ActivityVehicle(
                    id: e['id'] as int,
                    vehicle: VehicleModel.fromJson(e),
                  ))
              .toList()
          : [],
      manager: json['responsabile'] != null
          ? ActivityManagerModel.fromJson(json['responsabile'])
          : null,
      user: json['utente'] != null ? UserModel.fromJson(json['utente']) : null,
      report: json['rapportino'] != null
          ? ReportModel.fromJson(json['rapportino'])
          : null,
      consortium: json['consorzio'] == 1,
      ticket:
          json['ticket'] != null ? TicketModel.fromJson(json['ticket']) : null,
      notes: json['note'] != null
          ? (json['note'] as List)
              .map((e) => ActivityNoteModel.fromJson(e))
              .toList()
          : [],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'commessa': job != null ? (job as JobModel).toJson() : null,
      'dipendente_responsabile':
          responsible != null ? (responsible as EmployeeModel).toJson() : null,
      'dipendenti':
          assignees.map((e) => (e as ActivityAssigneeModel).toJson()).toList(),
      'stato': status != null ? (status as ActivityStatusModel).toJson() : null,
      'tipo': type != null ? (type as ActivityTypeModel).toJson() : null,
      'pianificazione':
          planning != null ? (planning as PlanningModel).toJson() : null,
      'lista_automezzi':
          vehicles?.map((e) => (e.vehicle as VehicleModel).toJson()).toList(),
      'responsabile':
          manager != null ? (manager as ActivityManagerModel).toJson() : null,
      'utente': user != null ? (user as UserModel).toJson() : null,
      'rapportino': report != null ? (report as ReportModel).toJson() : null,
      'consorzio': consortium == true ? 1 : 0,
      'ticket': ticket,
      'note': notes?.map((e) => (e as ActivityNoteModel).toJson()).toList(),
    };
  }
}


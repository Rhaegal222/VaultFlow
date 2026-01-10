import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_assignee.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_manager.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_status.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_type.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_vehicle.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';
import 'package:vaultflow_app/features/activities/domain/entities/job.dart';
import 'package:vaultflow_app/features/activities/domain/entities/planning.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_note.dart';
import 'package:vaultflow_app/features/activities/domain/entities/report.dart';
import 'package:vaultflow_app/features/activities/domain/entities/ticket.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

class Activity extends Equatable {
  final int id;
  final Job? job;
  final Employee? responsible;
  final List<ActivityAssignee> assignees;
  final ActivityStatus? status;
  final ActivityType? type;
  final Planning? planning;
  final List<ActivityVehicle>? vehicles;
  final ActivityManager? manager;
  final UserEntity? user;
  final Report? report;
  final bool? consortium;
  final Ticket? ticket;
  final List<ActivityNote>? notes;

  const Activity({
    required this.id,
    this.job,
    this.responsible,
    this.assignees = const [],
    this.status,
    this.type,
    this.planning,
    this.vehicles,
    this.manager,
    this.user,
    this.report,
    this.consortium,
    this.ticket,
    this.notes,
  });

  @override
  List<Object?> get props => [
        id,
        job,
        responsible,
        assignees,
        status,
        type,
        planning,
        vehicles,
        manager,
        user,
        report,
        consortium,
        ticket,
        notes,
      ];
}


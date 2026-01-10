import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';

class ActivityManager extends Equatable {
  final int id;
  final Employee? employee;

  const ActivityManager({
    required this.id,
    this.employee,
  });

  @override
  List<Object?> get props => [id, employee];
}


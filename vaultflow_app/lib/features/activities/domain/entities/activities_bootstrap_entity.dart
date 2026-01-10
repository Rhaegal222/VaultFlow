import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/common/models/lookup.dart';
import 'package:vaultflow_app/features/auth/data/models/company_model.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';

/// Domain entity for activities bootstrap data (filter options)
class ActivitiesBootstrapEntity extends Equatable {
  final List<Lookup> planningTypes;
  final List<Lookup> planningStatuses;
  final List<Lookup> activityTypes;
  final List<EmployeeModel> managers;
  final List<CompanyModel> internalCompanies;
  final List<CompanyModel> externalCompanies;

  const ActivitiesBootstrapEntity({
    required this.planningTypes,
    required this.planningStatuses,
    required this.activityTypes,
    required this.managers,
    required this.internalCompanies,
    required this.externalCompanies,
  });

  @override
  List<Object?> get props => [
        planningTypes,
        planningStatuses,
        activityTypes,
        managers,
        internalCompanies,
        externalCompanies,
      ];
}


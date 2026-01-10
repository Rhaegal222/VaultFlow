import 'package:vaultflow_app/common/models/lookup.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';
import 'package:vaultflow_app/features/auth/data/models/company_model.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';

class ActivitiesBootstrapModel extends ActivitiesBootstrapEntity {
  const ActivitiesBootstrapModel({
    required super.planningTypes,
    required super.planningStatuses,
    required super.activityTypes,
    required super.managers,
    required super.internalCompanies,
    required super.externalCompanies,
  });

  factory ActivitiesBootstrapModel.fromJson(Map<String, dynamic> json) {
    return ActivitiesBootstrapModel(
      planningTypes: (json['tipi_pianificazione'] as List<dynamic>?)
              ?.map((e) => Lookup.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
      planningStatuses: (json['stati_pianificazione'] as List<dynamic>?)
              ?.map((e) => Lookup.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
      activityTypes: (json['tipi_attivita'] as List<dynamic>?)
              ?.map((e) => Lookup.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
      managers: (json['responsabili'] as List<dynamic>?)
              ?.map((e) => EmployeeModel.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
      internalCompanies: (json['aziende_interne'] as List<dynamic>?)
              ?.map((e) => CompanyModel.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
      externalCompanies: (json['aziende_esterne'] as List<dynamic>?)
              ?.map((e) => CompanyModel.fromJson(e as Map<String, dynamic>))
              .toList() ??
          [],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'tipi_pianificazione': planningTypes.map((e) => e.toJson()).toList(),
      'stati_pianificazione': planningStatuses.map((e) => e.toJson()).toList(),
      'tipi_attivita': activityTypes.map((e) => e.toJson()).toList(),
      'responsabili': managers.map((e) => e.toJson()).toList(),
      'aziende_interne': internalCompanies.map((e) => e.toJson()).toList(),
      'aziende_esterne': externalCompanies.map((e) => e.toJson()).toList(),
    };
  }
}


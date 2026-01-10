import 'package:vaultflow_app/features/activities/data/models/customer_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/job.dart';

class JobModel extends Job {
  const JobModel({
    required super.id,
    required super.code,
    required super.year,
    required super.formattedCode,
    required super.description,
    super.customer,
  });

  factory JobModel.fromJson(Map<String, dynamic> json) {
    return JobModel(
      id: json['id'],
      code: json['CodiceCommessa']?.toString() ?? '',
      year: json['anno'],
      formattedCode: json['codice_commessa_formattato']?.toString() ?? '',
      description: json['OggettoCommessa'] ?? '',
      customer: json['cliente'] != null
          ? CustomerModel.fromJson(json['cliente'])
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'CodiceCommessa': code,
      'codice_commessa_formattato': formattedCode,
      'OggettoCommessa': description,
      'cliente': customer != null ? (customer as CustomerModel).toJson() : null,
    };
  }
}


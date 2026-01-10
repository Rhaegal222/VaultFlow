import 'package:vaultflow_app/features/auth/data/models/company_model.dart';
import 'package:vaultflow_app/features/auth/data/models/work_schedule_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';

class EmployeeModel extends Employee {
  final String nome;
  final String cognome;
  final String? codiceFiscale;
  final CompanyModel? azienda;
  final List<WorkScheduleModel> orariLavorativi;

  const EmployeeModel({
    required super.id,
    required this.nome,
    required this.cognome,
    this.codiceFiscale,
    this.azienda,
    this.orariLavorativi = const [],
    super.email,
    super.avatarUrl,
    super.workLocation,
    super.birthDate,
    super.birthPlace,
    super.hiringDate,
    super.education,
    super.companyName,
    super.contractExpiry,
    super.phoneNumber,
    super.specialization,
  }) : super(
          firstName: nome,
          lastName: cognome,
        );

  factory EmployeeModel.fromJson(Map<String, dynamic> json) {
    final aziendaData =
        json['azienda'] != null ? CompanyModel.fromJson(json['azienda']) : null;

    return EmployeeModel(
      id: json['id'] as int,
      nome: json['nome'] as String? ?? '',
      cognome: json['cognome'] as String? ?? '',
      codiceFiscale: json['codice_fiscale'] as String?,
      email: json['email_aziendale'] as String? ??
          json['email_privata'] as String? ??
          json['email'] as String?,
      avatarUrl: json['avatar_url'] as String? ?? json['foto'] as String?,
      azienda: aziendaData,
      orariLavorativi: (json['orari_lavorativi'] as List<dynamic>?)
              ?.map((e) => WorkScheduleModel.fromJson(e))
              .toList() ??
          [],
      workLocation: json['SedeLavoro'] as String?,
      birthDate: json['DataNascita'] as String?,
      birthPlace: json['LuogoNascita'] as String?,
      hiringDate: json['DataAssunzione'] as String?,
      education: json['TitoloStudio'] as String?,
      companyName: aziendaData?.ragioneSociale,
      contractExpiry: json['DataScadenzaContratto'] as String?,
      phoneNumber: json['numero_aziendale'] as String? ??
          json['numero_privato'] as String?,
      specialization: json['specializzazione'] as String?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nome': nome,
      'cognome': cognome,
      'codice_fiscale': codiceFiscale,
      'azienda': azienda?.toJson(),
      'orari_lavorativi': orariLavorativi.map((e) => e.toJson()).toList(),
    };
  }

  @override
  List<Object?> get props =>
      [id, nome, cognome, codiceFiscale, azienda, orariLavorativi];

  String get statusSuffix {
    final isExternal = azienda?.esterna == true;
    final isPreposto = orariLavorativi.any((o) => o.preposto);
    return "${isExternal ? ' (E)' : ''}${isPreposto ? ' (P)' : ''}";
  }
}


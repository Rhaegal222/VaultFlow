import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/data/models/company_model.dart';
import 'package:vaultflow_app/features/auth/data/models/work_schedule_model.dart';

class EmployeeModel extends Equatable {
  final int id;
  final String firstName;
  final String lastName;
  final String? email;
  final String? avatarUrl;
  final String? workLocation;
  final String? birthDate;
  final String? birthPlace;
  final String? hiringDate;
  final String? education;
  final String? companyName;
  final String? contractExpiry;
  final String? phoneNumber;
  final String? specialization;
  final String? codiceFiscale;
  final CompanyModel? azienda;
  final List<WorkScheduleModel> orariLavorativi;

  const EmployeeModel({
    required this.id,
    required this.firstName,
    required this.lastName,
    this.email,
    this.avatarUrl,
    this.workLocation,
    this.birthDate,
    this.birthPlace,
    this.hiringDate,
    this.education,
    this.companyName,
    this.contractExpiry,
    this.phoneNumber,
    this.specialization,
    this.codiceFiscale,
    this.azienda,
    this.orariLavorativi = const [],
  });

  factory EmployeeModel.fromJson(Map<String, dynamic> json) {
    final aziendaData =
        json['azienda'] != null ? CompanyModel.fromJson(json['azienda']) : null;

    return EmployeeModel(
      id: json['id'] as int,
      firstName: json['nome'] as String? ?? '',
      lastName: json['cognome'] as String? ?? '',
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
      'nome': firstName,
      'cognome': lastName,
      'codice_fiscale': codiceFiscale,
      'azienda': azienda?.toJson(),
      'orari_lavorativi': orariLavorativi.map((e) => e.toJson()).toList(),
      'email_aziendale':
          email, // Assuming email maps to email_aziendale for serialization
      'avatar_url': avatarUrl,
      'SedeLavoro': workLocation,
      'DataNascita': birthDate,
      'LuogoNascita': birthPlace,
      'DataAssunzione': hiringDate,
      'TitoloStudio': education,
      // companyName is derived from azienda, so not directly serialized here unless needed
      'DataScadenzaContratto': contractExpiry,
      'numero_aziendale':
          phoneNumber, // Assuming phoneNumber maps to numero_aziendale
      'specializzazione': specialization,
    };
  }

  @override
  List<Object?> get props => [
        id,
        firstName,
        lastName,
        codiceFiscale,
        azienda,
        orariLavorativi,
        email,
        avatarUrl,
        workLocation,
        birthDate,
        birthPlace,
        hiringDate,
        education,
        companyName,
        contractExpiry,
        phoneNumber,
        specialization,
      ];

  String get statusSuffix {
    final isExternal = azienda?.esterna == true;
    final isPreposto = orariLavorativi.any((o) => o.preposto);
    return "${isExternal ? ' (E)' : ''}${isPreposto ? ' (P)' : ''}";
  }
}

import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';

class EmployeeModel extends Employee {
  const EmployeeModel({
    required super.id,
    required super.firstName,
    required super.lastName,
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
  });

  factory EmployeeModel.fromJson(Map<String, dynamic> json) {
    return EmployeeModel(
      id: json['id'],
      firstName: json['nome'] ?? '',
      lastName: json['cognome'] ?? '',
      email: json['email_aziendale'] ?? json['email_privata'],
      workLocation: json['SedeLavoro'],
      birthDate: json['DataNascita'],
      birthPlace: json['LuogoNascita'],
      hiringDate: json['DataAssunzione'],
      education: json['TitoloStudio'],
      companyName: json['azienda']?['RagioneSociale'],
      contractExpiry: json['DataScadenzaContratto'],
      phoneNumber: json['numero_aziendale'] ?? json['numero_privato'],
      specialization: json['specializzazione'],
      // avatarUrl: json['avatar_url'], // Not present in JSON sample, leaving null
    );
  }
}


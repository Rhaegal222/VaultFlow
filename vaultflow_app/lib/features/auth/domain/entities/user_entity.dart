import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/data/models/company_model.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';

class UserEntity extends Equatable {
  final String id;
  final String email;
  final String? name;
  final List<String> roles;
  final List<String> permissions;
  final EmployeeModel? dipendente;
  final List<CompanyModel> aziende;
  final String? profileImagePath;

  const UserEntity({
    required this.id,
    required this.email,
    this.name,
    this.roles = const [],
    this.permissions = const [],
    this.dipendente,
    this.aziende = const [],
    this.profileImagePath,
  });

  @override
  List<Object?> get props => [
        id,
        email,
        name,
        roles,
        permissions,
        dipendente,
        aziende,
        profileImagePath
      ];
}


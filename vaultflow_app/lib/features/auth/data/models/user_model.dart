import 'package:vaultflow_app/features/auth/data/models/company_model.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

class UserModel extends UserEntity {
  const UserModel({
    required super.id,
    required super.email,
    super.name,
    super.roles = const [],
    super.permissions = const [],
    super.dipendente,
    super.aziende = const [],
    super.profileImagePath,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id']?.toString() ?? '',
      email: json['email'] ?? '',
      name: json['name'],
      roles: List<String>.from(json['roles'] ?? []),
      permissions: (json['permissions'] as List<dynamic>?)?.map((p) {
            if (p is String) return p;
            if (p is Map) return p['name']?.toString() ?? '';
            return p.toString();
          }).toList() ??
          [],
      dipendente: json['dipendente'] != null
          ? EmployeeModel.fromJson(json['dipendente'])
          : null,
      aziende: (json['aziende'] as List<dynamic>?)
              ?.map((e) => CompanyModel.fromJson(e))
              .toList() ??
          [],
      profileImagePath: json['profile_image_path'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'email': email,
      'name': name,
      'roles': roles,
      'permissions': permissions,
      'dipendente': dipendente?.toJson(),
      'aziende': aziende.map((e) => e.toJson()).toList(),
      'profile_image_path': profileImagePath,
    };
  }
}


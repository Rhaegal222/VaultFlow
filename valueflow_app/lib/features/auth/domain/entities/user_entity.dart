import 'package:equatable/equatable.dart';

class UserEntity extends Equatable {
  final String id;
  final String email;
  final String? firstName;
  final String? lastName;
  final List<String> roles;
  final List<String> permissions;
  final String? profileImagePath;

  const UserEntity({
    required this.id,
    required this.email,
    this.firstName,
    this.lastName,
    this.roles = const [],
    this.permissions = const [],
    this.profileImagePath,
  });

  String get nome => firstName ?? '';
  String get cognome => lastName ?? '';

  @override
  List<Object?> get props =>
      [id, email, firstName, lastName, roles, permissions, profileImagePath];
}

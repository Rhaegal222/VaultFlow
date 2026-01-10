import 'package:equatable/equatable.dart';

class UserEntity extends Equatable {
  final String id;
  final String email;
  final String? name;
  final List<String> roles;
  final List<String> permissions;
  final String? profileImagePath;

  const UserEntity({
    required this.id,
    required this.email,
    this.name,
    this.roles = const [],
    this.permissions = const [],
    this.profileImagePath,
  });

  @override
  List<Object?> get props => [
        id,
        email,
        name,
        roles,
        permissions,
      ];
}

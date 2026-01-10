import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

class AuthResultEntity extends Equatable {
  final UserEntity? user;
  final bool requires2FA;
  final String? message;
  final String? tempToken;

  const AuthResultEntity({
    this.user,
    this.requires2FA = false,
    this.message,
    this.tempToken,
  });

  @override
  List<Object?> get props => [user, requires2FA, message, tempToken];
}


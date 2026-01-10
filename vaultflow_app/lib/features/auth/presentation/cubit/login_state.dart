import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

abstract class LoginState extends Equatable {
  const LoginState();

  @override
  List<Object?> get props => [];
}

class LoginInitial extends LoginState {
  const LoginInitial();
}

class LoginLoading extends LoginState {
  const LoginLoading();
}

class LoginEmailLoaded extends LoginState {
  final String email;

  const LoginEmailLoaded(this.email);

  @override
  List<Object> get props => [email];
}

class LoginSuccess extends LoginState {
  final UserEntity user;

  const LoginSuccess(this.user);

  @override
  List<Object?> get props => [user];
}

class Login2FARequired extends LoginState {
  final String? message;
  final String? tempToken;

  const Login2FARequired({this.message, this.tempToken});

  @override
  List<Object?> get props => [message, tempToken];
}

class LoginFailure extends LoginState {
  final String message;

  const LoginFailure(this.message);

  @override
  List<Object?> get props => [message];
}


import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

abstract class TwoFactorVerifyState extends Equatable {
  const TwoFactorVerifyState();

  @override
  List<Object?> get props => [];
}

class TwoFactorVerifyInitial extends TwoFactorVerifyState {}

class TwoFactorVerifyLoading extends TwoFactorVerifyState {}

class TwoFactorVerifySuccess extends TwoFactorVerifyState {
  final UserEntity user;

  const TwoFactorVerifySuccess(this.user);

  @override
  List<Object?> get props => [user];
}

class TwoFactorVerifyFailure extends TwoFactorVerifyState {
  final String message;

  const TwoFactorVerifyFailure(this.message);

  @override
  List<Object> get props => [message];
}

class TwoFactorResendSuccess extends TwoFactorVerifyState {
  final String message;

  const TwoFactorResendSuccess(this.message);

  @override
  List<Object> get props => [message];
}

class TwoFactorResendFailure extends TwoFactorVerifyState {
  final String message;

  const TwoFactorResendFailure(this.message);

  @override
  List<Object> get props => [message];
}


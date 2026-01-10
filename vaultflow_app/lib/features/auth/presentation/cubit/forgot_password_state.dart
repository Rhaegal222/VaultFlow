import 'package:equatable/equatable.dart';

abstract class ForgotPasswordState extends Equatable {
  const ForgotPasswordState();

  @override
  List<Object> get props => [];
}

class ForgotPasswordInitial extends ForgotPasswordState {}

class ForgotPasswordLoading extends ForgotPasswordState {}

class ForgotPasswordSuccess extends ForgotPasswordState {
  final String message;

  const ForgotPasswordSuccess(
      {this.message = 'Password reset email sent successfully'});

  @override
  List<Object> get props => [message];
}

class ForgotPasswordFailure extends ForgotPasswordState {
  final String message;

  const ForgotPasswordFailure(this.message);

  @override
  List<Object> get props => [message];
}

class ForgotPasswordEmailLoaded extends ForgotPasswordState {
  final String email;

  const ForgotPasswordEmailLoaded(this.email);

  @override
  List<Object> get props => [email];
}

class ForgotPasswordOtpSent extends ForgotPasswordState {
  final String email;
  final String token;
  const ForgotPasswordOtpSent({required this.email, required this.token});
  @override
  List<Object> get props => [email, token];
}

class ForgotPasswordCodeVerified extends ForgotPasswordState {
  final String token;
  const ForgotPasswordCodeVerified({required this.token});
  @override
  List<Object> get props => [token];
}

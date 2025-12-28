import 'package:equatable/equatable.dart';

abstract class ErrorState extends Equatable {
  const ErrorState();

  @override
  List<Object?> get props => [];
}

class ErrorInitial extends ErrorState {}

class ErrorLoading extends ErrorState {}

class ErrorActionSuccess extends ErrorState {}

class ErrorActionFailure extends ErrorState {
  final String message;

  const ErrorActionFailure(this.message);

  @override
  List<Object?> get props => [message];
}

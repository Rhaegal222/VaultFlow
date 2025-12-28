import 'package:equatable/equatable.dart';

abstract class Failure extends Equatable {
  final String message;

  const Failure(this.message);

  @override
  List<Object?> get props => [message];
}

// --- General Infrastructure Failures ---

class ServerFailure extends Failure {
  const ServerFailure(super.message);
}

class CacheFailure extends Failure {
  const CacheFailure(super.message);
}

class NetworkFailure extends Failure {
  const NetworkFailure(super.message);
}

class ValidationFailure extends Failure {
  const ValidationFailure(super.message);
}

class GeneralFailure extends Failure {
  const GeneralFailure(super.message);
}

// --- Feature Specific Failures ---

class BusinessFailure extends Failure {
  final String? code;
  final String? uiMessageKey;

  const BusinessFailure(super.message, {this.code, this.uiMessageKey});

  @override
  List<Object?> get props => [message, code, uiMessageKey];
}

class LocationPermissionFailure extends Failure {
  const LocationPermissionFailure({
    String message = 'Permessi di localizzazione negati',
  }) : super(message);
}

class LocationServiceDisabledFailure extends Failure {
  const LocationServiceDisabledFailure({
    String message = 'I servizi di localizzazione sono disabilitati',
  }) : super(message);
}

class LocationTimeoutFailure extends Failure {
  const LocationTimeoutFailure({
    String message = 'Timeout nella richiesta della posizione',
  }) : super(message);
}

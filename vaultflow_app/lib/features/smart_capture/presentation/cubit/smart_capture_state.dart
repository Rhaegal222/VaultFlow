part of 'smart_capture_cubit.dart';

abstract class SmartCaptureState extends Equatable {
  const SmartCaptureState();

  @override
  List<Object?> get props => [];
}

class SmartCaptureInitial extends SmartCaptureState {}

class SmartCaptureProcessing extends SmartCaptureState {}

class SmartCaptureSuccess extends SmartCaptureState {
  final SmartCaptureResponse response;
  final String? transactionId;

  const SmartCaptureSuccess({
    required this.response,
    this.transactionId,
  });

  @override
  List<Object?> get props => [response, transactionId];
}

class SmartCaptureError extends SmartCaptureState {
  final String message;

  const SmartCaptureError(this.message);

  @override
  List<Object?> get props => [message];
}

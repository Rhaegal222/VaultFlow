import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:equatable/equatable.dart';
import '../../data/repositories/smart_capture_repository.dart';
import '../../domain/entities/smart_capture_result.dart';

part 'smart_capture_state.dart';

class SmartCaptureCubit extends Cubit<SmartCaptureState> {
  final SmartCaptureRepository repository;

  SmartCaptureCubit({required this.repository}) : super(SmartCaptureInitial());

  Future<void> process(String text) async {
    if (text.trim().isEmpty) {
      emit(const SmartCaptureError('Inserisci una descrizione'));
      return;
    }

    emit(SmartCaptureProcessing());

    final result = await repository.process(text);

    result.fold(
      (failure) => emit(SmartCaptureError(failure.message)),
      (response) {
        if (response.success && response.extracted != null) {
          emit(SmartCaptureSuccess(
            response: response,
            transactionId: response.transactionId,
          ));
        } else {
          emit(SmartCaptureError(response.error ?? 'Elaborazione fallita'));
        }
      },
    );
  }

  void reset() {
    emit(SmartCaptureInitial());
  }
}

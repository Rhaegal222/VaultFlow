import 'package:equatable/equatable.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/create_permission_usecase.dart';

part 'permission_request_state.dart';

class PermissionRequestCubit extends Cubit<PermissionRequestState> {
  final CreatePermissionUseCase createPermissionUseCase;

  PermissionRequestCubit({required this.createPermissionUseCase})
      : super(const PermissionRequestState());

  void setPermissionType(PermissionType? type) {
    emit(state.copyWith(
      selectedType: type,
      date: null,
      startDate: null,
      endDate: null,
      startTime: null,
      endTime: null,
    ));
  }

  void setDate(DateTime? date) {
    emit(state.copyWith(date: date));
  }

  void setStartDate(DateTime? date) {
    emit(state.copyWith(startDate: date));
  }

  void setEndDate(DateTime? date) {
    emit(state.copyWith(endDate: date));
  }

  void setStartTime(TimeOfDay? time) {
    emit(state.copyWith(startTime: time));
  }

  void setEndTime(TimeOfDay? time) {
    emit(state.copyWith(endTime: time));
  }

  void setNotes(String notes) {
    emit(state.copyWith(notes: notes));
  }

  void toggleNotesExpanded() {
    emit(state.copyWith(isNotesExpanded: !state.isNotesExpanded));
  }

  void resetForm() {
    emit(const PermissionRequestState());
  }

  bool get canSubmit {
    if (state.selectedType == null) return false;

    final isHourly = state.selectedType == PermissionType.hourlyLeave ||
        state.selectedType == PermissionType.other;
    final isDaily = state.selectedType == PermissionType.vacation ||
        state.selectedType == PermissionType.illness;

    if (isHourly) {
      return state.startDate != null &&
          state.startTime != null &&
          state.endTime != null;
    }

    if (isDaily) {
      return state.startDate != null && state.endDate != null;
    }

    return false;
  }

  bool get needsJustification {
    return state.selectedType == PermissionType.other;
  }

  Future<void> submitRequest() async {
    if (!canSubmit) return;

    emit(state.copyWith(isSubmitting: true, errorMessage: null));

    try {
      final Map<String, dynamic> payload = {};

      // Map type to string
      String typeStr;
      switch (state.selectedType!) {
        case PermissionType.vacation:
          typeStr = 'ferie';
          break;
        case PermissionType.illness:
          typeStr = 'malattia';
          break;
        case PermissionType.hourlyLeave:
          typeStr = 'permesso';
          break;
        case PermissionType.other:
          typeStr = 'altro';
          break;
        case PermissionType.leave:
          typeStr = 'permesso'; // Defaulting 'leave' to 'permesso'
          break;
      }
      payload['tipo'] = typeStr;

      // Add fields based on type
      if (typeStr == 'ferie' || typeStr == 'malattia') {
        // Daily permissions
        payload['start_date'] =
            state.startDate!.toIso8601String().split('T')[0];
        payload['end_date'] = state.endDate!.toIso8601String().split('T')[0];
      } else {
        // Hourly permissions (permesso, altro)
        // Use startDate as the main date if date is null (due to UI binding)
        final date = state.startDate ?? state.date;
        if (date == null) throw Exception('Date is required');

        payload['date'] = date.toIso8601String().split('T')[0];
        payload['start_time'] =
            '${state.startTime!.hour.toString().padLeft(2, '0')}:${state.startTime!.minute.toString().padLeft(2, '0')}';
        payload['end_time'] =
            '${state.endTime!.hour.toString().padLeft(2, '0')}:${state.endTime!.minute.toString().padLeft(2, '0')}';

        if (typeStr == 'altro') {
          payload['giustificazione'] = state.notes;
        }
      }

      // Add description/justification for all types if present
      if (state.notes.isNotEmpty) {
        payload['giustificazione'] = state.notes;
      }

      final result = await createPermissionUseCase(payload);

      result.fold(
        (failure) => emit(state.copyWith(
          isSubmitting: false,
          errorMessage: _mapFailureToMessage(failure),
        )),
        (_) => emit(state.copyWith(
          isSubmitting: false,
          isSuccess: true,
        )),
      );
    } catch (e) {
      emit(state.copyWith(
        isSubmitting: false,
        errorMessage: 'Errore imprevisto: $e',
      ));
    }
  }

  String _mapFailureToMessage(Failure failure) {
    if (failure is ServerFailure) {
      return failure.message;
    }
    return 'Errore imprevisto';
  }
}


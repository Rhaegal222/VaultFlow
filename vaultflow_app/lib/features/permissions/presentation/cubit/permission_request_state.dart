part of 'permission_request_cubit.dart';

class PermissionRequestState extends Equatable {
  final PermissionType? selectedType;
  final DateTime? date; // For hourly permissions
  final DateTime? startDate; // For daily permissions
  final DateTime? endDate; // For daily permissions
  final TimeOfDay? startTime; // For hourly permissions
  final TimeOfDay? endTime; // For hourly permissions
  final String notes;
  final bool isNotesExpanded;
  final bool isSubmitting;
  final bool isSuccess;
  final String? errorMessage;

  static const _sentinel = Object();

  const PermissionRequestState({
    this.selectedType,
    this.date,
    this.startDate,
    this.endDate,
    this.startTime,
    this.endTime,
    this.notes = '',
    this.isNotesExpanded = false,
    this.isSubmitting = false,
    this.isSuccess = false,
    this.errorMessage,
  });

  PermissionRequestState copyWith({
    Object? selectedType = _sentinel,
    Object? date = _sentinel,
    Object? startDate = _sentinel,
    Object? endDate = _sentinel,
    Object? startTime = _sentinel,
    Object? endTime = _sentinel,
    Object? notes = _sentinel,
    Object? isNotesExpanded = _sentinel,
    Object? isSubmitting = _sentinel,
    Object? isSuccess = _sentinel,
    Object? errorMessage = _sentinel,
  }) {
    return PermissionRequestState(
      selectedType: selectedType == _sentinel
          ? this.selectedType
          : selectedType as PermissionType?,
      date: date == _sentinel ? this.date : date as DateTime?,
      startDate:
          startDate == _sentinel ? this.startDate : startDate as DateTime?,
      endDate: endDate == _sentinel ? this.endDate : endDate as DateTime?,
      startTime:
          startTime == _sentinel ? this.startTime : startTime as TimeOfDay?,
      endTime: endTime == _sentinel ? this.endTime : endTime as TimeOfDay?,
      notes: notes == _sentinel ? this.notes : notes as String,
      isNotesExpanded: isNotesExpanded == _sentinel
          ? this.isNotesExpanded
          : isNotesExpanded as bool,
      isSubmitting:
          isSubmitting == _sentinel ? this.isSubmitting : isSubmitting as bool,
      isSuccess: isSuccess == _sentinel ? this.isSuccess : isSuccess as bool,
      errorMessage: errorMessage == _sentinel
          ? this.errorMessage
          : errorMessage as String?,
    );
  }

  @override
  List<Object?> get props => [
        selectedType,
        date,
        startDate,
        endDate,
        startTime,
        endTime,
        notes,
        isNotesExpanded,
        isSubmitting,
        isSuccess,
        errorMessage,
      ];
}

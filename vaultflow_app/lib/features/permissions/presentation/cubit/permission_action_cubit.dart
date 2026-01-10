import 'package:equatable/equatable.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/approve_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/delete_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/reject_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/upload_certificate_usecase.dart';

part 'permission_action_state.dart';

class PermissionActionCubit extends Cubit<PermissionActionState> {
  final ApprovePermissionUseCase approvePermissionUseCase;
  final RejectPermissionUseCase rejectPermissionUseCase;
  final DeletePermissionUseCase deletePermissionUseCase;
  final UploadCertificateUseCase uploadCertificateUseCase;

  PermissionActionCubit({
    required this.approvePermissionUseCase,
    required this.rejectPermissionUseCase,
    required this.deletePermissionUseCase,
    required this.uploadCertificateUseCase,
  }) : super(PermissionActionInitial());

  Future<void> approvePermission(int id) async {
    emit(PermissionActionLoading());
    final result = await approvePermissionUseCase(id);
    result.fold(
      (failure) => emit(PermissionActionError(_mapFailureToMessage(failure))),
      (_) => emit(PermissionActionSuccess()),
    );
  }

  Future<void> rejectPermission(int id) async {
    emit(PermissionActionLoading());
    final result = await rejectPermissionUseCase(id);
    result.fold(
      (failure) => emit(PermissionActionError(_mapFailureToMessage(failure))),
      (_) => emit(PermissionActionSuccess()),
    );
  }

  Future<void> deletePermission(int id) async {
    emit(PermissionActionLoading());
    final result = await deletePermissionUseCase(id);
    result.fold(
      (failure) => emit(PermissionActionError(_mapFailureToMessage(failure))),
      (_) => emit(PermissionActionSuccess()),
    );
  }

  Future<void> uploadCertificate({
    required int permissionId,
    required String fileName,
    required String base64,
  }) async {
    emit(PermissionActionLoading());
    final result = await uploadCertificateUseCase(UploadCertificateParams(
      permissionId: permissionId,
      fileName: fileName,
      base64: base64,
    ));
    result.fold(
      (failure) => emit(PermissionActionError(_mapFailureToMessage(failure))),
      (_) => emit(PermissionActionSuccess()),
    );
  }

  String _mapFailureToMessage(Failure failure) {
    if (failure is ServerFailure) {
      return failure.message;
    }
    return 'Unexpected error';
  }
}


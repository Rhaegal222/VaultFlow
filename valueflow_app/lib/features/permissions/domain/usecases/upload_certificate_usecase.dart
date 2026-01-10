import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/permissions/domain/repositories/permission_repository.dart';

class UploadCertificateUseCase
    implements UseCase<void, UploadCertificateParams> {
  final PermissionRepository repository;

  UploadCertificateUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(UploadCertificateParams params) async {
    return await repository.uploadCertificate(
      permissionId: params.permissionId,
      fileName: params.fileName,
      base64: params.base64,
    );
  }
}

class UploadCertificateParams {
  final int permissionId;
  final String fileName;
  final String base64;

  const UploadCertificateParams({
    required this.permissionId,
    required this.fileName,
    required this.base64,
  });
}

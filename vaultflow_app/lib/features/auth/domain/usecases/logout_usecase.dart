import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/device_info_service.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class LogoutUseCase implements UseCase<void, NoParams> {
  final AuthRepository repository;
  final DeviceInfoService deviceInfoService;

  LogoutUseCase(this.repository, this.deviceInfoService);

  @override
  Future<Either<Failure, void>> call(NoParams params) async {
    final deviceId = await deviceInfoService.getDeviceId();
    return await repository.logout(deviceId: deviceId);
  }
}


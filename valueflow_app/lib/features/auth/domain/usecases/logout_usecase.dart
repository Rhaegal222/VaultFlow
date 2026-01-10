import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/infrastructure/domain/services/device_info_service.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/auth/domain/repositories/auth_repository.dart';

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

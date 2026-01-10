import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/device_info_service.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/push_repository.dart';
import 'package:vaultflow_app/core/notifications/ports/push_token_port.dart';

class RegisterPushTokenUseCase {
  final PushRepository _repository;
  final PushTokenPort _tokenPort;
  final DeviceInfoService _deviceInfoService;

  RegisterPushTokenUseCase(
    this._repository,
    this._tokenPort,
    this._deviceInfoService,
  );

  Future<Either<Failure, void>> call() async {
    final tokenResult = await _tokenPort.getDeviceToken();

    return tokenResult.fold(
      (failure) => Left(failure),
      (token) async {
        if (token != null) {
          // Ottieni informazioni sul dispositivo
          final deviceId = await _deviceInfoService.getDeviceId();
          final deviceName = await _deviceInfoService.getDeviceName();
          // final deviceInfo = await _deviceInfoService.getDeviceInfo(); // Old generic map

          final brand = await _deviceInfoService.getBrand();
          final model = await _deviceInfoService.getModel();
          final osVersion = await _deviceInfoService.getOsVersion();
          final appVersion = await _deviceInfoService.getAppVersion();
          final buildNumber = await _deviceInfoService.getBuildNumber();

          return await _repository.registerToken(
            token,
            deviceId: deviceId,
            deviceName: deviceName,
            // deviceInfo: deviceInfo,
            brand: brand,
            model: model,
            osVersion: osVersion,
            appVersion: appVersion,
            buildNumber: buildNumber,
          );
        } else {
          return const Left(ServerFailure('Push token is null'));
        }
      },
    );
  }
}


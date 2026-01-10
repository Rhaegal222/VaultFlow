import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_last_email_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/login_usecase.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/device_info_service.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/save_last_email_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/login_state.dart';

class LoginCubit extends Cubit<LoginState> {
  final LoginUseCase loginUseCase;
  final GetLastEmailUseCase getLastEmailUseCase;
  final SaveLastEmailUseCase saveLastEmailUseCase;
  final DeviceInfoService deviceInfoService;

  LoginCubit({
    required this.loginUseCase,
    required this.getLastEmailUseCase,
    required this.saveLastEmailUseCase,
    required this.deviceInfoService,
  }) : super(const LoginInitial());

  Future<void> loadLastEmail() async {
    final result = await getLastEmailUseCase(NoParams());
    result.fold(
      (failure) => null, // Ignore failure
      (email) {
        if (email != null && email.isNotEmpty) {
          emit(LoginEmailLoaded(email));
        }
      },
    );
  }

  Future<void> login(String email, String password) async {
    emit(const LoginLoading());

    final deviceName = await deviceInfoService.getDeviceName();
    final deviceId = await deviceInfoService.getDeviceId();

    final result = await loginUseCase(LoginParams(
      email: email,
      password: password,
      deviceName: deviceName,
      deviceId: deviceId,
    ));
    result.fold(
      (failure) => emit(LoginFailure(failure.message)),
      (authResult) async {
        await saveLastEmailUseCase(email);

        if (authResult.requires2FA) {
          emit(Login2FARequired(
            message: authResult.message,
            tempToken: authResult.tempToken,
          ));
        } else {
          emit(LoginSuccess(authResult.user!));
        }
      },
    );
  }
}


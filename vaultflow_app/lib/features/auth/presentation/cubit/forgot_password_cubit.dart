import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/forgot_password_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_state.dart';

import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_last_email_usecase.dart';

import 'package:vaultflow_app/features/auth/domain/usecases/reset_password_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/verify_reset_code_usecase.dart';

class ForgotPasswordCubit extends Cubit<ForgotPasswordState> {
  final ForgotPasswordUseCase forgotPasswordUseCase;
  final ResetPasswordUseCase resetPasswordUseCase;
  final VerifyResetCodeUseCase verifyResetCodeUseCase;
  final GetLastEmailUseCase getLastEmailUseCase;

  ForgotPasswordCubit({
    required this.forgotPasswordUseCase,
    required this.resetPasswordUseCase,
    required this.verifyResetCodeUseCase,
    required this.getLastEmailUseCase,
  }) : super(ForgotPasswordInitial());

  Future<void> loadLastEmail() async {
    final result = await getLastEmailUseCase(NoParams());
    result.fold(
      (_) {},
      (email) {
        if (email != null) emit(ForgotPasswordEmailLoaded(email));
      },
    );
  }

  Future<void> sendResetEmail(String email) async {
    emit(ForgotPasswordLoading());

    final result =
        await forgotPasswordUseCase(ForgotPasswordParams(email: email));

    result.fold(
      (failure) => emit(ForgotPasswordFailure(failure.message)),
      (token) => emit(ForgotPasswordOtpSent(email: email, token: token)),
    );
  }

  Future<void> verifyCode(String code, String token) async {
    emit(ForgotPasswordLoading());

    final result = await verifyResetCodeUseCase(
        VerifyResetCodeParams(code: code, token: token));

    result.fold(
      (failure) => emit(ForgotPasswordFailure(failure.message)),
      (newToken) => emit(ForgotPasswordCodeVerified(token: newToken)),
    );
  }

  Future<void> resetPassword(String token, String newPassword) async {
    emit(ForgotPasswordLoading());

    final result = await resetPasswordUseCase(ResetPasswordParams(
      token: token,
      password: newPassword,
    ));

    result.fold(
      (failure) => emit(ForgotPasswordFailure(failure.message)),
      (_) => emit(const ForgotPasswordSuccess()),
    );
  }

  void reset() {
    emit(ForgotPasswordInitial());
  }
}


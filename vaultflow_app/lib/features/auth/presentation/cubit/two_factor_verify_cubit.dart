import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/verify_2fa_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/resend_2fa_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/two_factor_verify_state.dart';

class TwoFactorVerifyCubit extends Cubit<TwoFactorVerifyState> {
  final Verify2FAUseCase verify2FAUseCase;
  final Resend2FAUseCase resend2FAUseCase;

  TwoFactorVerifyCubit({
    required this.verify2FAUseCase,
    required this.resend2FAUseCase,
  }) : super(TwoFactorVerifyInitial());

  Future<void> verifyCode(String code, String token) async {
    emit(TwoFactorVerifyLoading());

    final result =
        await verify2FAUseCase(Verify2FAParams(code: code, token: token));

    result.fold(
      (failure) => emit(TwoFactorVerifyFailure(failure.message)),
      (user) => emit(TwoFactorVerifySuccess(user)),
    );
  }

  Future<void> resendCode(String token) async {
    // Don't emit loading state to avoid replacing the UI
    // Or emit a specific loading state if needed.
    // For now, let's just emit success/failure on top of current state?
    // Actually, Cubit emits new state replacing old one.
    // We should probably keep the UI visible.
    // Let's assume the UI handles the state change gracefully (e.g. showing snackbar).

    final result = await resend2FAUseCase(token);

    result.fold(
      (failure) => emit(TwoFactorResendFailure(failure.message)),
      (_) => emit(const TwoFactorResendSuccess(
          'È stato inviato un nuovo codice di verifica.')),
    );
  }

  void reset() {
    emit(TwoFactorVerifyInitial());
  }
}


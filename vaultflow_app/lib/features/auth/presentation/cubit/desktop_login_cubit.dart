import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/desktop_login_usecase.dart';

// State
abstract class DesktopLoginState extends Equatable {
  const DesktopLoginState();

  @override
  List<Object> get props => [];
}

class DesktopLoginInitial extends DesktopLoginState {
  const DesktopLoginInitial();
}

class DesktopLoginLoading extends DesktopLoginState {
  const DesktopLoginLoading();
}

class DesktopLoginSuccess extends DesktopLoginState {
  final UserEntity user;
  const DesktopLoginSuccess(this.user);

  @override
  List<Object> get props => [user];
}

class DesktopLoginFailure extends DesktopLoginState {
  final String message;
  const DesktopLoginFailure(this.message);

  @override
  List<Object> get props => [message];
}

// Cubit
class DesktopLoginCubit extends Cubit<DesktopLoginState> {
  final DesktopLoginUseCase desktopLoginUseCase;

  DesktopLoginCubit({required this.desktopLoginUseCase})
      : super(const DesktopLoginInitial());

  Future<void> loginWithQrCode(String qrCode) async {
    if (state is DesktopLoginLoading) return;

    emit(const DesktopLoginLoading());

    final result =
        await desktopLoginUseCase(DesktopLoginParams(qrCode: qrCode));

    result.fold(
      (failure) => emit(DesktopLoginFailure(failure.message)),
      (authResult) => emit(DesktopLoginSuccess(authResult.user!)),
    );
  }
}


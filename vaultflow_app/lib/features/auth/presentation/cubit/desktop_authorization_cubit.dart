import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/desktop_authorization_usecase.dart';

abstract class DesktopAuthorizationState extends Equatable {
  const DesktopAuthorizationState();

  @override
  List<Object> get props => [];
}

class DesktopAuthorizationInitial extends DesktopAuthorizationState {
  const DesktopAuthorizationInitial();
}

class DesktopAuthorizationLoading extends DesktopAuthorizationState {
  const DesktopAuthorizationLoading();
}

class DesktopAuthorizationSuccess extends DesktopAuthorizationState {
  const DesktopAuthorizationSuccess();
}

class DesktopAuthorizationFailure extends DesktopAuthorizationState {
  final String message;

  const DesktopAuthorizationFailure(this.message);

  @override
  List<Object> get props => [message];
}

class DesktopAuthorizationCubit extends Cubit<DesktopAuthorizationState> {
  final DesktopAuthorizationUseCase desktopAuthorizationUseCase;

  DesktopAuthorizationCubit({required this.desktopAuthorizationUseCase})
      : super(const DesktopAuthorizationInitial());

  Future<void> authorize(String qrCode) async {
    if (state is DesktopAuthorizationLoading) return;

    emit(const DesktopAuthorizationLoading());

    final result = await desktopAuthorizationUseCase(
        DesktopAuthorizationParams(qrCode: qrCode));

    result.fold(
      (failure) => emit(DesktopAuthorizationFailure(failure.message)),
      (_) => emit(const DesktopAuthorizationSuccess()),
    );
  }
}


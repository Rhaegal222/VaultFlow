import 'dart:async';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/check_auth_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/logout_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_state.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_connection_manager.dart';

class AuthCubit extends Cubit<AuthState> {
  final CheckAuthUseCase checkAuthUseCase;
  final LogoutUseCase logoutUseCase;
  final AuthRepository authRepository;
  final ReverbConnectionManager reverbManager;
  StreamSubscription? _authSubscription;

  AuthCubit({
    required this.checkAuthUseCase,
    required this.logoutUseCase,
    required this.authRepository,
    required this.reverbManager,
  }) : super(const AuthInitial()) {
    _init();
  }

  void _init() {
    // Listen to repository state changes
    _authSubscription = authRepository.authStateChanges.listen((user) {
      if (user != null) {
        emit(AuthAuthenticated(user));
      } else {
        emit(const AuthUnauthenticated());
      }
    });
  }

  Future<void> checkAuthStatus() async {
    emit(const AuthLoading());
    final result = await checkAuthUseCase(NoParams());
    result.fold(
      (failure) => emit(const AuthUnauthenticated()),
      (user) => emit(AuthAuthenticated(user)),
    );
  }

  Future<void> logout() async {
    // Cleanly disconnect WebSocket before destroying session
    await reverbManager.cleanDisconnect();
    await logoutUseCase(NoParams());
    // State update handled by stream listener
  }

  @override
  Future<void> close() {
    _authSubscription?.cancel();
    return super.close();
  }
}


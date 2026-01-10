import 'dart:async';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/notifications/push/register_push_token_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_current_user_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/schedule_weekly_shift_reminders_usecase.dart';

class UserProfileCubit extends Cubit<UserProfileState> {
  final GetCurrentUserUseCase getCurrentUserUseCase;
  final AuthRepository authRepository;
  final ScheduleWeeklyShiftRemindersUseCase?
      _scheduleWeeklyShiftRemindersUseCase;
  final RegisterPushTokenUseCase? _registerPushTokenUseCase;
  final LogMessageUseCase _logger;
  StreamSubscription<UserEntity?>? _authSubscription;

  UserProfileCubit({
    required this.getCurrentUserUseCase,
    required this.authRepository,
    required LogMessageUseCase logger,
    ScheduleWeeklyShiftRemindersUseCase? scheduleWeeklyShiftRemindersUseCase,
    RegisterPushTokenUseCase? registerPushTokenUseCase,
  })  : _logger = logger,
        _scheduleWeeklyShiftRemindersUseCase =
            scheduleWeeklyShiftRemindersUseCase,
        _registerPushTokenUseCase = registerPushTokenUseCase,
        super(UserProfileInitial()) {
    _authSubscription = authRepository.authStateChanges.listen((user) {
      if (user != null) {
        emit(UserProfileLoaded(user));
        _scheduleShiftRemindersForUser(user);
        _registerPushToken();
      } else {
        emit(UserProfileInitial());
      }
    });
  }

  Future<void> loadUserProfile(
      {bool forceOffline = false, bool forceRefresh = false}) async {
    emit(UserProfileLoading());

    // If forcing offline, try to get the current user from cache
    if (forceOffline) {
      final cachedUser = authRepository.currentUser;
      if (cachedUser != null) {
        emit(UserProfileLoaded(cachedUser));
        _scheduleShiftRemindersForUser(cachedUser);
        return;
      } else {
        // No cached user available in offline mode
        emit(const UserProfileError('Nessun dato utente disponibile offline'));
        return;
      }
    }

    // Online mode: fetch from server
    final result = await getCurrentUserUseCase(
        GetCurrentUserParams(forceRefresh: forceRefresh));
    result.fold(
      (failure) {
        // Try to fallback to cached user if available
        final cachedUser = authRepository.currentUser;
        if (cachedUser != null) {
          _logger.warning(
            '⚠️ Network error, falling back to cache: ${failure.message}',
            tag: 'UserProfileCubit',
            loggerName: 'Auth',
          );
          emit(UserProfileLoaded(cachedUser));
          _scheduleShiftRemindersForUser(cachedUser);
        } else {
          emit(UserProfileError(failure.message));
        }
      },
      (user) {
        emit(UserProfileLoaded(user));
        _scheduleShiftRemindersForUser(user, forceRefresh: forceRefresh);
      },
    );
  }

  void restoreSession(UserEntity user) {
    emit(UserProfileLoaded(user));
  }

  bool hasAny(Iterable<String> permissions) {
    final currentState = state;
    if (currentState is UserProfileLoaded) {
      return permissions.any((p) => currentState.user.permissions.contains(p));
    }
    return false;
  }

  bool hasAll(Iterable<String> permissions) {
    final currentState = state;
    if (currentState is UserProfileLoaded) {
      return permissions
          .every((p) => currentState.user.permissions.contains(p));
    }
    return false;
  }

  /// Schedules shift reminders for the user based on their work schedule
  Future<void> _scheduleShiftRemindersForUser(UserEntity user,
      {bool forceRefresh = false}) async {
    if (_scheduleWeeklyShiftRemindersUseCase == null) return;

    final employee = user.dipendente;
    if (employee == null || employee.orariLavorativi.isEmpty) return;

    // Convert WorkScheduleModel to WorkSchedule entities
    final workSchedules = employee.orariLavorativi
        .map((model) => WorkSchedule(start: model.start, end: model.end))
        .toList();

    // Schedule for the next 7 days (Logic handled by UseCase)
    // We pass the default schedules (from contract) which will be used
    // if no specific activity planning is found for a day.
    final result = await _scheduleWeeklyShiftRemindersUseCase(
      defaultSchedules: workSchedules,
      forceRefresh: forceRefresh,
    );

    result.fold(
      (failure) => _logger.warning(
        'Failed to schedule weekly reminders: ${failure.message}',
        tag: 'UserProfileCubit',
        loggerName: 'Auth',
      ),
      (_) => _logger.info(
        'Successfully scheduled weekly reminders',
        tag: 'UserProfileCubit',
        loggerName: 'Auth',
      ),
    );
  }

  /// Registers FCM push token with backend after successful login
  Future<void> _registerPushToken() async {
    if (_registerPushTokenUseCase == null) return;

    final result = await _registerPushTokenUseCase.call();
    result.fold(
      (failure) => _logger.warning(
        'Failed to register push token: ${failure.message}',
        tag: 'UserProfileCubit',
        loggerName: 'Auth',
      ),
      (_) => _logger.info(
        'Successfully registered push token',
        tag: 'UserProfileCubit',
        loggerName: 'Auth',
      ),
    );
  }

  @override
  Future<void> close() {
    _authSubscription?.cancel();
    return super.close();
  }
}


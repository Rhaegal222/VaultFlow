import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_preferences.dart';
import 'package:vaultflow_app/core/notifications/domain/usecases/get_notification_preferences_usecase.dart';
import 'package:vaultflow_app/core/notifications/domain/usecases/save_notification_preferences_usecase.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/notification_settings_state.dart';

class NotificationSettingsCubit extends Cubit<NotificationSettingsState> {
  final GetNotificationPreferencesUseCase _getPreferences;
  final SaveNotificationPreferencesUseCase _savePreferences;

  NotificationSettingsCubit({
    required GetNotificationPreferencesUseCase getPreferences,
    required SaveNotificationPreferencesUseCase savePreferences,
  })  : _getPreferences = getPreferences,
        _savePreferences = savePreferences,
        super(NotificationSettingsInitial());

  Future<void> loadPreferences() async {
    emit(NotificationSettingsLoading());
    final result = await _getPreferences(NoParams());
    result.fold(
      (failure) => emit(NotificationSettingsError(failure.message)),
      (preferences) => emit(NotificationSettingsLoaded(preferences)),
    );
  }

  Future<void> toggleEnabled(bool value) async {
    final currentState = state;
    if (currentState is NotificationSettingsLoaded) {
      final newPreferences = currentState.preferences.copyWith(enabled: value);
      await _updatePreferences(newPreferences);
    }
  }

  Future<void> toggleSound(bool value) async {
    final currentState = state;
    if (currentState is NotificationSettingsLoaded) {
      final newPreferences =
          currentState.preferences.copyWith(soundEnabled: value);
      await _updatePreferences(newPreferences);
    }
  }

  Future<void> toggleVibration(bool value) async {
    final currentState = state;
    if (currentState is NotificationSettingsLoaded) {
      final newPreferences =
          currentState.preferences.copyWith(vibrationEnabled: value);
      await _updatePreferences(newPreferences);
    }
  }

  Future<void> toggleCategory(String categoryId, bool enabled) async {
    final currentState = state;
    if (currentState is NotificationSettingsLoaded) {
      final currentDisabled =
          Set<String>.from(currentState.preferences.disabledCategories);

      if (enabled) {
        currentDisabled.remove(categoryId);
      } else {
        currentDisabled.add(categoryId);
      }

      final newPreferences = currentState.preferences
          .copyWith(disabledCategories: currentDisabled);
      await _updatePreferences(newPreferences);
    }
  }

  Future<void> _updatePreferences(NotificationPreferences preferences) async {
    // Optimistic update
    emit(NotificationSettingsLoaded(preferences));

    final result = await _savePreferences(preferences);
    result.fold(
      (failure) {
        // Revert on failure (reload original preferences)
        loadPreferences();
        emit(NotificationSettingsError(failure.message));
      },
      (_) => null, // Success, state already updated
    );
  }
}


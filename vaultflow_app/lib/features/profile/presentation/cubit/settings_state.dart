import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/profile/domain/entities/app_settings.dart';

/// Base state for Settings Cubit
abstract class SettingsState extends Equatable {
  const SettingsState();
}

/// Initial state
class SettingsInitial extends SettingsState {
  @override
  List<Object?> get props => [];
}

/// Loading state
class SettingsLoading extends SettingsState {
  @override
  List<Object?> get props => [];
}

/// Loaded state with settings data
class SettingsLoaded extends SettingsState {
  final AppSettings settings;

  const SettingsLoaded(this.settings);

  @override
  List<Object?> get props => [settings];
}

/// Error state
class SettingsError extends SettingsState {
  final String message;

  const SettingsError(this.message);

  @override
  List<Object?> get props => [message];
}


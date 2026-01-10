import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/settings_repository.dart';

/// Use case for updating the theme mode preference
class UpdateThemeMode extends UseCase<void, ThemeMode> {
  final SettingsRepository repository;

  UpdateThemeMode(this.repository);

  @override
  Future<Either<Failure, void>> call(ThemeMode mode) {
    return repository.updateThemeMode(mode);
  }
}


import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/profile/domain/entities/theme_preference.dart';
import 'package:kmsmobile/features/profile/domain/repositories/settings_repository.dart';

/// Use case for updating the theme mode preference
class UpdateThemeMode extends UseCase<void, ThemeMode> {
  final SettingsRepository repository;

  UpdateThemeMode(this.repository);

  @override
  Future<Either<Failure, void>> call(ThemeMode mode) {
    return repository.updateThemeMode(mode);
  }
}

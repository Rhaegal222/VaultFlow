import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/profile/domain/entities/app_settings.dart';
import 'package:kmsmobile/features/profile/domain/entities/theme_preference.dart';

/// Repository interface for application settings operations
abstract class SettingsRepository {
  /// Get current application settings
  Future<Either<Failure, AppSettings>> getSettings();

  /// Update theme mode preference
  Future<Either<Failure, void>> updateThemeMode(ThemeMode mode);

  /// Update navigation bar style
  Future<Either<Failure, void>> updateNavBarStyle(NavBarStyle style);

  /// Update application locale
  Future<Either<Failure, void>> updateLocale(String locale);

  /// Save complete settings
  Future<Either<Failure, void>> saveSettings(AppSettings settings);
}

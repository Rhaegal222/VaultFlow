import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/profile/data/datasources/settings_local_datasource.dart';
import 'package:vaultflow_app/features/profile/data/models/app_settings_model.dart';
import 'package:vaultflow_app/features/profile/domain/entities/app_settings.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/settings_repository.dart';

/// Implementation of SettingsRepository using local storage
class SettingsRepositoryImpl implements SettingsRepository {
  final SettingsLocalDataSource localDataSource;

  const SettingsRepositoryImpl({required this.localDataSource});

  @override
  Future<Either<Failure, AppSettings>> getSettings() async {
    try {
      final settings = await localDataSource.getSettings();
      return Right(settings.toEntity());
    } catch (e) {
      return const Left(CacheFailure('Failed to load settings'));
    }
  }

  @override
  Future<Either<Failure, void>> updateThemeMode(ThemeMode mode) async {
    try {
      final modeString = mode.toString().split('.').last;
      await localDataSource.saveThemeMode(modeString);
      return const Right(null);
    } catch (e) {
      return const Left(CacheFailure('Failed to update theme mode'));
    }
  }

  @override
  Future<Either<Failure, void>> updateNavBarStyle(NavBarStyle style) async {
    try {
      final styleString = style.toString().split('.').last;
      await localDataSource.saveNavBarStyle(styleString);
      return const Right(null);
    } catch (e) {
      return const Left(CacheFailure('Failed to update nav style'));
    }
  }

  @override
  Future<Either<Failure, void>> updateLocale(String locale) async {
    try {
      await localDataSource.saveLocale(locale);
      return const Right(null);
    } catch (e) {
      return const Left(CacheFailure('Failed to update locale'));
    }
  }

  @override
  Future<Either<Failure, void>> saveSettings(AppSettings settings) async {
    try {
      final model = AppSettingsModel.fromEntity(settings);
      await localDataSource.saveSettings(model);
      return const Right(null);
    } catch (e) {
      return const Left(CacheFailure('Failed to save settings'));
    }
  }
}


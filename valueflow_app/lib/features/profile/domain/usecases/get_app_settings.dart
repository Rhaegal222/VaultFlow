import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/profile/domain/entities/app_settings.dart';
import 'package:kmsmobile/features/profile/domain/repositories/settings_repository.dart';

/// Use case for retrieving application settings
class GetAppSettings extends UseCase<AppSettings, NoParams> {
  final SettingsRepository repository;

  GetAppSettings(this.repository);

  @override
  Future<Either<Failure, AppSettings>> call(NoParams params) {
    return repository.getSettings();
  }
}

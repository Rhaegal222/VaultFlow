import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/settings_repository.dart';

/// Use case for updating the navigation bar style preference
class UpdateNavStyle extends UseCase<void, NavBarStyle> {
  final SettingsRepository repository;

  UpdateNavStyle(this.repository);

  @override
  Future<Either<Failure, void>> call(NavBarStyle style) {
    return repository.updateNavBarStyle(style);
  }
}


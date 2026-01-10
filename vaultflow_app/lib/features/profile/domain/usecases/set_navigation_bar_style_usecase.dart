import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/navigation_bar_style_repository.dart';

/// Use case for persisting a new navigation bar style selection.
/// Validates and stores the user's style preference.
class SetNavigationBarStyleUseCase
    implements UseCase<Unit, NavigationBarStyle> {
  final NavigationBarStyleRepository repository;

  SetNavigationBarStyleUseCase(this.repository);

  @override
  Future<Either<Failure, Unit>> call(NavigationBarStyle style) {
    return repository.setStyle(style);
  }
}


import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/navigation_bar_style_repository.dart';

/// Use case for retrieving the current navigation bar style preference.
/// Returns the stored style or the default (rounded) if none is set.
class GetNavigationBarStyleUseCase
    implements UseCase<NavigationBarStyle, NoParams> {
  final NavigationBarStyleRepository repository;

  GetNavigationBarStyleUseCase(this.repository);

  @override
  Future<Either<Failure, NavigationBarStyle>> call(NoParams params) {
    return repository.getStyle();
  }
}


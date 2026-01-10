import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/app/config/app_defaults.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/profile/data/datasources/navigation_bar_style_local_datasource.dart';
import 'package:vaultflow_app/features/profile/data/models/navigation_bar_style_model.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/navigation_bar_style_repository.dart';

/// Implementation of NavigationBarStyleRepository.
/// Handles translation between domain entities and data layer,
/// converting exceptions to failures.
class NavigationBarStyleRepositoryImpl implements NavigationBarStyleRepository {
  final NavigationBarStyleLocalDataSource localDataSource;

  NavigationBarStyleRepositoryImpl(this.localDataSource);

  @override
  Future<Either<Failure, NavigationBarStyle>> getStyle() async {
    try {
      final raw = await localDataSource.getRawStyle();

      // If no value stored, return default
      if (raw == null) {
        return const Right(AppDefaults.navigationBarStyle);
      }

      // Convert raw string to domain enum
      final style = NavigationBarStyleModel.fromJson(raw);
      return Right(style);
    } on CacheException {
      return const Left(CacheFailure('Failed to load navigation bar style'));
    } catch (e) {
      return const Left(CacheFailure('Failed to load navigation bar style'));
    }
  }

  @override
  Future<Either<Failure, Unit>> setStyle(NavigationBarStyle style) async {
    try {
      // Convert domain enum to string
      final raw = style.toJson();
      await localDataSource.setRawStyle(raw);
      return const Right(unit);
    } on CacheException {
      return const Left(CacheFailure('Failed to save navigation bar style'));
    } catch (e) {
      return const Left(CacheFailure('Failed to save navigation bar style'));
    }
  }
}


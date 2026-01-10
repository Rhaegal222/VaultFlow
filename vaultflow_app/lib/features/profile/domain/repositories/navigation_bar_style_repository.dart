import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';

/// Repository contract for managing navigation bar style preferences.
/// Handles reading and writing the selected navigation bar visual style.
abstract class NavigationBarStyleRepository {
  /// Retrieves the currently selected navigation bar style.
  /// Returns the default style (rounded) if no preference is stored.
  Future<Either<Failure, NavigationBarStyle>> getStyle();

  /// Persists the selected navigation bar style.
  /// Returns Unit on success, Failure on error.
  Future<Either<Failure, Unit>> setStyle(NavigationBarStyle style);
}


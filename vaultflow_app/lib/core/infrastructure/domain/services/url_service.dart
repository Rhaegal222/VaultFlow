import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';

/// Service contract for launching external URLs
abstract class UrlService {
  /// Launch external URL in browser/app
  Future<Either<Failure, void>> launch(Uri url);
}


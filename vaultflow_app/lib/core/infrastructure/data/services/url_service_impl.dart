import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/url_service.dart';
import 'package:url_launcher/url_launcher.dart';

/// Implementation of UrlService using url_launcher package
class UrlServiceImpl implements UrlService {
  @override
  Future<Either<Failure, void>> launch(Uri url) async {
    try {
      if (await launchUrl(url)) {
        return const Right(null);
      } else {
        return Left(GeneralFailure('Unable to open URL: $url'));
      }
    } catch (e) {
      return Left(GeneralFailure('Error opening URL: $e'));
    }
  }
}


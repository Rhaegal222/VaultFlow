import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/infrastructure/domain/entities/picked_file.dart';

/// Service contract for file picking operations
abstract class FilePickerService {
  Future<Either<Failure, List<PickedFile>>> pickFiles({
    bool allowMultiple = false,
    List<String> allowedExtensions = const [],
    bool withData = false,
  });

  Future<Either<Failure, PickedFile?>> pickSingleFile({
    List<String> allowedExtensions = const [],
    bool withData = false,
  });
}

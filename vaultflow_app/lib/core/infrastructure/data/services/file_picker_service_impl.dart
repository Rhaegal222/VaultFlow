import 'package:dartz/dartz.dart';
import 'package:flutter/services.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/infrastructure/domain/entities/picked_file.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/file_picker_service.dart';

/// Implementation of FilePickerService using native platform channels
class FilePickerServiceImpl implements FilePickerService {
  static const MethodChannel _channel = MethodChannel('file_picker_bridge');

  @override
  Future<Either<Failure, List<PickedFile>>> pickFiles({
    bool allowMultiple = false,
    List<String> allowedExtensions = const [],
    bool withData = false,
  }) async {
    try {
      final result = await _channel.invokeMethod('pickFiles', {
        'allowMultiple': allowMultiple,
        'allowedExtensions': allowedExtensions,
        'withData': withData,
      });

      final files = (result as List)
          .map((e) => PickedFile.fromMap(e as Map<String, dynamic>))
          .toList();

      return Right(files);
    } on MissingPluginException {
      return const Left(GeneralFailure('Plugin file_picker_bridge not found'));
    } on PlatformException catch (e) {
      return Left(GeneralFailure('PlatformException: ${e.message}'));
    } catch (e) {
      return Left(GeneralFailure('File picker error: $e'));
    }
  }

  @override
  Future<Either<Failure, PickedFile?>> pickSingleFile({
    List<String> allowedExtensions = const [],
    bool withData = false,
  }) async {
    final result = await pickFiles(
      allowMultiple: false,
      allowedExtensions: allowedExtensions,
      withData: withData,
    );

    return result.fold(
      (failure) => Left(failure),
      (list) => Right(list.isEmpty ? null : list.first),
    );
  }
}


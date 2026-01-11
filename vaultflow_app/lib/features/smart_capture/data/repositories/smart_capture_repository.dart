import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import '../datasources/smart_capture_remote_datasource.dart';
import '../../domain/entities/smart_capture_result.dart';

abstract class SmartCaptureRepository {
  Future<Either<Failure, SmartCaptureResponse>> process(String text);
}

class SmartCaptureRepositoryImpl implements SmartCaptureRepository {
  final SmartCaptureRemoteDataSource remoteDataSource;

  SmartCaptureRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, SmartCaptureResponse>> process(String text) async {
    try {
      final response = await remoteDataSource.process(text);
      return Right(response);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure('Errore sconosciuto: $e'));
    }
  }
}

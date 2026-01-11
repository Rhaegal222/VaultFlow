import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/assets/data/datasources/asset_remote_datasource.dart';
import 'package:vaultflow_app/features/assets/domain/entities/asset_entity.dart';
import 'package:vaultflow_app/features/assets/domain/repositories/asset_repository.dart';

class AssetRepositoryImpl implements AssetRepository {
  final AssetRemoteDataSource remoteDataSource;

  AssetRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, List<AssetEntity>>> getAssets() async {
    try {
      final assets = await remoteDataSource.getAssets();
      return Right(assets);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    }
  }
}

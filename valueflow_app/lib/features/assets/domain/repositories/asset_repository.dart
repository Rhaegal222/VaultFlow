import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/assets/domain/entities/asset.dart';

/// Repository interface for Asset operations.
/// Following Protocol V3: abstract class, no 'I' prefix, Either return type.
abstract class AssetRepository {
  Future<Either<Failure, List<Asset>>> getAssets();
  Future<Either<Failure, Asset>> getAssetById(String id);
  Future<Either<Failure, Asset>> createAsset(Asset asset);
  Future<Either<Failure, Asset>> updateAsset(Asset asset);
  Future<Either<Failure, void>> deleteAsset(String id);
}

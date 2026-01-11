import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/assets/domain/entities/asset_entity.dart';

abstract class AssetRepository {
  Future<Either<Failure, List<AssetEntity>>> getAssets();
}

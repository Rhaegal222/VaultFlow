import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/activities/data/datasources/activities_remote_datasource.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/activities/domain/repositories/activities_repository.dart';

class ActivitiesRepositoryImpl implements ActivitiesRepository {
  final ActivitiesRemoteDataSource remoteDataSource;

  ActivitiesRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, PaginatedResult<Activity>>> getActivities({
    String? search,
    DateTime? from,
    DateTime? to,
    List<int>? responsabili,
    int? dipendente,
    List<int>? stati,
    List<int>? settori,
    List<int>? aziende,
    List<int>? aziendeEsterne,
    List<int>? tipos,
    List<int>? tipologias,
    bool? ignoreDate,
    String? sort,
    String? cursor,
  }) async {
    try {
      final remoteResult = await remoteDataSource.getActivities(
        search: search,
        from: from,
        to: to,
        responsabili: responsabili,
        dipendente: dipendente,
        stati: stati,
        settori: settori,
        aziende: aziende,
        aziendeEsterne: aziendeEsterne,
        tipos: tipos,
        tipologias: tipologias,
        ignoreDate: ignoreDate,
        sort: sort,
        cursor: cursor,
      );

      return Right(PaginatedResult(
        items: remoteResult.items,
        nextCursor: remoteResult.nextCursor,
      ));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, ActivitiesBootstrapEntity>> getBootstrap() async {
    try {
      final result = await remoteDataSource.getBootstrap();
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, Activity>> getActivityById(int id) async {
    try {
      final result = await remoteDataSource.getActivityById(id);
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }
}


import 'package:dartz/dartz.dart';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/support/data/datasources/support_remote_datasource.dart';
import 'package:vaultflow_app/features/support/data/models/issue_model.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';

/// Implementation of SupportRepository
class SupportRepositoryImpl implements SupportRepository {
  final SupportRemoteDataSource remoteDataSource;

  SupportRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, Issue>> createIssue(Issue issue) async {
    try {
      final model = IssueModel.fromEntity(issue);
      final result = await remoteDataSource.createIssue(model);
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure('$e\n$stackTrace'));
      }
      return const Left(ServerFailure(
          'Si è verificato un errore durante l\'invio della segnalazione.'));
    }
  }

  @override
  Future<Either<Failure, PaginatedResult<Issue>>> getIssues({
    String? status,
    String? category,
    String? search,
    String? sort,
    String? cursor,
    String? scope,
  }) async {
    try {
      final result = await remoteDataSource.getIssues(
        status: status,
        category: category,
        search: search,
        sort: sort,
        cursor: cursor,
        scope: scope,
      );
      return Right(PaginatedResult<Issue>(
        items: result.items,
        nextCursor: result.nextCursor,
      ));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure('$e\n$stackTrace'));
      }
      return const Left(ServerFailure(
          'Si è verificato un errore durante il recupero delle segnalazioni.'));
    }
  }

  @override
  Future<Either<Failure, Issue>> getIssueById(int id) async {
    try {
      final result = await remoteDataSource.getIssueById(id);
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure('$e\n$stackTrace'));
      }
      return const Left(ServerFailure(
          'Si è verificato un errore durante il recupero della segnalazione.'));
    }
  }

  @override
  Future<Either<Failure, Issue>> updateIssueStatus(
      int id, IssueStatus status) async {
    try {
      final result = await remoteDataSource.updateIssueStatus(id, status);
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure('$e\n$stackTrace'));
      }
      return const Left(ServerFailure(
          'Si è verificato un errore durante l\'aggiornamento dello stato.'));
    }
  }
}


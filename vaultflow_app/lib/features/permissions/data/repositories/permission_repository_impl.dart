import 'package:dartz/dartz.dart';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/permissions/data/datasources/permission_remote_datasource.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/repositories/permission_repository.dart';

class PermissionRepositoryImpl implements PermissionRepository {
  final PermissionRemoteDataSource remoteDataSource;

  PermissionRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, PaginatedResult<Permission>>> getMyPermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
  }) async {
    try {
      final result = await remoteDataSource.getMyPermissions(
        status: status,
        from: from,
        to: to,
        showPast: showPast,
        search: search,
        sort: sort,
        cursor: cursor,
      );
      return Right(PaginatedResult(
        items: result.items,
        nextCursor: result.nextCursor,
      ));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, PaginatedResult<Permission>>> getEmployeePermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
    bool directCollaboratorsOnly = false,
  }) async {
    try {
      final result = await remoteDataSource.getEmployeePermissions(
        status: status,
        from: from,
        to: to,
        showPast: showPast,
        search: search,
        sort: sort,
        cursor: cursor,
        directCollaboratorsOnly: directCollaboratorsOnly,
      );
      return Right(PaginatedResult(
        items: result.items,
        nextCursor: result.nextCursor,
      ));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> createPermission(
      Map<String, dynamic> payload) async {
    try {
      await remoteDataSource.createPermission(payload);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> deletePermission(int id) async {
    try {
      await remoteDataSource.deletePermission(id);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> updatePermission(
      int id, Map<String, dynamic> payload) async {
    try {
      await remoteDataSource.updatePermission(id, payload);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> approvePermission(int id) async {
    try {
      await remoteDataSource.approvePermission(id);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> rejectPermission(int id) async {
    try {
      await remoteDataSource.rejectPermission(id);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> uploadCertificate({
    required int permissionId,
    required String fileName,
    required String base64,
  }) async {
    try {
      await remoteDataSource.uploadCertificate(
        permissionId: permissionId,
        fileName: fileName,
        base64: base64,
      );
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }
}


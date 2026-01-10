import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class GetCurrentUserParams {
  final bool forceRefresh;
  GetCurrentUserParams({this.forceRefresh = false});
}

class GetCurrentUserUseCase
    implements UseCase<UserEntity, GetCurrentUserParams> {
  final AuthRepository repository;

  GetCurrentUserUseCase(this.repository);

  @override
  Future<Either<Failure, UserEntity>> call(GetCurrentUserParams params) async {
    return await repository.getCurrentUser(forceRefresh: params.forceRefresh);
  }
}


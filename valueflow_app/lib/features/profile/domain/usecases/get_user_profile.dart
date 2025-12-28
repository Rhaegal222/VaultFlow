import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/usecases/usecase.dart';
import 'package:vaultflow/features/profile/domain/entities/user_profile.dart';
import 'package:vaultflow/features/profile/domain/repositories/profile_repository.dart';

/// Use case for retrieving the current user's profile
class GetUserProfile extends UseCase<UserProfile, NoParams> {
  final ProfileRepository repository;

  GetUserProfile(this.repository);

  @override
  Future<Either<Failure, UserProfile>> call(NoParams params) {
    return repository.getUserProfile();
  }
}

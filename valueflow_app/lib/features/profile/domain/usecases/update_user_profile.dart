import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/profile/domain/entities/user_profile.dart';
import 'package:kmsmobile/features/profile/domain/repositories/profile_repository.dart';

/// Use case for updating the user's profile information
class UpdateUserProfile extends UseCase<UserProfile, UserProfile> {
  final ProfileRepository repository;

  UpdateUserProfile(this.repository);

  @override
  Future<Either<Failure, UserProfile>> call(UserProfile profile) {
    return repository.updateUserProfile(profile);
  }
}

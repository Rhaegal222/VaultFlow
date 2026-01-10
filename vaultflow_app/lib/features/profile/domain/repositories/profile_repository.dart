import 'dart:io';
import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/profile/domain/entities/user_profile.dart';

/// Repository interface for user profile operations
abstract class ProfileRepository {
  /// Get the current user's profile
  Future<Either<Failure, UserProfile>> getUserProfile();

  /// Update the user's profile
  Future<Either<Failure, UserProfile>> updateUserProfile(UserProfile profile);

  /// Update the user's avatar image
  Future<Either<Failure, String>> updateAvatar(File imageFile);

  /// Delete the user's avatar
  Future<Either<Failure, void>> deleteAvatar();
}


import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/profile/domain/entities/user_profile.dart';

/// Base state for Profile Cubit
abstract class ProfileState extends Equatable {
  const ProfileState();
}

/// Initial state
class ProfileInitial extends ProfileState {
  @override
  List<Object?> get props => [];
}

/// Loading state
class ProfileLoading extends ProfileState {
  @override
  List<Object?> get props => [];
}

/// Loaded state with profile data
class ProfileLoaded extends ProfileState {
  final UserProfile profile;

  const ProfileLoaded(this.profile);

  @override
  List<Object?> get props => [profile];
}

/// Error state
class ProfileError extends ProfileState {
  final String message;

  const ProfileError(this.message);

  @override
  List<Object?> get props => [message];
}


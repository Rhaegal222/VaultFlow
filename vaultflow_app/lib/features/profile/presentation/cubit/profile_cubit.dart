import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/user_profile.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/get_user_profile.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/update_user_profile.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/profile_state.dart';

/// Cubit for managing user profile state
class ProfileCubit extends Cubit<ProfileState> {
  final GetUserProfile getUserProfile;
  final UpdateUserProfile updateUserProfile;

  ProfileCubit({
    required this.getUserProfile,
    required this.updateUserProfile,
  }) : super(ProfileInitial());

  /// Load user profile
  Future<void> loadProfile() async {
    emit(ProfileLoading());

    final result = await getUserProfile(NoParams());

    result.fold(
      (failure) => emit(const ProfileError('Failed to load profile')),
      (profile) => emit(ProfileLoaded(profile)),
    );
  }

  /// Update user profile
  Future<void> updateProfile(UserProfile profile) async {
    final currentState = state;
    if (currentState is! ProfileLoaded) return;

    emit(ProfileLoading());

    final result = await updateUserProfile(profile);

    result.fold(
      (failure) {
        emit(ProfileLoaded(currentState.profile));
        emit(const ProfileError('Failed to update profile'));
      },
      (updated) => emit(ProfileLoaded(updated)),
    );
  }
}


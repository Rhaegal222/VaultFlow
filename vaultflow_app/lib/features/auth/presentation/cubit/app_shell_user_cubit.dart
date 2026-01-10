import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';

/// A wrapper around UserProfileCubit that keeps user data always visible.
/// Used in AppShell for navigation bar, icons, and permissions.
/// Never emits Loading state - maintains previous data during refresh.
class AppShellUserCubit extends Cubit<UserProfileState> {
  final UserProfileCubit _userProfileCubit;
  UserEntity? _cachedUser;

  AppShellUserCubit(this._userProfileCubit) : super(UserProfileInitial()) {
    // Listen to the main UserProfileCubit and filter out Loading states
    _userProfileCubit.stream.listen((state) {
      if (state is UserProfileLoaded) {
        _cachedUser = state.user;
        emit(UserProfileLoaded(state.user));
      } else if (state is UserProfileError) {
        // If we have cached data, keep it visible even on error
        if (_cachedUser != null) {
          emit(UserProfileLoaded(_cachedUser!));
        } else {
          emit(state);
        }
      } else if (state is UserProfileInitial) {
        emit(state);
      }
      // Skip UserProfileLoading - keep showing cached data
    });

    // Initialize with current state if already loaded
    final currentState = _userProfileCubit.state;
    if (currentState is UserProfileLoaded) {
      _cachedUser = currentState.user;
      emit(UserProfileLoaded(currentState.user));
    }
  }

  bool hasAny(Iterable<String> permissions) {
    final currentState = state;
    if (currentState is UserProfileLoaded) {
      return permissions.any((p) => currentState.user.permissions.contains(p));
    }
    return false;
  }

  bool hasAll(Iterable<String> permissions) {
    final currentState = state;
    if (currentState is UserProfileLoaded) {
      return permissions
          .every((p) => currentState.user.permissions.contains(p));
    }
    return false;
  }
}


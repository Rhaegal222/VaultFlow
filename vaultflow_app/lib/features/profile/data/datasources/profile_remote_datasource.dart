import 'dart:io';
import 'package:vaultflow_app/features/profile/data/models/user_profile_model.dart';

/// Remote data source for user profile operations (API calls)
abstract class ProfileRemoteDataSource {
  Future<UserProfileModel> getUserProfile();
  Future<UserProfileModel> updateUserProfile(UserProfileModel profile);
  Future<String> uploadAvatar(File imageFile);
  Future<void> deleteAvatar();
}

class ProfileRemoteDataSourceImpl implements ProfileRemoteDataSource {
  // TODO: Inject HTTP client (Dio, http, etc.) when API endpoints are available

  const ProfileRemoteDataSourceImpl();

  @override
  Future<UserProfileModel> getUserProfile() async {
    // TODO: Implement actual API call
    // For now, return mock data
    throw UnimplementedError('Profile API endpoint not yet implemented');

    // Example implementation:
    // final response = await dio.get('/api/profile');
    // return UserProfileModel.fromJson(response.data);
  }

  @override
  Future<UserProfileModel> updateUserProfile(UserProfileModel profile) async {
    // TODO: Implement actual API call
    throw UnimplementedError('Profile update API endpoint not yet implemented');

    // Example implementation:
    // final response = await dio.put('/api/profile', data: profile.toJson());
    // return UserProfileModel.fromJson(response.data);
  }

  @override
  Future<String> uploadAvatar(File imageFile) async {
    // TODO: Implement actual API call for image upload
    throw UnimplementedError('Avatar upload API endpoint not yet implemented');

    // Example implementation:
    // final formData = FormData.fromMap({
    //   'avatar': await MultipartFile.fromFile(imageFile.path),
    // });
    // final response = await dio.post('/api/profile/avatar', data: formData);
    // return response.data['avatarUrl'] as String;
  }

  @override
  Future<void> deleteAvatar() async {
    // TODO: Implement actual API call
    throw UnimplementedError('Avatar delete API endpoint not yet implemented');

    // Example implementation:
    // await dio.delete('/api/profile/avatar');
  }
}


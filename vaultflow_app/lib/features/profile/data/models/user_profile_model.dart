import 'package:vaultflow_app/features/profile/domain/entities/user_profile.dart';

/// Data model for UserProfile with JSON serialization
class UserProfileModel extends UserProfile {
  const UserProfileModel({
    required super.userId,
    required super.username,
    required super.email,
    super.avatarUrl,
    super.displayName,
    super.firstName,
    super.lastName,
    super.createdAt,
  });

  /// Create from JSON (API response)
  factory UserProfileModel.fromJson(Map<String, dynamic> json) {
    return UserProfileModel(
      userId: json['userId'] as String? ?? json['id'] as String,
      username: json['username'] as String,
      email: json['email'] as String,
      avatarUrl: json['avatarUrl'] as String?,
      displayName: json['displayName'] as String?,
      firstName: json['firstName'] as String?,
      lastName: json['lastName'] as String?,
      createdAt: json['createdAt'] != null
          ? DateTime.parse(json['createdAt'] as String)
          : null,
    );
  }

  /// Convert to JSON (API request)
  Map<String, dynamic> toJson() {
    return {
      'userId': userId,
      'username': username,
      'email': email,
      if (avatarUrl != null) 'avatarUrl': avatarUrl,
      if (displayName != null) 'displayName': displayName,
      if (firstName != null) 'firstName': firstName,
      if (lastName != null) 'lastName': lastName,
      if (createdAt != null) 'createdAt': createdAt!.toIso8601String(),
    };
  }

  /// Convert from domain entity
  factory UserProfileModel.fromEntity(UserProfile entity) {
    return UserProfileModel(
      userId: entity.userId,
      username: entity.username,
      email: entity.email,
      avatarUrl: entity.avatarUrl,
      displayName: entity.displayName,
      firstName: entity.firstName,
      lastName: entity.lastName,
      createdAt: entity.createdAt,
    );
  }

  /// Convert to domain entity
  UserProfile toEntity() {
    return UserProfile(
      userId: userId,
      username: username,
      email: email,
      avatarUrl: avatarUrl,
      displayName: displayName,
      firstName: firstName,
      lastName: lastName,
      createdAt: createdAt,
    );
  }
}


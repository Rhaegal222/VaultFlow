import 'package:equatable/equatable.dart';

/// Domain entity representing a user's profile information
class UserProfile extends Equatable {
  final String userId;
  final String username;
  final String email;
  final String? avatarUrl;
  final String? displayName;
  final String? firstName;
  final String? lastName;
  final DateTime? createdAt;

  const UserProfile({
    required this.userId,
    required this.username,
    required this.email,
    this.avatarUrl,
    this.displayName,
    this.firstName,
    this.lastName,
    this.createdAt,
  });

  @override
  List<Object?> get props => [
        userId,
        username,
        email,
        avatarUrl,
        displayName,
        firstName,
        lastName,
        createdAt,
      ];

  UserProfile copyWith({
    String? userId,
    String? username,
    String? email,
    String? avatarUrl,
    String? displayName,
    String? firstName,
    String? lastName,
    DateTime? createdAt,
  }) {
    return UserProfile(
      userId: userId ?? this.userId,
      username: username ?? this.username,
      email: email ?? this.email,
      avatarUrl: avatarUrl ?? this.avatarUrl,
      displayName: displayName ?? this.displayName,
      firstName: firstName ?? this.firstName,
      lastName: lastName ?? this.lastName,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  String get fullName {
    if (firstName != null && lastName != null) {
      return '$firstName $lastName';
    }
    return displayName ?? username;
  }
}

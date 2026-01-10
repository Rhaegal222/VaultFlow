import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/auth/data/models/token_model.dart';
import 'package:vaultflow_app/features/auth/data/models/user_model.dart';

abstract class AuthLocalDataSource {
  Future<void> saveToken(TokenModel token);
  Future<TokenModel?> getToken();
  Future<void> deleteToken();

  Future<void> saveUser(UserModel user);
  Future<UserModel?> getUser();
  Future<void> deleteUser();

  Future<void> saveLastEmail(String email);
  Future<String?> getLastEmail();
}

class AuthLocalDataSourceImpl implements AuthLocalDataSource {
  final FlutterSecureStorage secureStorage;

  static const _kAccessToken = 'auth_access_token';
  static const _kRefreshToken = 'auth_refresh_token';
  static const _kExpiry = 'auth_expiry';
  static const _kUser = 'auth_user';
  static const _kLastEmail = 'auth_last_email';

  AuthLocalDataSourceImpl({required this.secureStorage});

  @override
  Future<void> saveToken(TokenModel token) async {
    try {
      await secureStorage.write(key: _kAccessToken, value: token.accessToken);
      if (token.refreshToken != null) {
        await secureStorage.write(
            key: _kRefreshToken, value: token.refreshToken);
      }
      if (token.expiry != null) {
        await secureStorage.write(
            key: _kExpiry, value: token.expiry!.toIso8601String());
      }
    } catch (e) {
      throw CacheException('Failed to save token: $e');
    }
  }

  @override
  Future<TokenModel?> getToken() async {
    try {
      final accessToken = await secureStorage.read(key: _kAccessToken);
      if (accessToken == null) return null;

      final refreshToken = await secureStorage.read(key: _kRefreshToken);
      final expiryStr = await secureStorage.read(key: _kExpiry);
      DateTime? expiry;
      if (expiryStr != null) {
        expiry = DateTime.tryParse(expiryStr);
      }

      return TokenModel(
        accessToken: accessToken,
        refreshToken: refreshToken,
        expiry: expiry,
      );
    } catch (e) {
      throw CacheException('Failed to get token: $e');
    }
  }

  @override
  Future<void> deleteToken() async {
    try {
      await secureStorage.delete(key: _kAccessToken);
      await secureStorage.delete(key: _kRefreshToken);
      await secureStorage.delete(key: _kExpiry);
    } catch (e) {
      throw CacheException('Failed to delete token: $e');
    }
  }

  @override
  Future<void> saveUser(UserModel user) async {
    try {
      final jsonStr = json.encode(user.toJson());
      await secureStorage.write(key: _kUser, value: jsonStr);
    } catch (e) {
      throw CacheException('Failed to save user: $e');
    }
  }

  @override
  Future<UserModel?> getUser() async {
    try {
      final jsonStr = await secureStorage.read(key: _kUser);
      if (jsonStr == null) return null;

      final Map<String, dynamic> jsonMap = json.decode(jsonStr);
      return UserModel.fromJson(jsonMap);
    } catch (e) {
      throw CacheException('Failed to get user: $e');
    }
  }

  @override
  Future<void> deleteUser() async {
    try {
      await secureStorage.delete(key: _kUser);
    } catch (e) {
      throw CacheException('Failed to delete user: $e');
    }
  }

  @override
  Future<void> saveLastEmail(String email) async {
    try {
      await secureStorage.write(key: _kLastEmail, value: email);
    } catch (e) {
      throw CacheException('Failed to save last email: $e');
    }
  }

  @override
  Future<String?> getLastEmail() async {
    try {
      return await secureStorage.read(key: _kLastEmail);
    } catch (e) {
      throw CacheException('Failed to get last email: $e');
    }
  }
}


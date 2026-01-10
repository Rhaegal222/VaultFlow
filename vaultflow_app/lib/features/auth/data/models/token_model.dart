import 'package:vaultflow_app/features/auth/domain/entities/token_entity.dart';

class TokenModel extends TokenEntity {
  const TokenModel({
    required super.accessToken,
    super.refreshToken,
    super.expiry,
  });

  factory TokenModel.fromJson(Map<String, dynamic> json) {
    return TokenModel(
      accessToken: json['access_token'] ?? '',
      refreshToken: json['refresh_token'],
      expiry: json['expires_in'] != null
          ? DateTime.now().add(Duration(seconds: json['expires_in']))
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'access_token': accessToken,
      'refresh_token': refreshToken,
      'expires_in': expiry?.difference(DateTime.now()).inSeconds,
    };
  }
}


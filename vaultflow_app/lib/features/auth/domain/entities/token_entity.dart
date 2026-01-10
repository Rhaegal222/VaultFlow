import 'package:equatable/equatable.dart';

class TokenEntity extends Equatable {
  final String accessToken;
  final String? refreshToken;
  final DateTime? expiry;

  const TokenEntity({
    required this.accessToken,
    this.refreshToken,
    this.expiry,
  });

  bool get isExpired {
    if (expiry == null) return false;
    return DateTime.now().isAfter(expiry!);
  }

  @override
  List<Object?> get props => [accessToken, refreshToken, expiry];
}

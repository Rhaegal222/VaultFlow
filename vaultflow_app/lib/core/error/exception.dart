// Core Exception Classes
//
// Exceptions thrown by DataSources and caught by Repositories
// Converted to Failures at Repository level

/// Exception thrown when server returns an error
class ServerException implements Exception {
  final String message;
  final int? statusCode;

  ServerException(this.message, {this.statusCode});

  @override
  String toString() => 'ServerException: $message (Code: $statusCode)';
}

/// Exception thrown when cache operation fails
class CacheException implements Exception {
  final String message;

  CacheException(this.message);

  @override
  String toString() => 'CacheException: $message';
}

/// Exception thrown when network is unavailable
class NetworkException implements Exception {
  final String message;

  NetworkException(this.message);

  @override
  String toString() => 'NetworkException: $message';
}

/// Exception thrown for validation errors
class ValidationException implements Exception {
  final String message;

  ValidationException(this.message);

  @override
  String toString() => 'ValidationException: $message';
}

/// Exception thrown for specific business rule violations (e.g., 422)
class BusinessRuleException implements Exception {
  final String message;
  final String? code;
  final String? uiMessageKey;

  BusinessRuleException(this.message, {this.code, this.uiMessageKey});

  @override
  String toString() => 'BusinessRuleException: $message (Code: $code)';
}

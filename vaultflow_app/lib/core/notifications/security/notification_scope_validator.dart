import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';

abstract class NotificationScopeValidator {
  Future<bool> validate(NotificationPayload payload);
}

class NotificationScopeValidatorImpl implements NotificationScopeValidator {
  // In a real app, inject UserSession or AuthRepository here

  @override
  Future<bool> validate(NotificationPayload payload) async {
    // Example logic:
    // 1. Check if payload has 'userId' in metadata
    // 2. Compare with current user ID
    // 3. Return false if mismatch

    final targetUserId = payload.metadata?['user_id'];
    if (targetUserId != null) {
      // final currentUserId = userSession.userId;
      // if (targetUserId != currentUserId) return false;
    }

    return true;
  }
}


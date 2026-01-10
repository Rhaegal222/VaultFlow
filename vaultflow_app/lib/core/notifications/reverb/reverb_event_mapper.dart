import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';

class ReverbEventMapper {
  static NotificationPayload? mapEventToPayload(
      String eventName, dynamic data) {
    // Example mapping:
    // Event: 'App\Events\NewMessage' -> Type: 'chat_message'

    if (eventName.endsWith('NewMessage')) {
      return NotificationPayload(
        type: 'chat_message',
        id: data['id']?.toString(),
        title: 'New Message',
        body: data['content']?.toString(),
        data: data as Map<String, dynamic>,
      );
    }

    // Add more mappings

    return null;
  }
}


import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_event_mapper.dart';

class ReverbNotificationIntegrator {
  final ReverbClient _reverbClient;
  final NotificationPort _notificationPort;

  ReverbNotificationIntegrator(this._reverbClient, this._notificationPort);

  void listenToEvents(String channelName, String eventName) {
    _reverbClient.listen(channelName, eventName, (data) async {
      final payload = ReverbEventMapper.mapEventToPayload(eventName, data);

      if (payload != null) {
        // OS Level Escalation: Show local notification
        // In a real app, check if app is in foreground/background
        // If foreground, maybe show in-app toast.
        // If background, show local notification.

        await _notificationPort.showNotification(
          id: payload.id.hashCode,
          title: payload.title ?? 'New Event',
          body: payload.body ?? '',
          payload: payload.route, // Or serialize full payload
        );
      }
    });
  }
}


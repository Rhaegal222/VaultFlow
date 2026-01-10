import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';

class ReverbSubscriptionManager {
  final ReverbClient _client;

  ReverbSubscriptionManager(this._client);

  void subscribeToChannel({
    required String channelName,
    required String eventName,
    required void Function(dynamic) callback,
    bool isPrivate = true,
  }) {
    debugPrint(
        '[ReverbSubscriptionManager] Subscribing to $channelName for event $eventName');
    _client.listen(
      channelName,
      eventName,
      callback,
      isPrivate: isPrivate,
    );
  }
}


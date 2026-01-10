import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_channels.dart';

class ReverbChannelService {
  final ReverbClient _client;
  final Set<String> _subscribedChannels = {};

  ReverbChannelService(this._client);

  void subscribeToUser(String userId) {
    final channel = ReverbChannels.userChannel(userId);
    _subscribe(channel);
  }

  void subscribeToTenant(String tenantId) {
    final channel = ReverbChannels.tenantChannel(tenantId);
    _subscribe(channel);
  }

  void subscribeToSupport() {
    _subscribe('support');
  }

  void _subscribe(String channel) {
    if (_subscribedChannels.contains(channel)) return;

    // Jitter handles subscription implicitly when listening to events on a channel.
    // But we might want to just "join" without listening to specific events yet?
    // Jitter v0.0.1 API is limited. We usually listen to events.
    // For now, we'll track what we intend to be subscribed to.
    _subscribedChannels.add(channel);

    // In a real implementation, we might set up a default listener or just wait for specific event listeners.
  }

  void unsubscribe(String channel) {
    if (_subscribedChannels.contains(channel)) {
      _client.leave(channel);
      _subscribedChannels.remove(channel);
    }
  }
}


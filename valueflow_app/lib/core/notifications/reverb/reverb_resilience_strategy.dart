class ReverbResilienceStrategy {
  // Store last received event ID per channel
  final Map<String, String> _lastEventIds = {};

  void onEventReceived(String channel, String eventId) {
    _lastEventIds[channel] = eventId;
  }

  Future<void> recoverGaps(String channel) async {
    final lastId = _lastEventIds[channel];
    if (lastId != null) {
      // Call API to fetch events since lastId
      // await api.getEvents(channel, since: lastId);
    }
  }
}

/// Service interface for communication between isolates (e.g. Main <-> Worker).
abstract class CommunicationService {
  /// Stream of messages received from other isolates.
  Stream<dynamic> get messageStream;

  /// Initialize the communication channel (Main Isolate only).
  void initialize();

  /// Send a message to the Main Isolate.
  bool sendToMain(dynamic message);

  /// Dispose resources.
  void dispose();
}

import 'dart:isolate';
import 'dart:ui';
import 'package:flutter/foundation.dart';
import 'package:vaultflow/core/tasks/domain/services/communication_service.dart';

/// Implementation of [CommunicationService] using [IsolateNameServer].
class CommunicationServiceImpl implements CommunicationService {
  static const String _kMainAppPortName = 'VaultFlow.communication.main_port';

  // Singleton pattern is still useful internally for static access from workers if needed,
  // but we expose it via DI for the main app.
  static final CommunicationServiceImpl _instance =
      CommunicationServiceImpl._internal();
  factory CommunicationServiceImpl() => _instance;
  CommunicationServiceImpl._internal();

  ReceivePort? _receivePort;
  Stream<dynamic>? _broadcastStream;

  @override
  Stream<dynamic> get messageStream {
    if (_broadcastStream == null) {
      _initReceivePort();
    }
    return _broadcastStream!;
  }

  @override
  void initialize() {
    _initReceivePort();
  }

  void _initReceivePort() {
    if (_receivePort != null) return;

    _receivePort = ReceivePort();
    _broadcastStream = _receivePort!.asBroadcastStream();

    IsolateNameServer.removePortNameMapping(_kMainAppPortName);
    final success = IsolateNameServer.registerPortWithName(
      _receivePort!.sendPort,
      _kMainAppPortName,
    );

    debugPrint(
        '[CommunicationService] Initialized ReceivePort. Registered "$_kMainAppPortName": $success');

    if (kDebugMode) {
      _broadcastStream!.listen((message) {
        debugPrint('[CommunicationService] 📩 Received message: $message');
      });
    }
  }

  @override
  bool sendToMain(dynamic message) {
    // Static lookup is fine for implementation detail
    final sendPort = IsolateNameServer.lookupPortByName(_kMainAppPortName);
    if (sendPort != null) {
      sendPort.send(message);
      return true;
    } else {
      debugPrint(
          '[CommunicationService] ⚠️ Main App Port not found. Is the app running?');
      return false;
    }
  }

  @override
  void dispose() {
    IsolateNameServer.removePortNameMapping(_kMainAppPortName);
    _receivePort?.close();
    _receivePort = null;
    _broadcastStream = null;
  }
}

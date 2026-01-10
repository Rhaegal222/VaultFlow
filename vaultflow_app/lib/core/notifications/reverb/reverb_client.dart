import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter_jitter/flutter_jitter.dart';
import 'package:flutter_jitter/flutter_jitter_options.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_config.dart';

typedef AuthTokenProvider = Future<String?> Function();

class ReverbClient {
  final AuthTokenProvider _tokenProvider;
  // Map of channel name -> Jitter instance
  final Map<String, FlutterJitter> _channelInstances = {};

  bool _isInitialized = false;

  // Stato connessione (approssimato, true se abbiamo almeno una connessione attiva)
  bool get isConnected => _channelInstances.isNotEmpty;

  ReverbClient(this._tokenProvider);

  final List<Function> _pendingSubscriptions = [];

  Future<void> initialize() async {
    // Mark as initialized so we can start processing queue
    _isInitialized = true;

    // Process pending subscriptions
    _processPendingSubscriptions();
  }

  void connect() {
    debugPrint('[Reverb] Connect called (lazy connection on subscribe)');
  }

  Future<void> disconnect() async {
    debugPrint('[Reverb] Disconnecting all channels...');
    final closures = <Future>[];
    for (final channelName in _channelInstances.keys) {
      closures.add(
          _disconnectInstance(channelName, _channelInstances[channelName]));
    }
    await Future.wait(closures);
    _channelInstances.clear();
    _pendingSubscriptions.clear();
    _channelListeners.clear();
    _activeJitterSubscriptions.clear();
    debugPrint('[Reverb] Disconnected');
  }

  Future<void> _disconnectInstance(
      String channelName, FlutterJitter? instance) async {
    if (instance == null) return;
    final completer = Completer<void>();
    runZonedGuarded(() async {
      try {
        instance.close();
        if (!completer.isCompleted) completer.complete();
      } catch (e) {
        if (!e.toString().contains('Invalid argument')) {
          debugPrint('[ReverbClient] Error disconnecting $channelName: $e');
        }
        if (!completer.isCompleted) completer.complete();
      }
    }, (error, stack) {
      if (!error.toString().contains('Invalid argument')) {
        debugPrint(
            '[ReverbClient] Async error disconnecting $channelName: $error');
      }
      if (!completer.isCompleted) completer.complete();
    });
    return completer.future;
  }

  /// Ascolta un evento su un canale.
  /// Jitter gestisce internamente la sottoscrizione.
  final Map<String, List<Function(dynamic)>> _channelListeners = {};

  void listen(
    String channelName,
    String eventName,
    void Function(dynamic) callback, {
    bool isPrivate = true,
  }) {
    // If not initialized, queue it
    if (!_isInitialized) {
      debugPrint(
          '[ReverbClient] ⏳ Queueing subscription for $channelName ($eventName) - Client not yet initialized');
      _pendingSubscriptions.add(() {
        listen(channelName, eventName, callback, isPrivate: isPrivate);
      });
      return;
    }

    // Register callback internally
    final key = '$channelName:$eventName';
    if (!_channelListeners.containsKey(key)) {
      _channelListeners[key] = [];
    }
    _channelListeners[key]!.add(callback);

    // Ensure we have a Jitter instance for this channel
    _ensureJitterInstanceAndSubscribe(channelName, isPrivate);
  }

  // Actually, let's rewrite the logic to be cleaner:
  final Set<String> _activeJitterSubscriptions = {};
  final Set<String> _initializingChannels = {};

  Future<void> _ensureJitterInstanceAndSubscribe(
      String channelName, bool isPrivate) async {
    if (_activeJitterSubscriptions.contains(channelName)) {
      debugPrint(
          '[ReverbClient] ✅ Already subscribed to $channelName. Skipping Jitter creation.');
      return;
    }

    if (_initializingChannels.contains(channelName)) {
      // Already connecting/initializing
      return;
    }

    _initializingChannels.add(channelName);

    debugPrint(
        '[ReverbClient] Creating new Jitter connection for channel: $channelName');

    if (!_isInitialized) {
      debugPrint('[ReverbClient] Not initialized, cannot subscribe.');
      _initializingChannels.remove(channelName);
      return;
    }

    try {
      // 1. Fetch FRESH token right now
      final token = await _tokenProvider();
      debugPrint('[ReverbClient] Fetched fresh token for $channelName');

      // 2. Build options locally
      final options = FlutterJitterOptions(
        // Base Reverb Params
        scheme: ReverbConfig.useTls ? 'wss' : 'ws',
        host: ReverbConfig.host,
        port: (ReverbConfig.wsPort ?? (ReverbConfig.useTls ? 443 : 8081))
            .toString(),
        appKey: ReverbConfig.key,

        // Auth Config for private channels
        authUrl: '${AppConfig.normalizedApiUrl}broadcasting/auth',
        authToken: token,

        // Defaults
        usePrefix: true,
        privatePrefix: 'private-',
      );

      // Create a dedicated instance for this channel
      final instance = FlutterJitter(options: options);
      _channelInstances[channelName] = instance;

      instance.listen((message) {
        debugPrint('[ReverbClient] 📥 MESSAGE RECEIVED:');
        debugPrint('  ├─ Channel: $channelName');
        debugPrint('  ├─ Event: ${message.event}');
        debugPrint('  └─ Data: ${message.data}');

        // Dispatch to all matching listeners for THIS channel
        final key = '$channelName:${message.event}';
        if (_channelListeners.containsKey(key)) {
          debugPrint(
              '[ReverbClient] 🎯 Dispatching to ${_channelListeners[key]!.length} listeners for key: $key');
          for (final cb in _channelListeners[key]!) {
            try {
              cb(message.data);
            } catch (e) {
              debugPrint(
                  '[ReverbClient] ❌ Error in event callback ($channelName): $e');
            }
          }
        } else {
          debugPrint('[ReverbClient] ⚠️ No listener found for key: $key');
          debugPrint(
              '  └─ Registered keys: ${_channelListeners.keys.join(', ')}');
        }
      }, channelName, isPrivate: isPrivate);

      _activeJitterSubscriptions.add(channelName);
    } catch (e) {
      debugPrint(
          '[ReverbClient] Error subscribing to channel $channelName: $e');
    } finally {
      _initializingChannels.remove(channelName);
    }
  }

  void leave(String channelName) {
    debugPrint('[Reverb] Leaving channel $channelName');
    final instance = _channelInstances.remove(channelName);
    if (instance != null) {
      _disconnectInstance(channelName, instance);
      _activeJitterSubscriptions.remove(channelName);
      // We could also clear listeners for this channel here
    }
  }

  void _processPendingSubscriptions() {
    if (_pendingSubscriptions.isEmpty) return;
    debugPrint(
        '[ReverbClient] Processing ${_pendingSubscriptions.length} pending subscriptions...');
    for (final subscription in _pendingSubscriptions) {
      subscription();
    }
    _pendingSubscriptions.clear();
  }
}


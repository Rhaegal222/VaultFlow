import 'package:vaultflow_app/app/config/app_config.dart';

class ReverbConfig {
  static String get host => AppConfig.reverbHost;
  static String get key => AppConfig.reverbKey;
  static bool get useTls => AppConfig.reverbUseTls;
  static int? get wsPort => AppConfig.reverbWsPort;

  static String get wsUrl {
    if (AppConfig.websocketUrl.isNotEmpty) {
      return AppConfig.websocketUrl;
    }
    // Construct URL if not explicitly set
    final scheme = useTls ? 'wss' : 'ws';
    final portPart = wsPort != null
        ? ':$wsPort'
        : (useTls
            ? ''
            : ':8081'); // Default to 8081 for non-TLS (dev), 443 for TLS (prod)
    return '$scheme://$host$portPart/app/$key';
  }

  static const Duration connectTimeout = Duration(seconds: 10);
  static const Duration pingInterval = Duration(seconds: 30);
}


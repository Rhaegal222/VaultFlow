// lib/app/app_config.dart
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/config/config_loader.dart';

class AppConfig {
  static bool _ready = false;

  // Primary Configuration
  static late final String env;
  static late final String flavor;
  static late final String appName;
  static late final String bundleId;
  static late final String deepLinkScheme;
  static late final String appVersion;
  static late final String deviceName;
  static late final Map<String, dynamic> detailedDeviceInfo;
  static late final String buildNumber;
  static late final String apiUrl;
  static late final Uri privacyUrl;
  static late final String websocketUrl;
  static late final String reverbKey;
  static late final String reverbHost;
  static late final bool reverbUseTls;
  static late final int? reverbWsPort;
  static late final String logLevel;
  static late final String mapsApiKey;
  static late final Duration httpTimeout;
  static late final int httpMaxRetries;
  static late final Map<String, bool> featureFlags;
  static late final List<Locale> supportedLocales;
  static late final Locale fallbackLocale;

  // Computed service identifiers (derived from bundleId/deepLinkScheme)
  static String get notificationMetaDataName =>
      '$bundleId.service.NOTIFICATION_ICON';
  static String get foregroundServiceChannelId =>
      '${deepLinkScheme}_foreground_service';
  static String get foregroundServiceChannelName =>
      '$appName Background Service';

  static Future<void> initialize() async {
    if (_ready) return;

    // 1) Load YAML config files (local overrides main)
    final paths = ['assets/config/app_config.yaml'];

    // Only load local overrides in debug/profile modes
    if (!kReleaseMode) {
      paths.add('assets/config/app_config.local.yaml');
    }

    await ConfigLoader.loadYamlConfigs(paths);

    // 2) Main variables
    env = _str('APP_ENV', fallback: kReleaseMode ? 'prod' : 'dev');
    flavor = _str('APP_FLAVOR', fallback: 'default');
    appName = _str('APP_NAME', fallback: 'VaultFlow');
    bundleId = _str('BUNDLE_ID', fallback: 'com.vaultflow.app');
    deepLinkScheme = _str('DEEP_LINK_SCHEME', fallback: 'vaultflow');
    appVersion = _str('APP_VERSION', fallback: 'N/A');
    buildNumber = _str('APP_BUILD', fallback: 'N/A');

    String debugHost = 'localhost';
    if (Platform.isAndroid) {
      debugHost = '10.0.2.2';
    }

    try {
      if (!kDebugMode) {
        debugHost = '';
      }

      final debugPort =
          _require('API_DEBUG_PORT', message: 'Missing API_DEBUG_PORT');
      final releaseUrl =
          _require('API_RELEASE_URL', message: 'Missing API_RELEASE_URL');

      apiUrl = kDebugMode ? 'http://$debugHost:$debugPort' : releaseUrl;
    } catch (e) {
      debugPrint(
          '[AppConfig] Critical Error loading API URL: $e. Check --dart-define or assets/config.');
      apiUrl = 'http://invalid-config/api';
    }

    websocketUrl = _str('WS_URL', fallback: '');
    reverbKey = _str('REVERB_KEY', fallback: 'reverb_app_key');

    // Use debugHost for Reverb in debug mode if REVERB_HOST is not set
    reverbHost = _str('REVERB_HOST',
        fallback: kDebugMode ? debugHost : 'api.vaultflow.app');
    // Disable TLS in debug mode by default (assuming local Reverb without SSL)
    reverbUseTls = _bool('REVERB_USE_TLS', fallback: !kDebugMode);
    reverbWsPort = _intNullable('REVERB_WS_PORT');
    logLevel = _str('LOG_LEVEL', fallback: kReleaseMode ? 'warning' : 'info');
    mapsApiKey = _str('MAPS_API_KEY', fallback: '');
    httpTimeout =
        _duration('HTTP_TIMEOUT', fallback: const Duration(seconds: 30));
    httpMaxRetries = _int('HTTP_MAX_RETRIES', fallback: 1);
    featureFlags = ConfigLoader.collectFeatureFlags(prefix: 'FF_');

    supportedLocales = _locales('SUPPORTED_LOCALES', fallback: const [
      Locale('it', 'IT'),
      Locale('en', 'US'),
    ]);
    fallbackLocale =
        _locale('FALLBACK_LOCALE', fallback: const Locale('it', 'IT'));

    // Privacy URL
    final privacy =
        _str('PRIVACY_URL', fallback: 'https://example.com/privacy');
    privacyUrl = Uri.parse(privacy);

    // Device info
    detailedDeviceInfo = await ConfigLoader.loadDeviceInfo();
    // Helper to get device name from the map is tricky since ConfigLoader.getDeviceName needs the map but logic was inside AppConfig.
    // I'll use ConfigLoader.getDeviceName
    deviceName = ConfigLoader.getDeviceName(detailedDeviceInfo);

    _ready = true;
    debugPrint('[AppConfig] Initialized. Env: $env, API: $apiUrl');
    debugPrint(
        '[AppConfig] Reverb Config -> Host: $reverbHost, Port: $reverbWsPort, TLS: $reverbUseTls');
    debugPrint(
        '[AppConfig] Platform -> Android: ${Platform.isAndroid}, iOS: ${Platform.isIOS}, DebugHost: $debugHost');
  }

  /// Returns the API URL normalized with /api/v1/ suffix and trailing slash.
  static String get normalizedApiUrl {
    _assertReady();
    String normalizedBase = apiUrl.replaceAll(RegExp(r'/+$'), '');
    if (!normalizedBase.endsWith('/api/v1')) {
      if (normalizedBase.endsWith('/api')) {
        normalizedBase = '$normalizedBase/v1';
      } else {
        normalizedBase = '$normalizedBase/api/v1';
      }
    }
    if (!normalizedBase.endsWith('/')) {
      normalizedBase = '$normalizedBase/';
    }
    return normalizedBase;
  }

  static String debugDump() {
    _assertReady();
    return [
      'env=$env',
      'flavor=$flavor',
      'appName=$appName',
      'appVersion=$appVersion ($buildNumber)',
      'deviceName=$deviceName',
      'apiUrl=$apiUrl',
      'privacy=${privacyUrl.toString()}',
      'ws=$websocketUrl',
      'reverbKey=$reverbKey',
      'reverbHost=$reverbHost',
      'logLevel=$logLevel',
      'timeout=${httpTimeout.inMilliseconds}ms',
      'retries=$httpMaxRetries',
      'locales=${supportedLocales.map((l) => l.toLanguageTag()).join(",")}',
      'fallback=${fallbackLocale.toLanguageTag()}',
      'features=${featureFlags.entries.map((e) => "${e.key}:${e.value}").join(",")}',
    ].join(' | ');
  }

  static String? raw(String key) => ConfigLoader.raw(key);

  static String _require(String key, {String? message}) {
    final v = raw(key);
    if (v == null) {
      throw StateError(message ??
          'Required config key missing: "$key". Provide via --dart-define or assets/config.');
    }
    return v;
  }

  static void _assertReady() {
    if (!_ready) {
      throw StateError(
          'AppConfig not initialized. Call AppConfig.initialize() first.');
    }
  }

  static String _str(String key, {required String fallback}) {
    final v = raw(key);
    return (v == null || v.isEmpty) ? fallback : v;
  }

  static int _int(String key, {required int fallback}) {
    final v = raw(key);
    if (v == null) return fallback;
    return int.tryParse(v) ?? fallback;
  }

  static Duration _duration(String key, {required Duration fallback}) {
    final v = raw(key);
    if (v == null) return fallback;
    final ms = int.tryParse(v);
    if (ms != null) return Duration(milliseconds: ms);
    final s = double.tryParse(v);
    if (s != null) return Duration(milliseconds: (s * 1000).round());
    return fallback;
  }

  static Locale _locale(String key, {required Locale fallback}) {
    final v = raw(key);
    if (v == null || v.isEmpty) return fallback;
    final parts = v.split(RegExp(r'[_-]'));
    if (parts.length == 2 && parts[0].isNotEmpty && parts[1].isNotEmpty) {
      return Locale(parts[0], parts[1]);
    } else if (parts.length == 1 && parts[0].isNotEmpty) {
      return Locale(parts[0]);
    }
    return fallback;
  }

  static List<Locale> _locales(String key, {required List<Locale> fallback}) {
    final v = raw(key);
    if (v == null || v.isEmpty) return fallback;
    final items = v.split(',').map((e) => e.trim()).where((e) => e.isNotEmpty);
    final list = <Locale>[];
    for (final it in items) {
      final parts = it.split(RegExp(r'[_-]'));
      if (parts.length == 2 && parts[0].isNotEmpty && parts[1].isNotEmpty) {
        list.add(Locale(parts[0], parts[1]));
      } else if (parts.length == 1 && parts[0].isNotEmpty) {
        list.add(Locale(parts[0]));
      }
    }
    return list.isEmpty ? fallback : list;
  }

  static bool _bool(String key, {required bool fallback}) {
    final v = raw(key);
    if (v == null || v.isEmpty) return fallback;
    final lower = v.toLowerCase();
    if (lower == 'true' || lower == '1' || lower == 'yes') return true;
    if (lower == 'false' || lower == '0' || lower == 'no') return false;
    return fallback;
  }

  static int? _intNullable(String key) {
    final v = raw(key);
    if (v == null || v.isEmpty) return null;
    return int.tryParse(v);
  }
}

import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart' show rootBundle;
import 'package:yaml/yaml.dart' as yaml;

class ConfigLoader {
  static final Map<String, String> _config = {};

  /// Load a single YAML config file
  static Future<void> loadYamlConfigIfExists(String path) async {
    try {
      final text = await rootBundle.loadString(path);
      final doc = yaml.loadYaml(text);
      if (doc is yaml.YamlMap) {
        for (final entry in doc.entries) {
          final k = entry.key;
          final v = entry.value;
          if (k is String && v != null) {
            _config[k] = v.toString();
          }
        }
      }
      debugPrint('[ConfigLoader] Loaded config from: $path');
    } catch (_) {
      // Silently ignore if file does not exist or is invalid.
    }
  }

  /// Load multiple YAML config files in order.
  /// Later files override earlier ones (useful for local overrides).
  static Future<void> loadYamlConfigs(List<String> paths) async {
    for (final path in paths) {
      await loadYamlConfigIfExists(path);
    }
  }

  static Future<Map<String, dynamic>> loadDeviceInfo() async {
    final di = DeviceInfoPlugin();
    Map<String, dynamic> deviceData = {};

    try {
      if (kIsWeb) {
        final info = await di.webBrowserInfo;
        deviceData = _webBrowserInfoToMap(info);
      } else if (Platform.isAndroid) {
        final info = await di.androidInfo;
        deviceData = info.data;
      } else if (Platform.isIOS) {
        final info = await di.iosInfo;
        deviceData = info.data;
      } else if (Platform.isLinux) {
        final info = await di.linuxInfo;
        deviceData = info.data;
      } else if (Platform.isMacOS) {
        final info = await di.macOsInfo;
        deviceData = info.data;
      } else if (Platform.isWindows) {
        final info = await di.windowsInfo;
        deviceData = info.data;
      } else if (Platform.isFuchsia) {
        deviceData = {'platform': 'Fuchsia'};
      }
    } catch (e) {
      debugPrint('[ConfigLoader] Failed to get device info: $e');
      deviceData = {'error': e.toString()};
    }
    return deviceData;
  }

  static String getDeviceName(Map<String, dynamic> deviceData) {
    if (kIsWeb) {
      return '${deviceData['browserName'] ?? 'Unknown'} on ${deviceData['platform'] ?? "Web"}';
    } else if (Platform.isAndroid) {
      return '${deviceData['manufacturer']} ${deviceData['model']} (Android ${deviceData['version.release']})';
    } else if (Platform.isIOS) {
      return '${deviceData['localizedModel']} (${deviceData['systemName']} ${deviceData['systemVersion']})';
    } else if (Platform.isLinux) {
      return '${deviceData['prettyName']} (${deviceData['versionId'] ?? 'N/A'})';
    } else if (Platform.isMacOS) {
      return '${deviceData['model']} (macOS ${deviceData['osRelease']})';
    } else if (Platform.isWindows) {
      return '${deviceData['computerName']} (${deviceData['productName']})';
    } else if (Platform.isFuchsia) {
      return 'Fuchsia Device';
    }
    return 'Unknown Device';
  }

  static Map<String, dynamic> _webBrowserInfoToMap(WebBrowserInfo info) {
    return {
      'browserName': info.browserName.name,
      'appCodeName': info.appCodeName,
      'appName': info.appName,
      'appVersion': info.appVersion,
      'deviceMemory': info.deviceMemory,
      'language': info.language,
      'languages': info.languages,
      'platform': info.platform,
      'product': info.product,
      'productSub': info.productSub,
      'userAgent': info.userAgent,
      'vendor': info.vendor,
      'vendorSub': info.vendorSub,
      'hardwareConcurrency': info.hardwareConcurrency,
      'maxTouchPoints': info.maxTouchPoints,
    };
  }

  // Priority: --dart-define > assets/config > Platform.environment
  static String? raw(String key) {
    final def = String.fromEnvironment(key, defaultValue: '');
    if (def.isNotEmpty) return def;

    final fromAsset = _config[key];
    if (fromAsset != null && fromAsset.trim().isNotEmpty) {
      return fromAsset.trim();
    }

    final envVar = Platform.environment[key];
    if (envVar != null && envVar.trim().isNotEmpty) return envVar.trim();

    return null;
  }

  static Map<String, bool> collectFeatureFlags({required String prefix}) {
    final map = <String, bool>{};

    // 1) From assets/config loaded
    for (final e in _config.entries) {
      if (e.key.startsWith(prefix)) {
        map[e.key.substring(prefix.length).toUpperCase()] =
            _boolFromValue(e.value, fallback: false);
      }
    }

    // 2) From system environment variables
    Platform.environment.forEach((key, value) {
      if (key.startsWith(prefix)) {
        final featureKey = key.substring(prefix.length).toUpperCase();
        map[featureKey] =
            _boolFromValue(value, fallback: map[featureKey] ?? false);
      }
    });

    // 3) From dart-defines "aggregate string" (compat with existing approach)
    const definesString =
        String.fromEnvironment('dart.defines', defaultValue: '');
    if (definesString.isNotEmpty) {
      final pairs = definesString.split(',');
      for (final pair in pairs) {
        final parts = pair.split('=');
        if (parts.length == 2 && parts[0].trim().isNotEmpty) {
          final k = parts[0].trim();
          final v = parts[1].trim();
          if (k.startsWith(prefix)) {
            final featureKey = k.substring(prefix.length).toUpperCase();
            map[featureKey] =
                _boolFromValue(v, fallback: map[featureKey] ?? false);
          }
        } else if (parts.length == 1 && parts[0].trim().isNotEmpty) {
          final k = parts[0].trim();
          if (k.startsWith(prefix)) {
            final featureKey = k.substring(prefix.length).toUpperCase();
            map[featureKey] = true;
          }
        }
      }
    }

    return map;
  }

  static bool _boolFromValue(String? v, {required bool fallback}) {
    if (v == null) return fallback;
    final lowerV = v.toLowerCase();
    if (['true', '1', 'yes', 'on'].contains(lowerV)) return true;
    if (['false', '0', 'no', 'off'].contains(lowerV)) return false;
    return fallback;
  }
}

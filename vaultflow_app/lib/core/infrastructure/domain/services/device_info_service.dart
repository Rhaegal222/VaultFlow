import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:uuid/uuid.dart';

/// Service to get device information
class DeviceInfoService {
  static const _deviceIdKey = 'device_unique_id';

  final DeviceInfoPlugin _deviceInfo = DeviceInfoPlugin();
  final FlutterSecureStorage _secureStorage;

  DeviceInfoService({FlutterSecureStorage? secureStorage})
      : _secureStorage = secureStorage ?? const FlutterSecureStorage();

  /// Get or generate a unique persistent device ID
  Future<String> getDeviceId() async {
    try {
      final existingId = await _secureStorage.read(key: _deviceIdKey);
      if (existingId != null && existingId.isNotEmpty) {
        return existingId;
      }

      final newId = const Uuid().v4();
      await _secureStorage.write(key: _deviceIdKey, value: newId);
      return newId;
    } catch (e) {
      debugPrint('Error getting device ID: $e');
      // Fallback to a temporary ID
      return const Uuid().v4();
    }
  }

  /// Get the current platform (android/ios/web)
  String get platform {
    if (kIsWeb) return 'web';
    if (Platform.isAndroid) return 'android';
    if (Platform.isIOS) return 'ios';
    return 'unknown';
  }

  /// Get a human-readable device name for authentication
  Future<String> getDeviceName() async {
    try {
      if (kIsWeb) {
        final webInfo = await _deviceInfo.webBrowserInfo;
        return '${webInfo.browserName} ${webInfo.platform}';
      } else if (Platform.isAndroid) {
        final androidInfo = await _deviceInfo.androidInfo;
        return '${androidInfo.brand} ${androidInfo.model}';
      } else if (Platform.isIOS) {
        final iosInfo = await _deviceInfo.iosInfo;
        return '${iosInfo.name} (${iosInfo.model})';
      } else if (Platform.isMacOS) {
        final macInfo = await _deviceInfo.macOsInfo;
        return '${macInfo.computerName} (macOS)';
      } else if (Platform.isWindows) {
        final windowsInfo = await _deviceInfo.windowsInfo;
        return '${windowsInfo.computerName} (Windows)';
      } else if (Platform.isLinux) {
        final linuxInfo = await _deviceInfo.linuxInfo;
        return '${linuxInfo.name} (${linuxInfo.prettyName})';
      }
      return 'Unknown Device';
    } catch (e) {
      debugPrint('Error getting device info: $e');
      return 'Mobile App';
    }
  }

  /// Get detailed device info for backend
  Future<Map<String, dynamic>> getDeviceInfo() async {
    try {
      if (Platform.isAndroid) {
        final info = await _deviceInfo.androidInfo;
        return {
          'brand': info.brand,
          'model': info.model,
          'manufacturer': info.manufacturer,
          'os_version': info.version.release,
          'sdk_int': info.version.sdkInt,
          'is_physical_device': info.isPhysicalDevice,
        };
      } else if (Platform.isIOS) {
        final info = await _deviceInfo.iosInfo;
        return {
          'name': info.name,
          'model': info.model,
          'system_name': info.systemName,
          'system_version': info.systemVersion,
          'is_physical_device': info.isPhysicalDevice,
        };
      }
    } catch (e) {
      debugPrint('Error getting device info: $e');
    }
    return {};
  }

  /// Get app version
  Future<String> getAppVersion() async {
    final packageInfo = await PackageInfo.fromPlatform();
    return packageInfo.version;
  }

  /// Get build number
  Future<String> getBuildNumber() async {
    final packageInfo = await PackageInfo.fromPlatform();
    return packageInfo.buildNumber;
  }

  /// Get device brand
  Future<String?> getBrand() async {
    try {
      if (Platform.isAndroid) {
        final info = await _deviceInfo.androidInfo;
        return info.brand;
      } else if (Platform.isIOS) {
        return 'Apple';
      }
    } catch (e) {
      debugPrint('Error getting brand: $e');
    }
    return null;
  }

  /// Get device model
  Future<String?> getModel() async {
    try {
      if (Platform.isAndroid) {
        final info = await _deviceInfo.androidInfo;
        return info.model;
      } else if (Platform.isIOS) {
        final info = await _deviceInfo.iosInfo;
        return info.model;
      }
    } catch (e) {
      debugPrint('Error getting model: $e');
    }
    return null;
  }

  /// Get OS version
  Future<String?> getOsVersion() async {
    try {
      if (Platform.isAndroid) {
        final info = await _deviceInfo.androidInfo;
        return info.version.release;
      } else if (Platform.isIOS) {
        final info = await _deviceInfo.iosInfo;
        return info.systemVersion;
      }
    } catch (e) {
      debugPrint('Error getting os version: $e');
    }
    return null;
  }
}

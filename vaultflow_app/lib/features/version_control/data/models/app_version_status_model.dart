import 'package:vaultflow_app/features/version_control/domain/entities/app_version_status.dart';

class AppVersionStatusModel extends AppVersionStatus {
  const AppVersionStatusModel({
    required super.updateAvailable,
    required super.forceUpdate,
    super.latestVersion,
    super.storeUrl,
    super.message,
  });

  factory AppVersionStatusModel.fromJson(Map<String, dynamic> json) {
    return AppVersionStatusModel(
      updateAvailable: json['update_available'] as bool? ?? false,
      forceUpdate: json['force_update'] as bool? ?? false,
      latestVersion: json['latest_version'] as String?,
      storeUrl: json['store_url'] as String?,
      message: json['message'] as String?,
    );
  }
}


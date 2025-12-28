import 'package:equatable/equatable.dart';

class AppVersionStatus extends Equatable {
  final bool updateAvailable;
  final bool forceUpdate;
  final String? latestVersion;
  final String? storeUrl;
  final String? message;

  const AppVersionStatus({
    required this.updateAvailable,
    required this.forceUpdate,
    this.latestVersion,
    this.storeUrl,
    this.message,
  });

  @override
  List<Object?> get props => [
        updateAvailable,
        forceUpdate,
        latestVersion,
        storeUrl,
        message,
      ];
}

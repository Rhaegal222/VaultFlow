import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/version_control/domain/entities/app_version_status.dart';

/// Simple cubit to store version status globally
class VersionControlCubit extends Cubit<AppVersionStatus?> {
  VersionControlCubit() : super(null);

  void setVersionStatus(AppVersionStatus? status) {
    emit(status);
  }

  bool get updateAvailable => state?.updateAvailable ?? false;
  String? get storeUrl => state?.storeUrl;
  String? get message => state?.message;
}


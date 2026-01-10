import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issue_report_state.dart';

/// Cubit for managing issue report form
class IssueReportCubit extends Cubit<IssueReportState> {
  final SupportRepository _repository;

  IssueReportCubit({required SupportRepository repository})
      : _repository = repository,
        super(const IssueReportForm());

  void updateTitle(String title) {
    if (state is IssueReportForm) {
      emit((state as IssueReportForm).copyWith(title: title));
    }
  }

  void updateDescription(String description) {
    if (state is IssueReportForm) {
      emit((state as IssueReportForm).copyWith(description: description));
    }
  }

  void updateCategory(IssueCategory? category) {
    if (state is IssueReportForm) {
      emit((state as IssueReportForm).copyWith(
        category: category,
        clearCategory: category == null,
      ));
    }
  }

  Future<void> submit() async {
    if (state is! IssueReportForm) return;

    final formState = state as IssueReportForm;
    if (!formState.isValid) {
      emit(formState.copyWith(error: 'Compila tutti i campi obbligatori'));
      return;
    }

    emit(formState.copyWith(isSubmitting: true, error: null));

    // Gather device info
    final deviceInfo = await _getDeviceInfo();

    final issue = Issue(
      title: formState.title.trim(),
      description: formState.description.trim(),
      category: formState.category!,
      deviceInfo: deviceInfo,
    );

    final result = await _repository.createIssue(issue);

    result.fold(
      (failure) => emit(IssueReportError(failure.message)),
      (createdIssue) => emit(IssueReportSuccess(createdIssue)),
    );
  }

  Future<Map<String, dynamic>> _getDeviceInfo() async {
    final deviceInfoPlugin = DeviceInfoPlugin();
    final Map<String, dynamic> info = {};

    // App version info from AppConfig
    info['app_version'] = AppConfig.appVersion;
    info['build_number'] = AppConfig.buildNumber;

    try {
      if (Platform.isAndroid) {
        final androidInfo = await deviceInfoPlugin.androidInfo;
        info['platform'] = 'Android';
        info['version'] = androidInfo.version.release;
        info['sdk'] = androidInfo.version.sdkInt;
        info['manufacturer'] = androidInfo.manufacturer;
        info['model'] = androidInfo.model;
      } else if (Platform.isIOS) {
        final iosInfo = await deviceInfoPlugin.iosInfo;
        info['platform'] = 'iOS';
        info['version'] = iosInfo.systemVersion;
        info['model'] = iosInfo.model;
        info['name'] = iosInfo.name;
      }
    } catch (e) {
      info['error'] = 'Unable to get device info';
    }

    return info;
  }

  void reset() {
    emit(const IssueReportForm());
  }
}


import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/bootstrap/bootstrap.dart';
import 'package:vaultflow_app/app/presentation/pages/loading_page.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/theme/theme.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/version_control/domain/entities/app_version_status.dart';
import 'package:vaultflow_app/features/version_control/domain/usecases/check_app_version_use_case.dart';
import 'package:vaultflow_app/features/version_control/domain/usecases/update_app_version_use_case.dart';
import 'package:vaultflow_app/features/version_control/presentation/cubit/version_control_cubit.dart';
import 'dart:io';
import 'package:url_launcher/url_launcher.dart';

class BootstrapWrapper extends StatefulWidget {
  const BootstrapWrapper({super.key});

  @override
  State<BootstrapWrapper> createState() => _BootstrapWrapperState();
}

class _BootstrapWrapperState extends State<BootstrapWrapper> {
  Widget? _app;
  Object? _error;
  AppVersionStatus? _versionStatus;

  @override
  void initState() {
    super.initState();
    _bootstrap();
  }

  Future<void> _bootstrap() async {
    try {
      // Run the bootstrap process
      final app = await Bootstrap.run();

      // Check App Version
      // We do this after Bootstrap.run() because DI is initialized there
      final checkVersionUseCase = GetIt.I<CheckAppVersionUseCase>();

      // Use AppConfig version (supports YAML overrides for testing)
      final currentVersion = AppConfig.appVersion;
      final platform = Platform.isAndroid ? 'android' : 'ios';

      final result = await checkVersionUseCase(
          CheckAppVersionParams(version: currentVersion));

      result.fold(
        (failure) {
          // Log error but continue app execution
          debugPrint('Version check failed: ${failure.message}');
        },
        (status) {
          _versionStatus = status;
          // Store in global cubit for dashboard access
          GetIt.I<VersionControlCubit>().setVersionStatus(status);
        },
      );

      // Notify backend about current version
      // This is distinct from check, as it triggers backend-side logic if we are newer
      try {
        final updateVersionUseCase = GetIt.I<UpdateAppVersionUseCase>();

        await updateVersionUseCase(UpdateAppVersionParams(
          version: currentVersion,
          platform: platform,
        ));
      } catch (e) {
        // Non-blocking error logging
        debugPrint('Failed to report app version to backend: $e');
      }

      if (mounted) {
        setState(() {
          _app = app;
        });

        // Show update dialog if needed (non-blocking)
        if (_versionStatus != null &&
            (_versionStatus!.updateAvailable || _versionStatus!.forceUpdate)) {
          // Use a post-frame callback to show dialog after first frame
          WidgetsBinding.instance.addPostFrameCallback((_) {
            _showUpdateDialog(_versionStatus!);
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    // 1. Handle Critical Error (Bootstrap failed)
    if (_error != null) {
      return MaterialApp(
        home: Scaffold(
          body: Center(
            child: Text('Fatal Error: $_error'),
          ),
        ),
      );
    }

    // 3. Show App (if ready)
    if (_app != null) {
      return _app!;
    }

    // 4. Loading State
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      theme: buildLightTheme(),
      darkTheme: buildDarkTheme(),
      themeMode: ThemeMode.system,
      home: const LoadingPage(),
    );
  }

  Future<void> _showUpdateDialog(AppVersionStatus status) async {
    // 1. Get the correct context from the Navigator (inside MaterialApp)
    final navContext = NavigationService.navigatorKey.currentContext;
    if (navContext == null) return;

    // 2. Use the l10n extension on the valid context
    final l10n = navContext.l10n;

    // 3. Show dialog using the navigator context
    await ControlDialog.show(
      context: navContext,
      title: l10n.common_update_available_title,
      titleIcon: Icons.system_update,
      child: Text(status.message ?? l10n.common_update_available_message),
      actions: [
        DialogAction(
          label: l10n.common_update_later,
          onPressed: () {}, // Just close
        ),
        DialogAction(
          label: l10n.common_update_now,
          isPrimary: true,
          onPressed: () {
            if (status.storeUrl != null) {
              _launchStoreUrl(status.storeUrl!);
            }
          },
        ),
      ],
    );
  }

  Future<void> _launchStoreUrl(String url) async {
    String finalUrl = url;

    // On iOS, we can often jump directly to the store app using the itms-apps scheme
    if (Platform.isIOS && finalUrl.contains('apps.apple.com')) {
      finalUrl = finalUrl.replaceFirst('https://', 'itms-apps://');
    }

    final uri = Uri.parse(finalUrl);
    try {
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      } else if (finalUrl != url) {
        // Fallback to original URL if itms-apps failed
        final originalUri = Uri.parse(url);
        if (await canLaunchUrl(originalUri)) {
          await launchUrl(originalUri, mode: LaunchMode.externalApplication);
        }
      }
    } catch (e) {
      debugPrint('Error launching store URL: $e');
    }
  }
}


import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow/app/app_config.dart';
import 'package:vaultflow/app/bootstrap.dart';
import 'package:vaultflow/app/pages/loading_page.dart';
import 'package:vaultflow/app/routing/navigation/navigation_service.dart';
import 'package:vaultflow/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow/common/widgets/theme/theme.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';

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


  @override
  void initState() {
    super.initState();
    _bootstrap();
  }

  Future<void> _bootstrap() async {
    try {
      // Run the bootstrap process
      final app = await Bootstrap.run();

      if (mounted) {
        setState(() {
          _app = app;
        });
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


}

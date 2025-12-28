import 'package:flutter/material.dart';
import 'package:vaultflow/app/app_config.dart';
import 'package:vaultflow/app/bootstrap_wrapper.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await AppConfig.initialize();
  runApp(const BootstrapWrapper());
}

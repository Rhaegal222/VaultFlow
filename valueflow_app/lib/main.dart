import 'package:flutter/material.dart';
import 'package:kmsmobile/app/config/app_config.dart';
import 'package:kmsmobile/app/bootstrap/bootstrap_wrapper.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await AppConfig.initialize();
  runApp(const BootstrapWrapper());
}

import 'package:flutter/material.dart';
import 'package:vaultflow/app/bootstrap.dart';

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

    // 2. Show App if ready
    if (_app != null) {
      return _app!;
    }

    // 3. Show Loading
    return const MaterialApp(
      home: Scaffold(
        body: Center(
          child: CircularProgressIndicator(),
        ),
      ),
    );
  }
}

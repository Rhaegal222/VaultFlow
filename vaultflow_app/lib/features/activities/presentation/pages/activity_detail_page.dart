import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class ActivityDetailPage extends StatelessWidget {
  const ActivityDetailPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.activities_detailTitle)),
      body: Center(child: Text(context.l10n.activities_detailPlaceholder)),
    );
  }
}


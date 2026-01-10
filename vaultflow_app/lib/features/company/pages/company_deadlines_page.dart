// lib/features/company/pages/company_deadlines_page.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CompanyDeadlinesPage extends StatelessWidget {
  const CompanyDeadlinesPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.company_deadlines_title)),
      body: Center(child: Text(l10n.company_deadlines_body)),
    );
  }
}


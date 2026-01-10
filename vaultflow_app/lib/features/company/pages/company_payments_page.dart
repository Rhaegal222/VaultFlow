// lib/features/company/pages/company_payments_page.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CompanyPaymentsPage extends StatelessWidget {
  const CompanyPaymentsPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.company_payments_title)),
      body: Center(child: Text(l10n.company_payments_body)),
    );
  }
}


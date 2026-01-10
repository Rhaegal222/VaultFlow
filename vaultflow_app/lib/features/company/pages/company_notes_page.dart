// lib/features/company/pages/company_notes_page.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CompanyNotesPage extends StatelessWidget {
  const CompanyNotesPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.company_notes_title)),
      body: Center(child: Text(l10n.company_notes_body)),
    );
  }
}


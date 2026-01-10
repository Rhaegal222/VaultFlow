import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issues_list_cubit.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issues_list_view.dart';

/// Page showing all issues (for developers/admins)
class ManageIssuesPage extends StatelessWidget {
  const ManageIssuesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => IssuesListCubit(
        repository: GetIt.I<SupportRepository>(),
      )..setScope('all'),
      child: Builder(
        builder: (context) => IssuesListView(
          title: context.l10n.support_issuesTitleManage,
        ),
      ),
    );
  }
}


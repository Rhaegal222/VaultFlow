import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issues_list_cubit.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issues_list_view.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Page showing user's own issues
class MyIssuesPage extends StatelessWidget {
  const MyIssuesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => IssuesListCubit(
        repository: GetIt.I<SupportRepository>(),
      )..setScope('mine'),
      child: Builder(
        builder: (context) {
          return IssuesListView(
            title: context.l10n.support_issuesTitleMy,
            actionButtons: [
              IconButtonSpec(
                icon: PhosphorIcons.plus(PhosphorIconsStyle.light),
                onPressed: () {
                  NavigationService.I
                      .pushSafe(Routes.profileSupportSupportReport);
                },
                tooltip: context.l10n.support_issuesNewTooltip,
              ),
            ],
          );
        },
      ),
    );
  }
}


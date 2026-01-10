import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/controls/display/filter_icon.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issues_list_cubit.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issues_list_state.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issue_card.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issues_filter_sheet.dart';

class IssuesListView extends StatefulWidget {
  final String title;
  final List<IconButtonSpec> actionButtons;

  const IssuesListView({
    super.key,
    required this.title,
    this.actionButtons = const [],
  });

  @override
  State<IssuesListView> createState() => _IssuesListViewState();
}

class _IssuesListViewState extends State<IssuesListView> {
  final ScrollController _scrollController = ScrollController();

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  bool _hasActiveFilters(IssuesListState state) {
    return state.filterStatus != null ||
        state.filterCategory != null ||
        (state.filterSearch != null && state.filterSearch!.isNotEmpty);
  }

  Future<void> _showFiltersSheet() async {
    final cubit = context.read<IssuesListCubit>();
    final state = cubit.state;

    await IssuesFilterSheet.show(
      context: context,
      hasActiveFilters: _hasActiveFilters(state),
      selectedStatus: state.filterStatus,
      selectedCategory: state.filterCategory,
      searchQuery: state.filterSearch,
      sort: state.filterSort,
      onStatusChanged: cubit.setFilterStatus,
      onCategoryChanged: cubit.setFilterCategory,
      onSearchChanged: cubit.setFilterSearch,
      onSortChanged: cubit.setFilterSort,
      onReset: cubit.clearFilters,
    );
  }

  Widget _buildGroupedList(IssuesListState state) {
    final groups = _groupByDate(state.issues);

    final sections = ControlSection.buildSections(
      titleHeader: '',
      groups: groups,
      itemBuilder: (context, issue) => IssueCard(
        issue: issue,
        onTap: () {
          // TODO: Navigate to issue detail
        },
      ),
      showGroupCount: true,
      hideEmptyGroups: true,
    );

    if (sections.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Text(context.l10n.support_issuesEmpty),
        ),
      );
    }

    return ListView.builder(
      controller: _scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: sections.length + (state.isLoadingMore ? 1 : 0),
      itemBuilder: (context, index) {
        if (index >= sections.length) {
          return const Padding(
            padding: EdgeInsets.all(16.0),
            child: Center(child: CircularProgressIndicator()),
          );
        }
        return sections[index];
      },
    );
  }

  Map<String, List<Issue>> _groupByDate(List<Issue> issues) {
    final Map<String, List<Issue>> groups = {};

    for (final issue in issues) {
      final key = _formatMonthYear(issue.createdAt ?? DateTime.now());
      groups.putIfAbsent(key, () => []).add(issue);
    }

    return groups;
  }

  String _formatMonthYear(DateTime date) {
    final months = [
      'Gennaio',
      'Febbraio',
      'Marzo',
      'Aprile',
      'Maggio',
      'Giugno',
      'Luglio',
      'Agosto',
      'Settembre',
      'Ottobre',
      'Novembre',
      'Dicembre'
    ];
    return '${months[date.month - 1]} ${date.year}';
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<IssuesListCubit, IssuesListState>(
      builder: (context, state) {
        return PageScaffold(
          title: widget.title,
          scrollController: _scrollController,
          showArrowUp: true,
          actions: [
            IconButtonSpec(
              icon: FilterIcon.get(_hasActiveFilters(state)),
              onPressed: _showFiltersSheet,
              tooltip: context.l10n.support_filterByStatus,
            ),
            ...widget.actionButtons,
          ],
          errorListener: (scaffold) {
            return BlocListener<IssuesListCubit, IssuesListState>(
              listenWhen: (previous, current) =>
                  current.errorMessage != null &&
                  current.errorMessage != previous.errorMessage,
              listener: (context, state) {
                if (state.errorMessage != null) {
                  ControlDialog.showError(
                    context,
                    message: state.errorMessage!,
                  );
                }
              },
              child: scaffold,
            );
          },
          onRefresh: () async {
            context.read<IssuesListCubit>().refresh();
          },
          onLoadNextPage: () {
            context.read<IssuesListCubit>().loadMoreIssues();
          },
          body: state.isLoading && state.issues.isEmpty
              ? const Center(child: CircularProgressIndicator())
              : _buildGroupedList(state),
        );
      },
    );
  }
}


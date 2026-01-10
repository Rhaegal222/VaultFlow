import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/display/avatar_group_control.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class FullScreenTaskDetailControl extends UiControl {
  final String title;
  final String time;
  final String periodicity;
  final String deadlineStatus;
  final String projectTag;
  final String priority;
  final List<String> assigneeAvatarUrls;
  final String description;

  const FullScreenTaskDetailControl({
    super.key,
    required this.title,
    required this.time,
    required this.periodicity,
    required this.deadlineStatus,
    required this.projectTag,
    required this.priority,
    required this.assigneeAvatarUrls,
    required this.description,
    super.isEnabled,
  }) : super(
            wrapWithDecorator:
                false); // Full screen usually handles its own layout/decoration

  @override
  Widget buildCore(BuildContext context) {
    return Scaffold(
      backgroundColor: Theme.of(context).colorScheme.surface,
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.close),
          onPressed: () {}, // Should be handled by navigation
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.more_horiz),
            onPressed: () {},
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Chip(
                  label: Text(projectTag),
                  backgroundColor:
                      Theme.of(context).colorScheme.primaryContainer,
                  labelStyle: TextStyle(
                    color: Theme.of(context).colorScheme.onPrimaryContainer,
                  ),
                ),
                const SizedBox(width: 8),
                Chip(
                  label: Text(priority),
                  backgroundColor: Theme.of(context).colorScheme.errorContainer,
                  labelStyle: TextStyle(
                    color: Theme.of(context).colorScheme.onErrorContainer,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 24),
            Text(
              title,
              style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Icon(PhosphorIcons.clock(PhosphorIconsStyle.light), size: 20),
                const SizedBox(width: 8),
                Text(time),
                const SizedBox(width: 16),
                Icon(PhosphorIcons.calendar(PhosphorIconsStyle.light),
                    size: 20),
                const SizedBox(width: 8),
                Text(periodicity),
              ],
            ),
            const SizedBox(height: 32),
            Text(
              'Assignees',
              style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
            const SizedBox(height: 12),
            AvatarGroupControl(
              avatarUrls: assigneeAvatarUrls,
              maxVisible: 5,
              avatarSize: 40,
            ),
            const SizedBox(height: 32),
            Text(
              'Description',
              style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
            const SizedBox(height: 12),
            Text(
              description,
              style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                    height: 1.5,
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
            ),
          ],
        ),
      ),
    );
  }
}

class HeaderControl extends UiControl {
  final String greeting;
  final String userName;
  final String avatarUrl;

  const HeaderControl({
    super.key,
    required this.greeting,
    required this.userName,
    required this.avatarUrl,
    super.isEnabled,
  }) : super(wrapWithDecorator: false);

  @override
  Widget buildCore(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(24),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                greeting,
                style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                    ),
              ),
              Text(
                userName,
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                      fontWeight: FontWeight.bold,
                    ),
              ),
            ],
          ),
          CircleAvatar(
            radius: 24,
            backgroundImage: NetworkImage(avatarUrl),
          ),
        ],
      ),
    );
  }
}


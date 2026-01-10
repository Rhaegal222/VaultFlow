// lib/features/debug/presentation/debug_ui/pages/debug_ui_inputs_page.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_inputs_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_inputs_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/widgets/class_label_widget.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:get_it/get_it.dart';

class DebugUiInputsPage extends StatelessWidget {
  const DebugUiInputsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DebugUiInputsCubit>(
      create: (_) => GetIt.I<DebugUiInputsCubit>(),
      child: const _DebugUiInputsView(),
    );
  }
}

class _DebugUiInputsView extends StatefulWidget {
  const _DebugUiInputsView();

  @override
  State<_DebugUiInputsView> createState() => _DebugUiInputsViewState();
}

class _DebugUiInputsViewState extends State<_DebugUiInputsView> {
  late final TextEditingController _textController;
  late final TextEditingController _passwordController;
  late final TextEditingController _disabledController;
  late final TextEditingController _textareaController;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Initialize controllers with localized text
    _textController =
        TextEditingController(text: context.l10n.debug_inputs_initialText);
    _passwordController = TextEditingController();
    _disabledController =
        TextEditingController(text: context.l10n.debug_inputs_notEditable);
    _textareaController = TextEditingController(
      text: context.l10n.debug_inputs_textareaExample.replaceAll('\\n', '\n'),
    );
  }

  @override
  void dispose() {
    _textController.dispose();
    _passwordController.dispose();
    _disabledController.dispose();
    _textareaController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final campiBaseSection = ControlSection.children(
      title: context.l10n.debug_inputs_sectionBase,
      itemSpacing: 12,
      children: [
        ClassLabelWidget(
          className: 'TextControl',
          child: TextControl(
            label: context.l10n.debug_inputs_labelUsername,
            controller: _textController,
            prefixIcon: Icon(PhosphorIcons.user(PhosphorIconsStyle.light)),
            color:
                FeatureColors.colorForKey('ui.inputs.username', group: 'teal'),
            placeholder: context.l10n.debug_inputs_placeholderUsername,
          ),
        ),
        ClassLabelWidget(
          className: 'PasswordControl',
          child: PasswordControl(
            label: context.l10n.debug_inputs_labelPassword,
            controller: _passwordController,
            prefixIcon: Icon(PhosphorIcons.lock(PhosphorIconsStyle.light)),
            color:
                FeatureColors.colorForKey('ui.inputs.password', group: 'green'),
          ),
        ),
        ClassLabelWidget(
          className: 'TextControl (Disabled)',
          child: TextControl(
            label: context.l10n.debug_inputs_labelDisabled,
            controller: _disabledController,
            prefixIcon: Icon(PhosphorIcons.eyeSlash(PhosphorIconsStyle.light)),
            color: Colors.grey,
            isEnabled: false,
          ),
        ),
      ],
    );

    final textareaSection = ControlSection.children(
      title: context.l10n.debug_inputs_sectionTextarea,
      itemSpacing: 12,
      children: [
        ClassLabelWidget(
          className: 'TextControl (Textarea)',
          child: TextControl(
            label: context.l10n.debug_inputs_labelTextarea,
            controller: _textareaController,
            isTextarea: true,
            minLines: 4,
            placeholder: context.l10n.debug_inputs_placeholderTextarea,
            color: FeatureColors.colorForKey('ui.inputs.textarea',
                group: 'lightBlue'),
          ),
        ),
      ],
    );

    final allegatiSection = BlocBuilder<DebugUiInputsCubit, DebugUiInputsState>(
      builder: (context, state) {
        return ControlSection.children(
          title: context.l10n.debug_inputs_sectionAttachments,
          children: [
            ClassLabelWidget(
              className: 'FileControl',
              child: FileControl(
                label: context.l10n.debug_inputs_labelAttachments,
                icon: Icons.attach_file,
                color: FeatureColors.colorForKey('ui.inputs.attachments',
                    group: 'amber'),
                files: state.files,
                allowedExtensions: const [
                  'pdf',
                  'jpg',
                  'jpeg',
                  'png',
                  'doc',
                  'docx',
                ],
                maxFileSizeMB: 20,
                onChanged: (updated) =>
                    context.read<DebugUiInputsCubit>().updateFiles(updated),
              ),
            ),
          ],
        );
      },
    );

    return PageScaffold(
      title: context.l10n.debug_inputs_title,
      showBackButton: true,
      body: TiledPageBody(
        groups: [
          [campiBaseSection],
          [textareaSection],
          [allegatiSection],
        ],
      ),
    );
  }
}


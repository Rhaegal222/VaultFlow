import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow_app/app/constants/app_permissions.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/message_dialog_body.dart';
import 'package:vaultflow_app/common/widgets/feedback/page_banner_widget.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_state.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';

class ProfileMenuPage extends StatelessWidget {
  const ProfileMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    return SmartMenuScaffold(
      title: null,
      collapseHeaderOnScroll: true,
      header: [
        [
          BlocBuilder<UserProfileCubit, UserProfileState>(
            builder: (context, state) {
              final firstName = state is UserProfileLoaded
                  ? state.user.dipendente?.firstName ?? ''
                  : '';
              final lastName = state is UserProfileLoaded
                  ? state.user.dipendente?.lastName ?? ''
                  : '';
              final name = firstName.isNotEmpty || lastName.isNotEmpty
                  ? '$firstName $lastName'.trim()
                  : context.l10n.profile_userName_fallback;
              final email = state is UserProfileLoaded
                  ? state.user.email
                  : context.l10n.profile_email_fallback;
              return PageBannerWidget.profile(
                userName: name,
                userEmail: email,
                avatarPath:
                    null, // TODO: implement avatar path from user profile
              );
            },
          ),
        ]
      ],
      errorListener: (scaffold) {
        return MultiBlocListener(
          listeners: [
            BlocListener<UserProfileCubit, UserProfileState>(
              listenWhen: (previous, current) =>
                  current is UserProfileError &&
                  (previous is! UserProfileError ||
                      previous.message != current.message),
              listener: (context, state) {
                if (state is UserProfileError) {
                  ControlDialog.showError(
                    context,
                    message: state.message,
                  );
                }
              },
            ),
            BlocListener<AuthCubit, AuthState>(
              listenWhen: (previous, current) =>
                  current is AuthFailure &&
                  (previous is! AuthFailure ||
                      previous.message != current.message),
              listener: (context, state) {
                if (state is AuthFailure) {
                  ControlDialog.showError(
                    context,
                    message: state.message,
                  );
                }
              },
            ),
          ],
          child: scaffold,
        );
      },
      groups: [
        [
          MenuAction(
            label: context.l10n.profile_menu_permissions,
            subtitle: context.l10n.profile_menu_permissions_sub,
            icon: PhosphorIcons.calendarPlus(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('blue', 1),
            route: Routes.profilePersonalPermissions,
          ),
          MenuAction(
            label: context.l10n.profile_menu_payslips,
            subtitle: context.l10n.profile_menu_payslips_sub,
            icon: PhosphorIcons.file(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('green', 1),
            onTap: () {
              // TODO: implement payslips route
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text(context.l10n.dashboard_comingSoon)),
              );
            },
            policy: PermissionPolicy(AppPermissions.debug.read),
          ),
        ],
        [
          MenuAction(
            label: context.l10n.profile_menu_customizations,
            subtitle: context.l10n.profile_menu_customizations_sub,
            icon: PhosphorIcons.sliders(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('purple', 1),
            route: Routes.profileCustomizations,
            policy: PermissionPolicy(AppPermissions.debug.read),
          ),
          MenuAction(
            label: context.l10n.profile_menu_support,
            subtitle: context.l10n.profile_menu_support_sub,
            icon: PhosphorIcons.question(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('teal', 1),
            route: Routes.profileSupport,
          ),
        ],
        [
          MenuAction(
            label: context.l10n.profile_menu_logout,
            subtitle: context.l10n.profile_menu_logout_sub,
            icon: PhosphorIcons.signOut(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('red', 1),
            onTap: () => _handleLogout(context),
          ),
        ]
      ],
    );
  }

  Future<void> _handleLogout(BuildContext context) async {
    final authCubit = context.read<AuthCubit>();
    final timestampCubitState = context.read<TimestampCubit>().state;

    // Check if there is an active timestamp directly from common state
    final isActive = timestampCubitState is TimestampLoaded
        ? timestampCubitState.state.isActive
        : false;

    final message = isActive
        ? '${context.l10n.profile_logout_dialog_message}\n\n${context.l10n.profile_logout_dialog_warning_active_timestamp}'
        : context.l10n.profile_logout_dialog_message;

    final confirmed = await ControlDialog.show<bool>(
          context: context,
          title: context.l10n.profile_logout_dialog_title,
          barrierDismissible: false,
          child: MessageDialogBody(
            message: message,
          ),
          actions: [
            DialogAction<bool>(
              label: context.l10n.profile_logout_dialog_cancel,
              result: false,
            ),
            DialogAction<bool>(
              label: context.l10n.profile_logout_dialog_confirm,
              icon: PhosphorIcons.signOut(PhosphorIconsStyle.light),
              isPrimary: true,
              isDestructive: true,
              result: true,
            ),
          ],
        ) ??
        false;

    if (!confirmed) return;

    // Perform logout - the auth state change will trigger automatic redirect via AuthGuard
    await authCubit.logout();
  }
}


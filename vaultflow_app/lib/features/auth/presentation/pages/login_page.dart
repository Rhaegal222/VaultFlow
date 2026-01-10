import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/url_service.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/login_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/login_state.dart';
import 'package:get_it/get_it.dart';

class LoginPage extends StatelessWidget {
  const LoginPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => GetIt.I<LoginCubit>(),
      child: const LoginView(),
    );
  }
}

class LoginView extends StatefulWidget {
  const LoginView({super.key});

  @override
  State<LoginView> createState() => _LoginViewState();
}

class _LoginViewState extends State<LoginView> {
  final _emailCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  final _emailFocus = FocusNode();
  final _passFocus = FocusNode();

  @override
  void initState() {
    super.initState();
    context.read<LoginCubit>().loadLastEmail();
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _passCtrl.dispose();
    _emailFocus.dispose();
    _passFocus.dispose();
    super.dispose();
  }

  Widget _buildLogo(ThemeData theme) {
    final cs = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    return Container(
      width: 120,
      height: 120,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: cs.primary.withValues(alpha: 0.1),
      ),
      padding: const EdgeInsets.all(16),
      child: ClipOval(
        child: Image.asset(
          isDark ? 'assets/logo/logo.png' : 'assets/logo/logo-light.png',
          errorBuilder: (_, __, ___) => Icon(
              PhosphorIcons.timer(PhosphorIconsStyle.light),
              color: cs.primary),
        ),
      ),
    );
  }

  Widget _cardHeader(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    return Column(
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.end,
          children: [
            IconButton(
              icon: Icon(
                PhosphorIcons.info(PhosphorIconsStyle.light),
                color: cs.primary,
                size: 26,
              ),
              onPressed: () {
                GetIt.I<UrlService>().launch(AppConfig.privacyUrl);
              },
              padding: EdgeInsets.zero,
              constraints: const BoxConstraints(),
            ),
          ],
        ),
        const SizedBox(height: 8),
        _buildLogo(theme),
        const SizedBox(height: LayoutConstants.kSectionSpacing),
        Text(
          'Accedi al tuo account per continuare',
          style: tt.bodyMedium?.copyWith(
            color: cs.onSurface.withValues(alpha: 0.7),
          ),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  void _onLoginPressed(LoginCubit cubit) {
    cubit.login(
      _emailCtrl.text.trim(),
      _passCtrl.text,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      body: BlocConsumer<LoginCubit, LoginState>(
        listenWhen: (previous, current) =>
            current is LoginFailure ||
            current is Login2FARequired ||
            current is LoginEmailLoaded,
        listener: (context, state) {
          if (state is LoginFailure) {
            ControlDialog.showError(
              context,
              message: state.message.isNotEmpty
                  ? state.message
                  : context.l10n.core_unexpected_error,
            );
          } else if (state is Login2FARequired) {
            // Pass tempToken via GoRouter's extra parameter
            context.go(Routes.loginTwoFactorVerify, extra: state.tempToken);
          } else if (state is LoginEmailLoaded) {
            _emailCtrl.text = state.email;
          }
        },
        builder: (context, state) {
          final cubit = context.read<LoginCubit>();
          final isLoading = state is LoginLoading;

          final form = AutofillGroup(
            child: Column(
              children: [
                TextControl(
                  prefixIcon:
                      Icon(PhosphorIcons.envelope(PhosphorIconsStyle.light)),
                  color: cs.primary,
                  label: 'E-mail',
                  controller: _emailCtrl,
                  focusNode: _emailFocus,
                  placeholder: 'Inserisci e-mail',
                  isEnabled: !isLoading,
                  keyboardType: TextInputType.emailAddress,
                  textInputAction: TextInputAction.next,
                  autofillHints: const [
                    AutofillHints.username,
                    AutofillHints.email,
                  ],
                ),
                const SizedBox(height: LayoutConstants.kGroupSpacing),
                PasswordControl(
                  prefixIcon:
                      Icon(PhosphorIcons.lockKey(PhosphorIconsStyle.light)),
                  color: cs.primary,
                  label: 'Password',
                  controller: _passCtrl,
                  focusNode: _passFocus,
                  isEnabled: !isLoading,
                  autofillHints: const [AutofillHints.password],
                ),
              ],
            ),
          );

          final actions = Column(
            children: [
              ControlButton(
                label: 'Accedi',
                isEnabled: !isLoading,
                isLoading: isLoading,
                onPressed: () => _onLoginPressed(cubit),
              ),
              const SizedBox(height: LayoutConstants.kTileSpacing),
              ControlButton(
                label: 'Hai dimenticato la password?',
                variant: ButtonVariant.link,
                onPressed: () =>
                    NavigationService.I.goSafe(Routes.loginForgotPassword),
              ),
            ],
          );

          final card = Container(
            padding: const EdgeInsets.all(LayoutConstants.kSectionSpacing),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                _cardHeader(context),
                const SizedBox(height: LayoutConstants.kGroupSpacing),
                form,
                const SizedBox(height: LayoutConstants.kGroupSpacing),
                actions,
              ],
            ),
          ).applyCurrentDecorator(context);

          return LayoutBuilder(
            builder: (context, constraints) {
              return SingleChildScrollView(
                physics: const BouncingScrollPhysics(),
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    minHeight: constraints.maxHeight,
                  ),
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: LayoutConstants.kPageHorizontalPadding,
                        vertical: LayoutConstants.kBottomSpacing,
                      ),
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(
                          maxWidth: LayoutConstants.kMaxContentWidth,
                        ),
                        child: card,
                      ),
                    ),
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}


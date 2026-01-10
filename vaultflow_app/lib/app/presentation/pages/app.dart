import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/presentation/widgets/app_theme_builder.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_notifier.dart';
import 'package:vaultflow_app/core/fonts/font_cubit.dart';
import 'package:vaultflow_app/core/monitoring/app_observer.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/app_shell_user_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_cubit.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';

import 'package:provider/provider.dart';
import 'package:vaultflow_app/features/timestamp/presentation/notifiers/button_style_notifier.dart';
import 'package:vaultflow_app/l10n/app_localizations.dart';
import 'package:vaultflow_app/core/localization/locale_cubit.dart';
import 'package:vaultflow_app/core/localization/locale_state.dart';
import 'package:vaultflow_app/core/localization/locale_resolution.dart';

class App extends StatefulWidget {
  final GoRouter router;

  const App({super.key, required this.router});

  @override
  State<App> createState() => _AppState();
}

class _AppState extends State<App> {
  @override
  void initState() {
    super.initState();
    Intl.defaultLocale = 'it_IT';
  }

  @override
  Widget build(BuildContext context) {
    return MultiBlocProvider(
      providers: [
        // Auth Cubits (app-wide)
        BlocProvider<AuthCubit>(
          create: (_) => GetIt.I<AuthCubit>(),
        ),

        BlocProvider<UserProfileCubit>(
          create: (_) {
            final cubit = GetIt.I<UserProfileCubit>();
            if (cubit.state is! UserProfileLoaded) {
              cubit.loadUserProfile();
            }
            return cubit;
          },
        ),

        // AppShell User Cubit (always keeps user data visible)
        BlocProvider<AppShellUserCubit>(
          create: (context) {
            final userProfileCubit = context.read<UserProfileCubit>();
            return AppShellUserCubit(userProfileCubit);
          },
        ),

        // TimestampModel Cubit (app-wide for dashboard)
        BlocProvider<TimestampCubit>(
          create: (_) => GetIt.I<TimestampCubit>(),
        ),

        // Settings Cubit (app-wide for theme/nav)
        BlocProvider<SettingsCubit>(
          create: (_) => GetIt.I<SettingsCubit>()..loadSettings(),
        ),

        // Locale Cubit (app-wide for localization)
        BlocProvider<LocaleCubit>(
          create: (_) => GetIt.I<LocaleCubit>()..loadLocale(),
        ),

        // Font Cubit (app-wide for font customization)
        BlocProvider<FontCubit>(
          create: (_) => GetIt.I<FontCubit>(),
        ),
      ],
      child: MultiProvider(
        providers: [
          ChangeNotifierProvider<DecoratorNotifier>(
            create: (_) => GetIt.I<DecoratorNotifier>(),
          ),
          ChangeNotifierProvider<ButtonStyleNotifier>(
            create: (_) => GetIt.I<ButtonStyleNotifier>(),
          ),
        ],
        child: AppThemeBuilder(
          builder: (light, dark, mode) => ObserverSubsystemBootstrap(
            child: BlocBuilder<LocaleCubit, LocaleState>(
              builder: (context, localeState) {
                return MaterialApp.router(
                  title: AppConfig.appName,
                  debugShowCheckedModeBanner: false,
                  localizationsDelegates:
                      AppLocalizations.localizationsDelegates,
                  supportedLocales: AppLocalizations.supportedLocales,
                  locale:
                      localeState is LocaleLoaded ? localeState.locale : null,
                  localeResolutionCallback: localeResolutionCallback,
                  theme: light,
                  darkTheme: dark,
                  themeMode: mode,
                  routerConfig: widget.router,
                );
              },
            ),
          ),
        ),
      ),
    );
  }
}


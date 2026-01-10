import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/desktop_authorization_cubit.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:get_it/get_it.dart';

class DesktopAuthorizationQrPage extends StatelessWidget {
  const DesktopAuthorizationQrPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => GetIt.I<DesktopAuthorizationCubit>(),
      child: const DesktopAuthorizationQrView(),
    );
  }
}

class DesktopAuthorizationQrView extends StatefulWidget {
  const DesktopAuthorizationQrView({super.key});

  @override
  State<DesktopAuthorizationQrView> createState() =>
      _DesktopAuthorizationQrViewState();
}

class _DesktopAuthorizationQrViewState
    extends State<DesktopAuthorizationQrView> {
  final MobileScannerController _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
    returnImage: false,
  );

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    final List<Barcode> barcodes = capture.barcodes;
    for (final barcode in barcodes) {
      if (barcode.rawValue != null) {
        context.read<DesktopAuthorizationCubit>().authorize(barcode.rawValue!);
        break;
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    return PageScaffold(
      title: context.l10n.desktopLogin_title,
      showBackButton: true,
      body: BlocConsumer<DesktopAuthorizationCubit, DesktopAuthorizationState>(
        listener: (context, state) {
          if (state is DesktopAuthorizationSuccess) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                  content: Text(context.l10n.desktopAuthorization_success)),
            );
            context.pop();
          } else if (state is DesktopAuthorizationFailure) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                  content: Text(
                      context.l10n.desktopAuthorization_error(state.message))),
            );
          }
        },
        builder: (context, state) {
          final isLoading = state is DesktopAuthorizationLoading;

          // Scanner view with loading overlay
          return Stack(
            children: [
              MobileScanner(
                controller: _controller,
                onDetect: _onDetect,
                errorBuilder: (context, error) {
                  return Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.error_outline,
                          color: Colors.red,
                          size: 32,
                        ),
                        const SizedBox(height: 16),
                        Text(
                          'Errore fotocamera: ${error.errorCode}',
                          style: const TextStyle(color: Colors.red),
                        ),
                      ],
                    ),
                  );
                },
              ),
              // Overlay con istruzioni
              Positioned(
                left: 0,
                right: 0,
                bottom: 0,
                child: Container(
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.bottomCenter,
                      end: Alignment.topCenter,
                      colors: [
                        Colors.black.withValues(alpha: 0.8),
                        Colors.transparent,
                      ],
                    ),
                  ),
                  child: SafeArea(
                    child: Text(
                      context.l10n.desktopLogin_scanInstruction,
                      textAlign: TextAlign.center,
                      style: tt.bodyLarge?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                ),
              ),
              if (isLoading)
                Container(
                  color: Colors.black54,
                  child: const Center(
                    child: CircularProgressIndicator(),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}


import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/desktop_login_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/widgets/qr_detection_overlay.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:get_it/get_it.dart';

class DesktopLoginQrPage extends StatelessWidget {
  const DesktopLoginQrPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => GetIt.I<DesktopLoginCubit>(),
      child: const DesktopLoginQrView(),
    );
  }
}

class DesktopLoginQrView extends StatefulWidget {
  const DesktopLoginQrView({super.key});

  @override
  State<DesktopLoginQrView> createState() => _DesktopLoginQrViewState();
}

class _DesktopLoginQrViewState extends State<DesktopLoginQrView> {
  final MobileScannerController _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
    returnImage: false,
  );
  bool _isDetecting = false;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    final List<Barcode> barcodes = capture.barcodes;
    for (final barcode in barcodes) {
      if (barcode.rawValue != null) {
        setState(() {
          _isDetecting = true;
        });
        context.read<DesktopLoginCubit>().loginWithQrCode(barcode.rawValue!);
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
      body: BlocConsumer<DesktopLoginCubit, DesktopLoginState>(
        listener: (context, state) {
          if (state is DesktopLoginSuccess) {
            context.go(Routes.dashboard);
          } else if (state is DesktopLoginFailure) {
            setState(() {
              _isDetecting = false;
            });
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(content: Text(state.message)),
            );
          }
        },
        builder: (context, state) {
          if (state is DesktopLoginLoading) {
            return Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: 24),
                  Text(
                    context.l10n.desktopLogin_loggingIn,
                    style: tt.titleMedium,
                  ),
                ],
              ),
            );
          }

          // Scanner view with animated overlay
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
              // Animated detection overlay
              QrDetectionOverlay(isDetecting: _isDetecting),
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
            ],
          );
        },
      ),
    );
  }
}


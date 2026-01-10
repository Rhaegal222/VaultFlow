// lib/tools/build_release.dart
// ignore_for_file: avoid_print

import 'dart:io';

void main(List<String> args) async {
  // 1. Parse Arguments
  final cli = _Cli.parse(args);
  if (cli == null) {
    _printUsage();
    exitCode = 64; // usage
    return;
  }

  if (cli.help) {
    _printUsage();
    return;
  }

  // Determine targets
  final buildAndroid = cli.android || (!cli.android && !cli.ios);
  final buildIos = cli.ios || (!cli.android && !cli.ios);

  print('🚀 Starting Release Build Process');
  print(
    '   Targets: ${buildAndroid ? "Android" : ""} ${buildIos ? "iOS" : ""}',
  );
  print('   Dry Run: ${cli.dryRun}');
  print('');

  final stopwatch = Stopwatch()..start();

  try {
    // 2. Flutter Clean
    await _run('flutter', ['clean'], dryRun: cli.dryRun);

    // 3. Flutter Pub Get
    await _run('flutter', ['pub', 'get'], dryRun: cli.dryRun);

    // 4. Build Runner
    await _run(
        'dart',
        [
          'run',
          'build_runner',
          'build',
          '--delete-conflicting-outputs',
        ],
        dryRun: cli.dryRun);

    // 5. Build Android
    if (buildAndroid) {
      print('\n🤖 Building Android AppBundle...');
      await _run(
        'flutter',
        ['build', 'appbundle', '--release'],
        dryRun: cli.dryRun,
      );
    }

    // 6. Build iOS
    if (buildIos) {
      if (Platform.isMacOS) {
        print('\n🍎 Preparing iOS Build...');
        // Pod Install
        await _run(
          'pod',
          ['install', '--repo-update'],
          workingDirectory: 'ios',
          dryRun: cli.dryRun,
        );

        print('\n🍎 Building iOS IPA...');
        await _run(
          'flutter',
          ['build', 'ipa', '--release'],
          dryRun: cli.dryRun,
        );
      } else {
        print('\n⚠️ Skipping iOS build: Not running on macOS.');
      }
    }

    stopwatch.stop();
    print(
      '\n✅ Build Process Completed Successfully in ${stopwatch.elapsed.inMinutes}m ${stopwatch.elapsed.inSeconds % 60}s',
    );
  } catch (e) {
    stopwatch.stop();
    print('\n❌ Build Failed: $e');
    exit(1);
  }
}

Future<void> _run(String cmd, List<String> args,
    {bool dryRun = false, String? workingDirectory}) async {
  print(
      '> ${workingDirectory != null ? "cd $workingDirectory && " : ""}$cmd ${args.join(' ')}');
  if (dryRun) return;

  final p = await Process.start(
    cmd,
    args,
    runInShell: true,
    workingDirectory: workingDirectory,
  );
  stdout.addStream(p.stdout);
  stderr.addStream(p.stderr);
  final code = await p.exitCode;
  if (code != 0) {
    throw ProcessException(cmd, args, 'Exit code: $code', code);
  }
}

void _printUsage() {
  print('''
Uso:
  dart run lib/tools/build_release.dart [options]

Opzioni:
  --android      Costruisce solo per Android (AppBundle)
  --ios          Costruisce solo per iOS (IPA)
  --dry-run      Stampa i comandi senza eseguirli
  --help         Mostra questo messaggio

Se non viene specificato né --android né --ios, verranno costruiti entrambi.
''');
}

class _Cli {
  final bool android;
  final bool ios;
  final bool dryRun;
  final bool help;

  _Cli({
    required this.android,
    required this.ios,
    required this.dryRun,
    required this.help,
  });

  static _Cli? parse(List<String> args) {
    bool android = false;
    bool ios = false;
    bool dryRun = false;
    bool help = false;

    for (final arg in args) {
      if (arg == '--android') {
        android = true;
      } else if (arg == '--ios') {
        ios = true;
      } else if (arg == '--dry-run') {
        dryRun = true;
      } else if (arg == '--help' || arg == '-h') {
        help = true;
      } else {
        print('❌ Argomento sconosciuto: $arg');
        return null;
      }
    }

    return _Cli(android: android, ios: ios, dryRun: dryRun, help: help);
  }
}

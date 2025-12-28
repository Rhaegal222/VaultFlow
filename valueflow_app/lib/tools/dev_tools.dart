// lib/tools/dev_tools.dart
// ignore_for_file: avoid_print

import 'dart:io';

/// ----------------------------------------------------------------------------
///  Dev Tools CLI Wrapper
/// ----------------------------------------------------------------------------
///  Unifica l'esecuzione di vari script e comandi di utility del progetto.
///
///  Uso:
///    dart run lib/tools/dev_tools.dart
/// ----------------------------------------------------------------------------

void main() async {
  print('\n╔══════════════════════════════════════════════════════════════╗');
  print('║                    VAULTFLOW APP DEV TOOLS                         ║');
  print('╚══════════════════════════════════════════════════════════════╝\n');

  while (true) {
    print('Scegli un\'operazione:');
    print('');
    print('--- MAINTENANCE & SETUP ---');
    print('  [1] 🧹   Clean & Get');
    print('  [2] 🏗️    Clean & Build Runner & Get');
    print('  [3] 🍎   Pod Install (iOS)');
    print('');
    print('--- CODE GEN ---');
    print('  [4] 🌍   Merge & Gen L10n');
    print('  [5] 🛣️    Build Routes');
    print('  [6] 🎨   Build Decorators');
    print('');
    print('--- VALIDATION ---');
    print('  [7] 🚦   Validate Routes');
    print('');
    print('--- RELEASE & PACKAGING ---');
    print('  [8] 🆙   Bump Version');
    print('  [9] 📦   Build Release');
    print('  [10] 🤖  Build APK (Android)');
    print('  [11] 📂  File Merger (Source Bundle)');
    print('  [12] 🚀  Deploy iOS (Fastlane) 🆕');
    print('');
    print('  [q] ❌   Esci');
    print('');

    stdout.write('👉  ');
    final input = stdin.readLineSync()?.trim();

    if (input == 'q' || input == 'Q') {
      print('👋  Bye!');
      break;
    }

    switch (input) {
      case '1':
        await _runCleanAndGet();
        break;
      case '2':
        await _runCleanBuildRunnerGet();
        break;
      case '3':
        await _runPodInstall();
        break;
      case '4':
        await _runMergeAndGenL10n();
        break;
      case '5':
        await _runBuildRoutes();
        break;
      case '6':
        await _runBuildDecorators();
        break;
      case '7':
        await _runValidateRoutes();
        break;
      case '8':
        await _runBumpVersion();
        break;
      case '9':
        await _runBuildRelease();
        break;
      case '10':
        await _runBuildApk();
        break;
      case '11':
        await _runFileMerger();
        break;
      case '12':
        await _runFastlaneDeploy();
        break;
      default:
        print('❌  Opzione non valida.\n');
        break;
    }

    print(
        '\n----------------------------------------------------------------\n');
  }
}

/// 1. Clean & Get
Future<void> _runCleanAndGet() async {
  print('\n🧹  Eseguo Flutter Clean...');
  await _run('flutter', ['clean']);

  print('\n📦  Eseguo Flutter Pub Get...');
  await _run('flutter', ['pub', 'get']);
}

/// 2. Clean & Build Runner & Get
Future<void> _runCleanBuildRunnerGet() async {
  print('\n🧹  Eseguo Flutter Clean...');
  await _run('flutter', ['clean']);

  print('\n🏗️  Eseguo Build Runner (con delete-conflicting-outputs)...');
  await _run(
      'dart', ['run', 'build_runner', 'build', '--delete-conflicting-outputs']);

  print('\n📦  Eseguo Flutter Pub Get...');
  await _run('flutter', ['pub', 'get']);
}

/// 3. Pod Install (iOS)
Future<void> _runPodInstall() async {
  print('\n🍎  Eseguo Pod Install...');
  await _run('pod', ['install', '--project-directory=ios']);
}

/// 4. Merge & Gen L10n
Future<void> _runMergeAndGenL10n() async {
  print('\n🌍  Unione file ARB (merge_l10n)...');
  await _run('dart', ['run', 'lib/tools/merge_l10n.dart']);

  print('\n🌍  Generazione localizzazioni Flutter (gen-l10n)...');
  await _run('flutter', ['gen-l10n']);
}

/// 5. Build Routes
Future<void> _runBuildRoutes() async {
  print('\n🛣️   Generazione route e pagine (build_routes)...');
  await _run('dart', ['run', 'lib/tools/build_routes.dart']);
}

/// 6. Build Decorators
Future<void> _runBuildDecorators() async {
  print('\n🎨  Generazione decorator (build_decorators)...');
  await _run('dart', ['run', 'lib/tools/build_decorators.dart']);
}

/// 7. Validate Routes
Future<void> _runValidateRoutes() async {
  print('\n🚦  Validazione route (validate_routes)...');
  await _run('dart', ['run', 'lib/tools/validate_routes.dart']);
}

/// 8. Bump Version
Future<void> _runBumpVersion() async {
  print('\n🆙  BUMP VERSION');
  print('   Seleziona livello di aggiornamento:');
  print('   [1] patch (x.y.Z)');
  print('   [2] minor (x.Y.0)');
  print('   [3] major (X.0.0)');
  print('   [4] build (solo build number)');
  print('   [5] set   (imposta manualmente)');
  stdout.write('   👉 ');

  final choice = stdin.readLineSync()?.trim();
  String mode;
  final List<String> extraArgs = [];

  switch (choice) {
    case '1':
      mode = 'patch';
      break;
    case '2':
      mode = 'minor';
      break;
    case '3':
      mode = 'major';
      break;
    case '4':
      print('⚠️  Nota: bump_version richiede un aggiornamento semver.');
      print('   Uso "patch" come base e incremento la build.');
      mode = 'patch';
      break;
    case '5':
      mode = 'set';
      stdout.write('   Inserisci versione (x.y.z): ');
      final v = stdin.readLineSync()?.trim();
      if (v == null || v.isEmpty) return;
      extraArgs.addAll(['--set', v]);
      break;
    default:
      print('❌ Scelta annullata.');
      return;
  }

  // Opzioni extra
  stdout.write('   Vuoi creare un commit? (y/N): ');
  if (stdin.readLineSync()?.trim().toLowerCase() == 'y') {
    extraArgs.add('--commit');
    // Chiedi branch solo se major
    if (mode == 'major') {
      stdout.write('   (Opzionale) Nome branch (invio per default): ');
      final b = stdin.readLineSync()?.trim();
      if (b != null && b.isNotEmpty) {
        extraArgs.addAll(['--branch-name', b]);
      }
    }
  }

  stdout.write('   Vuoi creare un tag? (y/N): ');
  if (stdin.readLineSync()?.trim().toLowerCase() == 'y') {
    extraArgs.add('--tag');
  }

  print('\n🚀 Eseguo bump_version.dart $mode ${extraArgs.join(" ")} ...');
  await _run(
      'dart', ['run', 'lib/tools/bump_version.dart', mode, ...extraArgs]);
}

/// 9. Build Release
Future<void> _runBuildRelease() async {
  print('\n📦  BUILD RELEASE');
  print('   Seleziona piattaforma:');
  print('   [1] Android (AppBundle)');
  print('   [2] iOS     (IPA)');
  print('   [3] Entrambe');
  stdout.write('   👉 ');

  final choice = stdin.readLineSync()?.trim();
  final List<String> args = [];

  switch (choice) {
    case '1':
      args.add('--android');
      break;
    case '2':
      args.add('--ios');
      break;
    case '3':
      // Nessun flag = entrambe
      break;
    default:
      print('❌ Scelta annullata.');
      return;
  }

  print('\n🚀 Eseguo build_release.dart ${args.join(" ")} ...');
  await _run('dart', ['run', 'lib/tools/build_release.dart', ...args]);
}

/// 10. Build APK
Future<void> _runBuildApk() async {
  print('\n🤖  BUILD APK');
  print('   Seleziona modalità:');
  print('   [1] Release (default)');
  print('   [2] Debug');
  print('   [3] Profile');
  stdout.write('   👉 ');

  final choice = stdin.readLineSync()?.trim();
  final List<String> args = ['build', 'apk'];

  switch (choice) {
    case '2':
      args.add('--debug');
      break;
    case '3':
      args.add('--profile');
      break;
    default:
      args.add('--release');
      break;
  }

  print('\n🚀 Eseguo flutter ${args.join(" ")} ...');
  await _run('flutter', args);
}

/// 11. File Merger
Future<void> _runFileMerger() async {
  print('\n📂  Unione file sorgenti (file_merger.ps1)');
  stdout.write('   Inserisci path sorgente (default: lib/app): ');
  var src = stdin.readLineSync()?.trim();
  if (src == null || src.isEmpty) {
    src = 'lib/app';
  }

  // Verifica OS per pwsh
  if (Platform.isWindows) {
    await _run('powershell', [
      '-ExecutionPolicy',
      'Bypass',
      '-File',
      'lib/tools/file_merger.ps1',
      '-SourceDir',
      src
    ]);
  } else {
    // Su macOS/Linux serve pwsh installato
    try {
      await _run('pwsh', ['lib/tools/file_merger.ps1', '-SourceDir', src]);
    } catch (e) {
      print('❌ Errore: Assicurati di avere PowerShell (pwsh) installato.');
      print('   $e');
    }
  }
}

/// 12. Fastlane Deploy
Future<void> _runFastlaneDeploy() async {
  if (!Platform.isMacOS) {
    print('⚠️  Attenzione: Fastlane per iOS richiede macOS.');
    stdout.write('   Vuoi procedere comunque? (y/N): ');
    if (stdin.readLineSync()?.trim().toLowerCase() != 'y') return;
  }

  // 1. Chiedi le note di rilascio all'utente
  print('\n📝  Inserisci le Note di Rilascio (Cosa c\'è di nuovo?):');
  print(
      '   (Scrivi il testo e premi INVIO. Lascia vuoto per usare quelle vecchie)');
  stdout.write('   👉 ');

  final notes = stdin.readLineSync()?.trim();

  // 2. Se l'utente ha scritto qualcosa, aggiorna il file
  if (notes != null && notes.isNotEmpty) {
    // ATTENZIONE: Controlla se la tua cartella è it-IT o en-US dentro ios/fastlane/metadata/
    // Se non esiste, creala manualmente la prima volta o cambia il codice qui sotto.
    final languageCode = 'it-IT';
    final metadataDir = Directory('ios/fastlane/metadata/$languageCode');

    if (!metadataDir.existsSync()) {
      print('⚠️  Cartella metadata non trovata: ${metadataDir.path}');
      print('   Creo la cartella per te...');
      metadataDir.createSync(recursive: true);
    }

    final file = File('${metadataDir.path}/release_notes.txt');

    try {
      file.writeAsStringSync(notes);
      print('✅  Note di rilascio aggiornate in: ${file.path}');
    } catch (e) {
      print('❌  Impossibile scrivere le note di rilascio: $e');
      return;
    }
  } else {
    print('ℹ️   Nessuna nota inserita. Userò quelle già presenti nel file.');
  }

  print('\n🚀  Deploy su App Store Connect tramite Fastlane...');
  // 3. Lancia Fastlane
  await _run('fastlane', ['release'], workingDir: 'ios');
}

/// Helper esecuzione processi
/// Aggiornato per supportare workingDir opzionale
Future<void> _run(String cmd, List<String> args, {String? workingDir}) async {
  try {
    final process = await Process.start(
      cmd,
      args,
      workingDirectory:
          workingDir, // Imposta la cartella di esecuzione se fornita
      mode: ProcessStartMode.inheritStdio,
      runInShell: true,
    );
    final exitCode = await process.exitCode;
    if (exitCode != 0) {
      print('⚠️  Comando terminato con codice $exitCode');
    }
  } catch (e) {
    print('❌  Errore esecuzione comando: $e');
    if (workingDir != null) {
      print('   (Directory di esecuzione: $workingDir)');
    }
  }
}

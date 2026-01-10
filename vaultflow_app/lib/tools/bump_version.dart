// lib/tools/bump_version.dart
// ignore_for_file: depend_on_referenced_packages, avoid_print
//
// ╔══════════════════════════════════════════════════════════════════════╗
// ║                         Bump Version (Flutter)                       ║
// ║      Android + iOS + ./assets/config/app_config.yaml (APP_VERSION/APP_BUILD)                    ║
// ╚══════════════════════════════════════════════════════════════════════╝
//
// COSA FA:
// 1) Legge `pubspec.yaml` e la riga `version: x.y.z+build`.
// 2) Applica un bump: major | minor | patch | set --set x.y.z
// 3) Gestisce il build number: --build auto|keep|+N|N
// 4) Scrive la nuova versione in `pubspec.yaml`.
// 5) Aggiorna anche `./assets/config/app_config.yaml`: APP_VERSION=x.y.z e APP_BUILD=build
// 6) (Opz.) Se `--commit`:
//    - se il bump è **major** → crea **un branch** (default: release/vX.Y.Z) e fa il commit lì
//      (personalizzabile con `--branch-name nome`)
//    - altrimenti commit sul branch corrente
// 7) (Opz.) Se `--tag` crea un tag git `vX.Y.Z+BUILD` sul commit.
// 8) (Opz.) Compila: `--build-android` (AAB), `--build-ios` (IPA su macOS).
//
// USO:
//   dart run lib/tools/bump_version.dart <major|minor|patch|set>
//                                    [--set 1.2.3]
//                                    [--build auto|keep|+N|N]
//                                    [--commit] [--branch-name release/vX.Y.Z] [--tag]
//                                    [--build-android] [--build-ios]
//                                    [--dry-run] [--verbose]
//
// ESEMPI:
//   • Patch + build auto + commit + tag
//     dart run lib/tools/bump_version.dart patch --build auto --commit --tag
//
//   • Minor + build number +5 (nessun commit/tag)
//     dart run lib/tools/bump_version.dart minor --build +5
//
//   • Set esplicito + build 120 + commit (no tag)
//     dart run lib/tools/bump_version.dart set --set 2.1.0 --build 120 --commit
//
//   • Major → crea branch release/v2.0.0 poi commit + tag
//     dart run lib/tools/bump_version.dart major --build auto --commit --tag
//
// NOTE:
// - Android/iOS leggono la versione da `pubspec.yaml` automaticamente nei template Flutter.
// - iOS: verifica una volta che Info.plist usi $(FLUTTER_BUILD_NAME) / $(FLUTTER_BUILD_NUMBER)
//   (il template Flutter standard lo fa già).

import 'dart:io';

void main(List<String> args) async {
  // Parse CLI -----------------------------------------------------------------
  final cli = _Cli.parse(args);
  if (cli == null) {
    _printUsage();
    exitCode = 64; // usage
    return;
  }

  // 1) Carica pubspec.yaml ----------------------------------------------------
  final pubspec = File('pubspec.yaml');
  if (!pubspec.existsSync()) {
    stderr.writeln('❌ pubspec.yaml non trovato nella directory corrente.');
    exit(1);
  }
  final content = pubspec.readAsStringSync();

  // 2) Estrai versione attuale -------------------------------------------------
  final match = RegExp(
    r'^version:\s*([0-9]+)\.([0-9]+)\.([0-9]+)(?:\+([0-9]+))?',
    multiLine: true,
  ).firstMatch(content);

  if (match == null) {
    stderr.writeln(
        '❌ Riga "version:" non trovata o in formato non valido in pubspec.yaml.');
    exit(1);
  }

  var major = int.parse(match.group(1)!);
  var minor = int.parse(match.group(2)!);
  var patch = int.parse(match.group(3)!);
  var build = int.parse(match.group(4) ?? '0');
  final oldVersion = _Version(major, minor, patch, build);

  // 3) Applica bump/set semver ------------------------------------------------
  switch (cli.mode) {
    case _Mode.major:
      major += 1;
      minor = 0;
      patch = 0;
      break;
    case _Mode.minor:
      minor += 1;
      patch = 0;
      break;
    case _Mode.patch:
      patch += 1;
      break;
    case _Mode.set:
      final set = cli.setVersion;
      if (set == null) {
        stderr.writeln('❌ Modalità "set" richiede --set x.y.z');
        exit(1);
      }
      final m = RegExp(r'^([0-9]+)\.([0-9]+)\.([0-9]+)$').firstMatch(set);
      if (m == null) {
        stderr.writeln('❌ Valore --set non valido: "$set" (atteso x.y.z)');
        exit(1);
      }
      major = int.parse(m.group(1)!);
      minor = int.parse(m.group(2)!);
      patch = int.parse(m.group(3)!);
      break;
  }

  // 4) Politica build number --------------------------------------------------
  switch (cli.buildPolicy) {
    case _BuildPolicy.auto:
      build = (build == 0 && match.group(4) == null) ? 1 : build + 1;
      break;
    case _BuildPolicy.keep:
      break;
    case _BuildPolicy.setValue:
      build = cli.buildSetValue!;
      break;
    case _BuildPolicy.incrementBy:
      build += cli.buildIncrementBy!;
      break;
  }

  // 5) Scrivi nuova versione su pubspec.yaml ---------------------------------
  final newVersion = _Version(major, minor, patch, build);
  final newLine = 'version: ${newVersion.asString()}';

  final start = match.start;
  final lineStart = content.lastIndexOf('\n', start) + 1;
  final indent = content.substring(lineStart, start);
  final updated = content.replaceRange(lineStart, match.end, '$indent$newLine');

  print(
      '➜ Bump versione: ${oldVersion.asString()}  →  ${newVersion.asString()}');
  if (cli.dryRun) {
    print('💡 --dry-run: nessuna scrittura su file.');
  } else {
    pubspec.writeAsStringSync(updated);
    print('✅ Aggiornato pubspec.yaml');
  }

  // 6) Aggiorna assets/config/app_config.yaml (APP_VERSION / APP_BUILD)
  if (!cli.dryRun) {
    await _updateYamlConfigFile(newVersion);

    // 6b) Esegui flutter pub get per aggiornare Generated.xcconfig (iOS)
    print('📦 Eseguo flutter pub get...');
    await _run('flutter', ['pub', 'get']);
  }

  // 7) Commit / Branch (se richiesto) -----------------------------------------
  if (!cli.dryRun && cli.commit) {
    final buildName =
        '${newVersion.major}.${newVersion.minor}.${newVersion.patch}';
    if (cli.mode == _Mode.major) {
      final defaultBranch = 'release/v$buildName';
      final branchName = cli.branchName?.trim().isNotEmpty == true
          ? cli.branchName!.trim()
          : defaultBranch;

      print('🌿 Bump MAJOR: creo branch "$branchName"');
      await _checkoutOrCreateBranch(branchName);

      await _run(
          'git', ['add', 'pubspec.yaml', './assets/config/app_config.yaml']);
      await _run('git',
          ['commit', '-m', 'chore: bump (major) to ${newVersion.asString()}']);
      print('✅ Commit creato sul branch $branchName');
    } else {
      await _run(
          'git', ['add', 'pubspec.yaml', './assets/config/app_config.yaml']);
      await _run(
          'git', ['commit', '-m', 'chore: bump to ${newVersion.asString()}']);
      print('✅ Commit creato');
    }
  }

  // 8) Tag (se richiesto) -----------------------------------------------------
  if (!cli.dryRun && cli.tag) {
    await _run('git', ['tag', 'v${newVersion.asString()}']);
    print('✅ Tag creato: v${newVersion.asString()}');
  }

  // 9) Build (se richiesto) ---------------------------------------------------
  if (!cli.dryRun && (cli.buildAndroid || cli.buildIos)) {
    final buildName =
        '${newVersion.major}.${newVersion.minor}.${newVersion.patch}';
    final buildNumber = '${newVersion.build}';

    if (cli.buildAndroid) {
      await _run('flutter', [
        'build',
        'appbundle',
        '--build-name=$buildName',
        '--build-number=$buildNumber',
        '--release',
      ]);
      print('✅ Build Android AAB completata');
    }
    if (cli.buildIos) {
      if (!_isMacOS) {
        print('⚠️ Build iOS richiesta ma non sei su macOS: salto.');
      } else {
        await _run('flutter', [
          'build',
          'ipa',
          '--build-name=$buildName',
          '--build-number=$buildNumber',
          '--release',
        ]);
        print('✅ Build iOS IPA completata');
      }
    }
  }

  if (cli.verbose) {
    print(
        'ℹ️ iOS: verifica che Info.plist usi \$(FLUTTER_BUILD_NAME) / \$(FLUTTER_BUILD_NUMBER).');
  }
}

/* ---------------------------- Helpers & Models ---------------------------- */

bool get _isMacOS => Platform.isMacOS;

/// Aggiorna/crea assets/config/app_config.yaml impostando APP_VERSION e APP_BUILD
Future<void> _updateYamlConfigFile(_Version version) async {
  final file = File('assets/config/app_config.yaml');

  if (!file.existsSync()) {
    file.createSync(recursive: true);
    file.writeAsStringSync('''
# Autogenerato da bump_version.dart
APP_VERSION: "${version.major}.${version.minor}.${version.patch}"
APP_BUILD: "${version.build}"
''');
    print('✅ Creato assets/config/app_config.yaml con versione iniziale');
    return;
  }

  final lines = file.readAsLinesSync();
  _setOrInsertYamlScalar(lines, 'APP_VERSION',
      '${version.major}.${version.minor}.${version.patch}');
  _setOrInsertYamlScalar(lines, 'APP_BUILD', '${version.build}');
  file.writeAsStringSync('${lines.join('\n')}\n');
  print('✅ Aggiornato assets/config/app_config.yaml (APP_VERSION/APP_BUILD)');
}

/// Imposta (o inserisce se assente) una chiave scalare YAML in formato chiave: "valore"
void _setOrInsertYamlScalar(List<String> lines, String key, String value) {
  final re = RegExp(r'^\s*' + RegExp.escape(key) + r'\s*:\s*(.*)$');
  for (var i = 0; i < lines.length; i++) {
    final m = re.firstMatch(lines[i]);
    if (m != null) {
      lines[i] = '$key: "${value.replaceAll('"', '\\"')}"';
      return;
    }
  }
  // Non trovata: inserisci in testa, dopo eventuale header/commenti iniziali
  var insertAt = 0;
  while (insertAt < lines.length && lines[insertAt].trim().startsWith('#')) {
    insertAt++;
  }
  lines.insert(insertAt, '$key: "${value.replaceAll('"', '\\"')}"');
}

Future<void> _run(String cmd, List<String> args) async {
  print('> $cmd ${args.join(' ')}');
  final p = await Process.start(cmd, args, runInShell: true);
  stdout.addStream(p.stdout);
  stderr.addStream(p.stderr);
  final code = await p.exitCode;
  if (code != 0) {
    throw ProcessException(cmd, args, 'Exit code: $code', code);
  }
}

Future<void> _checkoutOrCreateBranch(String branch) async {
  try {
    await _run('git', ['checkout', '-b', branch]);
  } on ProcessException {
    print('ℹ️ Branch "$branch" esiste già, eseguo checkout…');
    await _run('git', ['checkout', branch]);
  }
}

void _printUsage() {
  print('''
Uso:
  dart run lib/tools/bump_version.dart <major|minor|patch|set>
                                   [--set 1.2.3]
                                   [--build auto|keep|+N|N]
                                   [--commit] [--branch-name release/vX.Y.Z] [--tag]
                                   [--build-android] [--build-ios]
                                   [--dry-run] [--verbose]

Flag:
  --set x.y.z            Imposta esplicitamente la versione (solo con "set").
  --build policy         Politica del build number:
                         • auto  = incrementa di 1 (o imposta a 1 se assente)
                         • keep  = lascia invariato
                         • +N    = incrementa di N (es. --build +5)
                         • N     = imposta a N (es. --build 120)
  --commit               Crea commit con l'aggiornamento del pubspec e ./assets/config/app_config.yaml.
                         • Se il bump è MAJOR → crea prima un branch
  --branch-name NAME     Nome del branch da creare per i rilasci MAJOR
  --tag                  Crea un tag "vX.Y.Z+BUILD" sul commit
  --build-android        Compila Android AAB
  --build-ios            Compila iOS IPA (solo su macOS)
  --dry-run              Non scrive file, non committa, non tagga
  --verbose              Stampa note aggiuntive

Esempi:
  dart run lib/tools/bump_version.dart patch --build auto --commit --tag
  dart run lib/tools/bump_version.dart minor --build +5
  dart run lib/tools/bump_version.dart major --build auto --commit --tag
''');
}

class _Cli {
  final _Mode mode;
  final String? setVersion;
  final _BuildPolicy buildPolicy;
  final int? buildSetValue;
  final int? buildIncrementBy;
  final bool commit;
  final bool tag;
  final bool buildAndroid;
  final bool buildIos;
  final bool dryRun;
  final bool verbose;
  final String? branchName;

  _Cli({
    required this.mode,
    required this.setVersion,
    required this.buildPolicy,
    required this.buildSetValue,
    required this.buildIncrementBy,
    required this.commit,
    required this.tag,
    required this.buildAndroid,
    required this.buildIos,
    required this.dryRun,
    required this.verbose,
    required this.branchName,
  });

  static _Cli? parse(List<String> args) {
    if (args.isEmpty) return null;

    final String modeStr = args.first.trim().toLowerCase();
    late final _Mode mode;
    switch (modeStr) {
      case 'major':
        mode = _Mode.major;
        break;
      case 'minor':
        mode = _Mode.minor;
        break;
      case 'patch':
        mode = _Mode.patch;
        break;
      case 'set':
        mode = _Mode.set;
        break;
      default:
        return null;
    }

    String? setVersion;
    _BuildPolicy buildPolicy = _BuildPolicy.auto;
    int? buildSetValue;
    int? buildIncrementBy;
    bool commit = false;
    bool tag = false;
    bool buildAndroid = false;
    bool buildIos = false;
    bool dryRun = false;
    bool verbose = false;
    String? branchName;

    for (var i = 1; i < args.length; i++) {
      final a = args[i];
      if (a == '--commit') {
        commit = true;
        continue;
      }
      if (a == '--tag') {
        tag = true;
        continue;
      }
      if (a == '--build-android') {
        buildAndroid = true;
        continue;
      }
      if (a == '--build-ios') {
        buildIos = true;
        continue;
      }
      if (a == '--dry-run') {
        dryRun = true;
        continue;
      }
      if (a == '--verbose') {
        verbose = true;
        continue;
      }
      if (a == '--set') {
        if (i + 1 >= args.length) return null;
        setVersion = args[++i];
        continue;
      }
      if (a == '--branch-name') {
        if (i + 1 >= args.length) return null;
        branchName = args[++i];
        continue;
      }
      if (a == '--build') {
        if (i + 1 >= args.length) return null;
        final v = args[++i];
        if (v == 'auto') {
          buildPolicy = _BuildPolicy.auto;
        } else if (v == 'keep') {
          buildPolicy = _BuildPolicy.keep;
        } else if (v.startsWith('+')) {
          final inc = int.tryParse(v.substring(1));
          if (inc == null || inc <= 0) {
            stderr.writeln('❌ Valore --build non valido: $v');
            return null;
          }
          buildPolicy = _BuildPolicy.incrementBy;
          buildIncrementBy = inc;
        } else {
          final n = int.tryParse(v);
          if (n == null || n < 0) {
            stderr.writeln('❌ Valore --build non valido: $v');
            return null;
          }
          buildPolicy = _BuildPolicy.setValue;
          buildSetValue = n;
        }
        continue;
      }
      stderr.writeln('❌ Argomento non riconosciuto: $a');
      return null;
    }

    return _Cli(
      mode: mode,
      setVersion: setVersion,
      buildPolicy: buildPolicy,
      buildSetValue: buildSetValue,
      buildIncrementBy: buildIncrementBy,
      commit: commit,
      tag: tag,
      buildAndroid: buildAndroid,
      buildIos: buildIos,
      dryRun: dryRun,
      verbose: verbose,
      branchName: branchName,
    );
  }
}

enum _Mode { major, minor, patch, set }

enum _BuildPolicy { auto, keep, setValue, incrementBy }

class _Version {
  final int major, minor, patch, build;
  _Version(this.major, this.minor, this.patch, this.build);
  String asString() => '$major.$minor.$patch+$build';
}

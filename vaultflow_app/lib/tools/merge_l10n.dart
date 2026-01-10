import 'dart:convert';
import 'dart:io';

/// Script to merge distributed ARB files into central app_{lang}.arb files.
///
/// Usage: dart lib/tools/merge_l10n.dart
///
/// Strategy:
/// 1. Scan `lib/features/**/l10n/*.arb` and `lib/core/**/l10n/*.arb`.
/// 2. Group files by language code (e.g., 'en', 'it').
/// 3. Merge keys into `lib/l10n/app_{lang}.arb`.
/// 4. Validate:
///    - No duplicate keys across features.
///    - Keys must follow namespace pattern `{feature}_{key}` (optional but recommended).
///    - Sort keys alphabetically for deterministic output.
void main() async {
  final rootDir = Directory.current;
  final featuresDir = Directory('${rootDir.path}/lib/features');
  final coreDir = Directory('${rootDir.path}/lib/core');
  final outputDir = Directory('${rootDir.path}/lib/l10n');

  if (!outputDir.existsSync()) {
    outputDir.createSync(recursive: true);
  }

  final Map<String, Map<String, dynamic>> mergedArbs = {};
  final Map<String, String> keySourceMap = {}; // Key -> Source File Path

  // Helper to process files
  void processFile(File file) {
    final filename = file.uri.pathSegments.last;
    // Expected format: {feature}_{lang}.arb or {anything}_{lang}.arb
    // We assume the last segment after underscore is the lang code.
    // Example: auth_en.arb -> lang: en
    // Example: core_it.arb -> lang: it

    final parts = filename.split('_');
    if (parts.length < 2) {
      print('⚠️ Skipping invalid filename format: $filename');
      return;
    }

    final langPart = parts.last.split('.').first; // 'en' from 'auth_en.arb'
    final lang = langPart;

    try {
      final content = file.readAsStringSync();
      final Map<String, dynamic> jsonContent = jsonDecode(content);

      if (!mergedArbs.containsKey(lang)) {
        mergedArbs[lang] = {};
      }

      jsonContent.forEach((key, value) {
        // Specifically handle @@locale
        if (key == '@@locale') {
          if (!mergedArbs[lang]!.containsKey('@@locale')) {
            mergedArbs[lang]!['@@locale'] = lang;
          }
          return;
        }

        if (key.startsWith('@'))
          return; // Skip metadata keys for duplicate check now

        if (mergedArbs[lang]!.containsKey(key)) {
          final existingSource = keySourceMap['$lang.$key'];
          print('❌ Error: Duplicate key "$key" found in:');
          print('   - $existingSource');
          print('   - ${file.path}');
          exit(1);
        }

        mergedArbs[lang]![key] = value;
        keySourceMap['$lang.$key'] = file.path;

        // Copy metadata if exists
        final metaKey = '@$key';
        if (jsonContent.containsKey(metaKey)) {
          mergedArbs[lang]![metaKey] = jsonContent[metaKey];
        }
      });

      print('✅ Merged: ${file.path} ($lang)');
    } catch (e) {
      print('❌ Error reading ${file.path}: $e');
      exit(1);
    }
  }

  // 1. Scan Features
  if (featuresDir.existsSync()) {
    final featureFiles = featuresDir
        .listSync(recursive: true)
        .whereType<File>()
        .where((f) => f.path.endsWith('.arb'));
    for (final file in featureFiles) {
      processFile(file);
    }
  }

  // 2. Scan Core
  if (coreDir.existsSync()) {
    final coreFiles = coreDir
        .listSync(recursive: true)
        .whereType<File>()
        .where((f) => f.path.endsWith('.arb'));
    for (final file in coreFiles) {
      processFile(file);
    }
  }

  // 3. Write Output
  if (mergedArbs.isEmpty) {
    print('⚠️ No ARB files found to merge.');
    return;
  }

  for (final lang in mergedArbs.keys) {
    final outputFile = File('${outputDir.path}/app_$lang.arb');
    final Map<String, dynamic> sortedContent = {};

    // Sort keys alphabetically
    final sortedKeys = mergedArbs[lang]!.keys.toList()..sort();

    for (final key in sortedKeys) {
      sortedContent[key] = mergedArbs[lang]![key];
    }

    final encoder = const JsonEncoder.withIndent('  ');
    outputFile.writeAsStringSync(encoder.convert(sortedContent));
    print('🚀 Generated: ${outputFile.path}');
  }

  print('✨ Merge completed successfully.');
}

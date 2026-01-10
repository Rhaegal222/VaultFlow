import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class LogDetailsSheet extends StatelessWidget {
  final LogEntry log;

  const LogDetailsSheet({super.key, required this.log});

  static Future<void> show({
    required BuildContext context,
    required LogEntry log,
  }) {
    // Utilizziamo SheetScaffold.showSheet per coerenza con il resto dell'app
    return SheetScaffold.showSheet(
      context: context,
      builder: (context) => LogDetailsSheet(log: log),
    );
  }

  bool get _isHttpLog =>
      log.category == 'HTTP' &&
      log.data != null &&
      log.data!.containsKey('request');

  @override
  Widget build(BuildContext context) {
    // Costruiamo la lista dei widget (sezioni) da passare allo SheetScaffold
    final sections = _isHttpLog
        ? _buildHttpContent(context)
        : _buildStandardContent(context);

    return SheetScaffold(
      title: context.l10n.debug_logs_title,
      actionLabel: context.l10n.debug_copyToClipboard,
      actionIcon: PhosphorIcons.copy(),
      onAction: () => _copyToClipboard(context),
      children: sections,
    );
  }

  List<Widget> _buildStandardContent(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    final sections = <Widget>[];

    // Message
    sections.add(_buildSection(
      context,
      content: log.message,
    ));

    // Data
    if (log.data != null && log.data!.isNotEmpty) {
      sections.add(const SizedBox(height: 8));
      sections.add(
          Divider(color: cs.outlineVariant.withValues(alpha: 0.3), height: 16));
      sections.add(_buildKeyValue(
        context,
        context.l10n.debug_logDetails_data,
        _formatJson(log.data),
        isMonospace: true,
      ));
    }

    // Error
    if (log.error != null) {
      sections.add(const SizedBox(height: 8));
      sections.add(
          Divider(color: cs.outlineVariant.withValues(alpha: 0.3), height: 16));
      sections.add(_buildKeyValue(
        context,
        context.l10n.debug_logDetails_error,
        log.error.toString(),
        isError: true,
      ));
    }

    // Stack trace
    if (log.stackTrace != null) {
      sections.add(const SizedBox(height: 8));
      sections.add(
          Divider(color: cs.outlineVariant.withValues(alpha: 0.3), height: 16));
      sections.add(_buildKeyValue(
        context,
        context.l10n.debug_logDetails_stackTrace,
        log.stackTrace.toString(),
        isMonospace: true,
      ));
    }

    return sections;
  }

  List<Widget> _buildHttpContent(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final l10n = context.l10n;

    final data = log.data!;
    final request = data['request'] as Map<String, dynamic>? ?? {};
    final response = data['response'] as Map<String, dynamic>? ?? {};

    final sections = <Widget>[];

    // === REQUEST SECTION ===
    sections.add(_buildSectionHeader(context, l10n.debug_httpLog_request));

    // Method + URI
    if (request['method'] != null || request['uri'] != null) {
      sections.add(_buildKeyValue(context, l10n.debug_httpLog_method,
          '${request['method'] ?? ''} ${request['uri'] ?? ''}'));
    }

    // Headers
    if (request['headers'] != null) {
      sections.add(_buildKeyValue(
        context,
        l10n.debug_httpLog_headers,
        _formatJson(request['headers']),
        isMonospace: true,
      ));
    }

    // Request Body
    if (request['body'] != null) {
      sections.add(_buildKeyValue(
        context,
        l10n.debug_httpLog_body,
        _formatJson(request['body']),
        isMonospace: true,
      ));
    }

    // === RESPONSE SECTION ===
    sections.add(
        Divider(color: cs.outlineVariant.withValues(alpha: 0.5), height: 12));
    sections.add(_buildSectionHeader(context, l10n.debug_httpLog_response));

    // Status Code
    if (response['statusCode'] != null) {
      final statusCode = response['statusCode'] as int? ?? 0;
      final isError = statusCode >= 400;
      sections.add(_buildKeyValue(
        context,
        l10n.debug_httpLog_statusCode,
        response['statusCode'].toString(),
        valueColor: isError ? cs.error : Colors.green,
      ));
    }

    // Server Message (for errors)
    if (response['message'] != null) {
      sections.add(_buildKeyValue(
        context,
        l10n.debug_httpLog_serverMessage,
        response['message'].toString(),
        valueColor: cs.error,
      ));
    }

    // Error Code
    if (response['code'] != null) {
      sections.add(_buildKeyValue(
        context,
        l10n.debug_httpLog_errorCode,
        response['code'].toString(),
        isMonospace: true,
      ));
    }

    // Response Body
    if (response['body'] != null) {
      sections.add(_buildKeyValue(
        context,
        l10n.debug_httpLog_body,
        _formatJson(response['body']),
        isMonospace: true,
      ));
    }

    return sections;
  }

  Widget _buildSectionHeader(BuildContext context, String title) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      decoration: BoxDecoration(
        color: cs.primaryContainer.withValues(alpha: 0.3),
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(
        title.toUpperCase(),
        style: tt.labelSmall?.copyWith(
          color: cs.primary,
          fontWeight: FontWeight.bold,
          letterSpacing: 1.2,
        ),
      ),
    );
  }

  Widget _buildKeyValue(
    BuildContext context,
    String key,
    String value, {
    bool isMonospace = false,
    bool isError = false,
    Color? valueColor,
  }) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: 8,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            key,
            style: tt.labelSmall?.copyWith(
              color: cs.onSurfaceVariant,
              fontWeight: FontWeight.w800,
              fontSize: 14,
            ),
          ),
          const SizedBox(height: 4),
          SelectableText(
            value,
            style: tt.bodyMedium?.copyWith(
              fontFamily: isMonospace ? 'monospace' : null,
              color: valueColor ?? (isError ? cs.error : cs.onSurface),
              height: 1.5,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSection(
    BuildContext context, {
    required String content,
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return SelectableText(
      content,
      style: tt.bodyMedium?.copyWith(
        color: cs.onSurface,
        height: 1.5,
      ),
    );
  }

  String _formatJson(dynamic data) {
    if (data == null) return 'null';
    if (data is String) return data;
    try {
      const encoder = JsonEncoder.withIndent('  ');
      return encoder.convert(data);
    } catch (_) {
      return data.toString();
    }
  }

  void _copyToClipboard(BuildContext context) {
    final buffer = StringBuffer();
    buffer.writeln(log.message);

    if (_isHttpLog) {
      final data = log.data!;
      final request = data['request'] as Map<String, dynamic>? ?? {};
      final response = data['response'] as Map<String, dynamic>? ?? {};

      buffer.writeln('\n--- ${context.l10n.debug_httpLog_request} ---');
      buffer.writeln(_formatJson(request));
      buffer.writeln('\n--- ${context.l10n.debug_httpLog_response} ---');
      buffer.writeln(_formatJson(response));
    } else {
      if (log.data != null) {
        buffer.writeln('\n--- Dati ---');
        buffer.writeln(_formatJson(log.data));
      }
      if (log.error != null) {
        buffer.writeln('\n--- Errore ---');
        buffer.writeln(log.error.toString());
      }
      if (log.stackTrace != null) {
        buffer.writeln('\n--- Stack Trace ---');
        buffer.writeln(log.stackTrace.toString());
      }
    }

    Clipboard.setData(ClipboardData(text: buffer.toString()));
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(context.l10n.debug_logsCopied)),
    );
  }
}


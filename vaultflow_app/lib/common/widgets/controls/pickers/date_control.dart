import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/picker_adapters.dart';

class DateControl extends UiControl {
  final DateTime? selectedDate;
  final ValueChanged<DateTime?>? onDateChanged;
  final String? subtitle;
  final IconData icon;
  final Color color;
  final bool futureOnly;
  final DatePickerAdapter adapter;
  final bool slim;
  final bool decoration;

  const DateControl({
    super.key,
    required super.label,
    this.selectedDate,
    this.onDateChanged,
    this.subtitle,
    required this.icon,
    required this.color,
    this.futureOnly = false,
    this.slim = false,
    this.decoration = true,
    this.adapter = const DefaultDatePickerAdapter(),
    super.isEnabled,
    super.isDestructive,
    super.pillText,
    super.pillColor,
    super.size,
  }) : super(wrapWithDecorator: decoration);

  Future<void> _showPicker(BuildContext context) async {
    if (!isEnabled || onDateChanged == null) return;
    FocusScope.of(context).unfocus();
    await Future.delayed(const Duration(milliseconds: 150));
    if (!context.mounted) return;
    final picked = await adapter.show(
      context,
      initialDate:
          selectedDate ?? DateTime.now(), // Parte dalla data odierna se null
      futureOnly: futureOnly,
    );
    if (picked != null) {
      onDateChanged!(picked);
    }
  }

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectiveColor = isDestructive
        ? cs.error
        : (isEnabled ? color : cs.onSurface.withValues(alpha: 0.4));

    final displayValue = selectedDate != null
        ? DateFormat('dd/MM/yyyy', 'it_IT').format(selectedDate!)
        : null;

    // Definiamo il widget interattivo di base (InkWell)
    final interactiveWidget = Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        onTap: () => _showPicker(context),
        child: Padding(
          padding: const EdgeInsets.all(LayoutConstants.spacing16),
          child: Row(
            children: [
              if (!slim) _buildIconContainer(effectiveColor),
              const SizedBox(width: LayoutConstants.spacing12),
              Expanded(child: _buildTextContent(context, cs, displayValue)),
              Icon(
                PhosphorIcons.caretDown(PhosphorIconsStyle.light),
                color: isEnabled
                    ? cs.onSurfaceVariant
                    : cs.onSurface.withValues(alpha: 0.5),
                size: 20,
              ),
            ],
          ),
        ),
      ),
    );

    // Se `decoration` è true, la classe base `UiControl` si occuperà del wrapper.
    if (decoration) {
      return interactiveWidget;
    }

    // Se `decoration` è false, applichiamo il nostro bordo personalizzato.
    return Container(
      decoration: BoxDecoration(
        color: cs.surface, // interno più chiaro
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
          width: LayoutConstants.borderWidth,
        ),
      ),
      clipBehavior:
          Clip.antiAlias, // Per contenere l'effetto ripple dell'InkWell
      child: interactiveWidget,
    );
  }

  Widget _buildIconContainer(Color effectiveColor) {
    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        color: color.withValues(alpha: isEnabled ? 0.1 : 0.05),
        borderRadius: BorderRadius.circular(LayoutConstants.radius12),
      ),
      child: Icon(icon, color: effectiveColor, size: 24),
    );
  }

  Widget _buildTextContent(
    BuildContext context,
    ColorScheme cs,
    String? displayValue,
  ) {
    final hasValue = displayValue != null;
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          label!,
          style: tt.bodyMedium?.copyWith(color: cs.onSurfaceVariant),
        ),
        const SizedBox(height: 2),
        Text(
          displayValue ?? subtitle ?? 'Seleziona data',
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: tt.titleMedium!.copyWith(
            fontWeight: FontWeight.w600,
            // Colore primario se c'è un valore, altrimenti colore del placeholder
            color: isEnabled
                ? (hasValue ? cs.primary : cs.onSurfaceVariant)
                : cs.onSurface.withValues(alpha: 0.5),
          ),
        ),
      ],
    );
  }
}


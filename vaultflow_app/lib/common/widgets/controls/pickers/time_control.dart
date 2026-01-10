import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/picker_adapters.dart';

class TimeControl extends UiControl {
  final TimeOfDay? selectedTime;
  final ValueChanged<TimeOfDay?>? onTimeChanged;
  final String? subtitle;
  final IconData icon;
  final Color color;
  final TimePickerAdapter adapter;

  const TimeControl({
    super.key,
    required super.label,
    this.selectedTime,
    this.onTimeChanged,
    this.subtitle,
    required this.icon,
    required this.color,
    this.adapter = const DefaultTimePickerAdapter(),
    super.isEnabled,
    super.isDestructive,
    super.wrapWithDecorator,
    super.pillText,
    super.pillColor,
    super.size,
  });

  String _formatTimeOfDay(BuildContext context, TimeOfDay time) {
    final now = DateTime.now();
    final dt = DateTime(now.year, now.month, now.day, time.hour, time.minute);
    final locale = Localizations.localeOf(context).toString();
    final use24 = MediaQuery.of(context).alwaysUse24HourFormat;
    final fmt = use24 ? DateFormat.Hm(locale) : DateFormat.jm(locale);
    return fmt.format(dt);
  }

  Future<void> _showPicker(BuildContext context) async {
    if (!isEnabled || onTimeChanged == null) return;
    FocusScope.of(context).unfocus();
    await Future.delayed(const Duration(milliseconds: 150));
    if (!context.mounted) return;
    final picked = await adapter.show(context, initialTime: selectedTime);
    if (picked != null) {
      onTimeChanged!(picked);
    }
  }

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectiveColor = isDestructive
        ? cs.error
        : (isEnabled ? color : cs.onSurface.withValues(alpha: 0.4));
    final hasValue = selectedTime != null;

    String? displayValue;
    if (hasValue) {
      displayValue = _formatTimeOfDay(context, selectedTime!);
    }

    return Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        onTap: () => _showPicker(context),
        child: Padding(
          padding: const EdgeInsets.all(LayoutConstants.spacing16),
          child: Row(
            children: [
              _buildIconContainer(effectiveColor),
              const SizedBox(width: LayoutConstants.spacing12),
              Expanded(
                child: _buildTextContent(context, cs, hasValue, displayValue),
              ),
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
    bool hasValue,
    String? displayValue,
  ) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        AnimatedDefaultTextStyle(
          duration: LayoutConstants.shortDuration,
          style: tt.titleMedium!.copyWith(
            fontSize: hasValue ? 14 : 16,
            color: isEnabled
                ? (hasValue ? cs.onSurfaceVariant : cs.onSurface)
                : cs.onSurfaceVariant,
            fontWeight: hasValue ? FontWeight.w500 : FontWeight.w600,
          ),
          child: Text(label!),
        ),
        const SizedBox(height: 2),
        AnimatedDefaultTextStyle(
          duration: LayoutConstants.shortDuration,
          style: tt.bodyMedium!.copyWith(
            fontSize: hasValue ? 16 : 13,
            color: hasValue
                ? (isEnabled ? cs.primary : cs.primary.withValues(alpha: 0.4))
                : cs.onSurfaceVariant,
            fontWeight: hasValue ? FontWeight.w600 : FontWeight.normal,
          ),
          child: Text(
            displayValue ?? subtitle ?? 'Seleziona ora',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }
}


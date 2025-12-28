import 'package:equatable/equatable.dart';

class NotificationPreferences extends Equatable {
  final bool enabled;
  final bool soundEnabled;
  final bool vibrationEnabled;
  final Set<String> disabledCategories;

  const NotificationPreferences({
    this.enabled = true,
    this.soundEnabled = true,
    this.vibrationEnabled = true,
    this.disabledCategories = const {},
  });

  NotificationPreferences copyWith({
    bool? enabled,
    bool? soundEnabled,
    bool? vibrationEnabled,
    Set<String>? disabledCategories,
  }) {
    return NotificationPreferences(
      enabled: enabled ?? this.enabled,
      soundEnabled: soundEnabled ?? this.soundEnabled,
      vibrationEnabled: vibrationEnabled ?? this.vibrationEnabled,
      disabledCategories: disabledCategories ?? this.disabledCategories,
    );
  }

  factory NotificationPreferences.fromJson(Map<String, dynamic> json) {
    return NotificationPreferences(
      enabled: json['enabled'] as bool? ?? true,
      soundEnabled: json['soundEnabled'] as bool? ?? true,
      vibrationEnabled: json['vibrationEnabled'] as bool? ?? true,
      disabledCategories: (json['disabledCategories'] as List<dynamic>?)
              ?.map((e) => e as String)
              .toSet() ??
          const {},
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'enabled': enabled,
      'soundEnabled': soundEnabled,
      'vibrationEnabled': vibrationEnabled,
      'disabledCategories': disabledCategories.toList(),
    };
  }

  @override
  List<Object?> get props =>
      [enabled, soundEnabled, vibrationEnabled, disabledCategories];
}

import 'dart:convert';
import 'package:equatable/equatable.dart';

class NotificationPayload extends Equatable {
  final String? id;
  final String? type;
  final String? title;
  final String? body;
  final String? route;
  final Map<String, dynamic> data;
  final String? imageUrl;
  final String? groupKey;
  final List<PayloadAction>? actions;
  final Map<String, dynamic>? metadata;
  final DateTime? createdAt;

  const NotificationPayload({
    this.id,
    this.type,
    this.title,
    this.body,
    this.route,
    this.data = const {},
    this.imageUrl,
    this.groupKey,
    this.actions,
    this.metadata,
    this.createdAt,
  });

  factory NotificationPayload.fromJson(Map<String, dynamic> json) {
    return NotificationPayload(
      id: json['id'] as String?,
      type: json['type'] as String?,
      title: json['title'] as String?,
      body: json['body'] as String?,
      route: json['route'] as String?,
      data: json, // Keep original data for backward compatibility
      imageUrl: json['image_url'] as String?,
      groupKey: json['group_key'] as String?,
      metadata: json['metadata'] as Map<String, dynamic>?,
      createdAt: json['createdAt'] != null
          ? DateTime.tryParse(json['createdAt'] as String)
          : null,
      actions: (json['actions'] as List<dynamic>?)
          ?.map((e) => PayloadAction.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }

  /// Converts to JSON map for scheduling payload
  Map<String, dynamic> toMap() {
    return {
      if (id != null) 'id': id,
      if (type != null) 'type': type,
      if (title != null) 'title': title,
      if (body != null) 'body': body,
      if (route != null) 'route': route,
      if (imageUrl != null) 'image_url': imageUrl,
      if (groupKey != null) 'group_key': groupKey,
      if (metadata != null) ...metadata!,
      'createdAt': (createdAt ?? DateTime.now()).toIso8601String(),
    };
  }

  /// Creates JSON string for notification scheduling
  /// Use this for the payload parameter in scheduleNotification
  String toJsonString() => jsonEncode(toMap());

  /// Creates a scheduling-ready payload with type and metadata
  /// Convenience factory for common scheduling use case
  factory NotificationPayload.forScheduling({
    required String type,
    Map<String, dynamic>? metadata,
    String? route,
  }) {
    return NotificationPayload(
      type: type,
      route: route,
      metadata: metadata,
      createdAt: DateTime.now(),
    );
  }

  @override
  List<Object?> get props => [
        id,
        type,
        title,
        body,
        route,
        data,
        imageUrl,
        groupKey,
        actions,
        metadata,
        createdAt,
      ];
}

class PayloadAction extends Equatable {
  final String id;
  final String label;
  final String? actionType; // e.g., 'deeplink', 'api_call'
  final String? payload;

  const PayloadAction({
    required this.id,
    required this.label,
    this.actionType,
    this.payload,
  });

  factory PayloadAction.fromJson(Map<String, dynamic> json) {
    return PayloadAction(
      id: json['id'] as String,
      label: json['label'] as String,
      actionType: json['action_type'] as String?,
      payload: json['payload'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, label, actionType, payload];
}

import 'package:vaultflow_app/features/support/domain/entities/issue.dart';

/// Model class for Issue with JSON serialization
class IssueModel extends Issue {
  const IssueModel({
    super.id,
    super.userId,
    super.userName,
    required super.title,
    required super.description,
    required super.category,
    super.status = IssueStatus.open,
    super.deviceInfo,
    super.createdAt,
    super.updatedAt,
  });

  factory IssueModel.fromJson(Map<String, dynamic> json) {
    // Parse category from nested object or string
    IssueCategory category;
    if (json['category'] is Map) {
      category =
          IssueCategoryExtension.fromValue(json['category']['code'] ?? 'other');
    } else {
      category = IssueCategoryExtension.fromValue(json['category'] ?? 'other');
    }

    // Parse status from nested object or string
    IssueStatus status;
    if (json['status'] is Map) {
      status = IssueStatusExtension.fromValue(json['status']['code'] ?? 'open');
    } else {
      status = IssueStatusExtension.fromValue(json['status'] ?? 'open');
    }

    // Parse userName from nested user object
    String? userName;
    if (json['user'] is Map) {
      userName = json['user']['name'];
    }

    return IssueModel(
      id: json['id'],
      userId: json['user_id'],
      userName: userName,
      title: json['title'] ?? '',
      description: json['description'] ?? '',
      category: category,
      status: status,
      deviceInfo: json['device_info'] is Map
          ? Map<String, dynamic>.from(json['device_info'])
          : null,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'])
          : null,
      updatedAt: json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'])
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      if (id != null) 'id': id,
      'title': title,
      'description': description,
      'category': category.value,
      'status': status.value,
      if (deviceInfo != null) 'device_info': deviceInfo,
    };
  }

  factory IssueModel.fromEntity(Issue entity) {
    return IssueModel(
      id: entity.id,
      userId: entity.userId,
      title: entity.title,
      description: entity.description,
      category: entity.category,
      status: entity.status,
      deviceInfo: entity.deviceInfo,
      createdAt: entity.createdAt,
      updatedAt: entity.updatedAt,
    );
  }
}


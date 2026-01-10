import 'package:equatable/equatable.dart';

/// Categories for issue reports
enum IssueCategory {
  timestampProblem, // Problema con il marcatempo
  bug,
  suggestion,
  other,
}

/// Extension for IssueCategory to get display keys for localization
extension IssueCategoryExtension on IssueCategory {
  String get localizationKey {
    switch (this) {
      case IssueCategory.timestampProblem:
        return 'support_category_timestamp';
      case IssueCategory.bug:
        return 'support_category_bug';
      case IssueCategory.suggestion:
        return 'support_category_suggestion';
      case IssueCategory.other:
        return 'support_category_other';
    }
  }

  String get value {
    switch (this) {
      case IssueCategory.timestampProblem:
        return 'timestamp_problem';
      case IssueCategory.bug:
        return 'bug';
      case IssueCategory.suggestion:
        return 'suggestion';
      case IssueCategory.other:
        return 'other';
    }
  }

  static IssueCategory fromValue(String value) {
    switch (value) {
      case 'timestamp_problem':
        return IssueCategory.timestampProblem;
      case 'bug':
        return IssueCategory.bug;
      case 'suggestion':
        return IssueCategory.suggestion;
      default:
        return IssueCategory.other;
    }
  }
}

/// Issue status
enum IssueStatus {
  open,
  inProgress,
  resolved,
  closed,
}

extension IssueStatusExtension on IssueStatus {
  String get value {
    switch (this) {
      case IssueStatus.open:
        return 'open';
      case IssueStatus.inProgress:
        return 'in_progress';
      case IssueStatus.resolved:
        return 'resolved';
      case IssueStatus.closed:
        return 'closed';
    }
  }

  static IssueStatus fromValue(String value) {
    switch (value) {
      case 'in_progress':
        return IssueStatus.inProgress;
      case 'resolved':
        return IssueStatus.resolved;
      case 'closed':
        return IssueStatus.closed;
      default:
        return IssueStatus.open;
    }
  }
}

/// Issue entity for support reports
class Issue extends Equatable {
  final int? id;
  final int? userId;
  final String? userName;
  final String title;
  final String description;
  final IssueCategory category;
  final IssueStatus status;
  final Map<String, dynamic>? deviceInfo;
  final DateTime? createdAt;
  final DateTime? updatedAt;

  const Issue({
    this.id,
    this.userId,
    this.userName,
    required this.title,
    required this.description,
    required this.category,
    this.status = IssueStatus.open,
    this.deviceInfo,
    this.createdAt,
    this.updatedAt,
  });

  @override
  List<Object?> get props => [
        id,
        userId,
        userName,
        title,
        description,
        category,
        status,
        deviceInfo,
        createdAt,
        updatedAt,
      ];

  Issue copyWith({
    int? id,
    int? userId,
    String? userName,
    String? title,
    String? description,
    IssueCategory? category,
    IssueStatus? status,
    Map<String, dynamic>? deviceInfo,
    DateTime? createdAt,
    DateTime? updatedAt,
  }) {
    return Issue(
      id: id ?? this.id,
      userId: userId ?? this.userId,
      userName: userName ?? this.userName,
      title: title ?? this.title,
      description: description ?? this.description,
      category: category ?? this.category,
      status: status ?? this.status,
      deviceInfo: deviceInfo ?? this.deviceInfo,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
    );
  }
}

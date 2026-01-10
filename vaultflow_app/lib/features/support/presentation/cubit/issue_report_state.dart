import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';

/// Base state for Issue Report
abstract class IssueReportState extends Equatable {
  const IssueReportState();

  @override
  List<Object?> get props => [];
}

/// Initial state
class IssueReportInitial extends IssueReportState {
  const IssueReportInitial();
}

/// Form state with current values
class IssueReportForm extends IssueReportState {
  final String title;
  final String description;
  final IssueCategory? category;
  final bool isSubmitting;
  final String? error;

  const IssueReportForm({
    this.title = '',
    this.description = '',
    this.category,
    this.isSubmitting = false,
    this.error,
  });

  @override
  List<Object?> get props =>
      [title, description, category, isSubmitting, error];

  IssueReportForm copyWith({
    String? title,
    String? description,
    IssueCategory? category,
    bool clearCategory = false,
    bool? isSubmitting,
    String? error,
  }) {
    return IssueReportForm(
      title: title ?? this.title,
      description: description ?? this.description,
      category: clearCategory ? null : (category ?? this.category),
      isSubmitting: isSubmitting ?? this.isSubmitting,
      error: error,
    );
  }

  bool get isValid =>
      title.trim().isNotEmpty &&
      description.trim().isNotEmpty &&
      category != null;
}

/// Success state after submission
class IssueReportSuccess extends IssueReportState {
  final Issue issue;

  const IssueReportSuccess(this.issue);

  @override
  List<Object?> get props => [issue];
}

/// Error state
class IssueReportError extends IssueReportState {
  final String message;

  const IssueReportError(this.message);

  @override
  List<Object?> get props => [message];
}


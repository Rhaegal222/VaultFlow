import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';

/// Repository interface for Support feature
abstract class SupportRepository {
  /// Create a new issue report
  Future<Either<Failure, Issue>> createIssue(Issue issue);

  /// Get paginated list of issues (for developers)
  Future<Either<Failure, PaginatedResult<Issue>>> getIssues({
    String? status,
    String? category,
    String? search,
    String? sort,
    String? cursor,
    String? scope,
  });

  /// Get issue by ID
  Future<Either<Failure, Issue>> getIssueById(int id);

  /// Update issue status
  Future<Either<Failure, Issue>> updateIssueStatus(int id, IssueStatus status);
}


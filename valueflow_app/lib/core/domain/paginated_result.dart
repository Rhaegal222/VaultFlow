// FILE: lib/core/domain/paginated_result.dart
import 'package:equatable/equatable.dart';

/// Generic paginated result wrapper
class PaginatedResult<T> extends Equatable {
  final List<T> items;
  final int currentPage;
  final int totalPages;
  final int totalItems;
  final bool hasMore;

  const PaginatedResult({
    required this.items,
    required this.currentPage,
    required this.totalPages,
    required this.totalItems,
    required this.hasMore,
  });

  @override
  List<Object?> get props =>
      [items, currentPage, totalPages, totalItems, hasMore];
}

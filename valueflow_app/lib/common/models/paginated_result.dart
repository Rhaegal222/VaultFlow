// Generic paginated result model
//
// Holds a list of items and an optional cursor for the next page.

class PaginatedResult<T> {
  final List<T> items;
  final String? nextCursor;

  const PaginatedResult({
    required this.items,
    this.nextCursor,
  });
}

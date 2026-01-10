/// String extensions for common string manipulations
extension StringExtension on String {
  /// Capitalizes the first letter of each word and lowercases the rest.
  /// Example: "STRAORDINARIO" -> "Straordinario"
  String capitalize() {
    if (isEmpty) return this;
    return split(' ')
        .map((word) => word.isEmpty
            ? word
            : '${word[0].toUpperCase()}${word.substring(1).toLowerCase()}')
        .join(' ');
  }
}

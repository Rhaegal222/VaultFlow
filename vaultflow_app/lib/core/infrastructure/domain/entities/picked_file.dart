import 'dart:typed_data';

/// Entity representing a file picked by the user
class PickedFile {
  final String name;
  final int size;
  final String? path;
  final String? mimeType;
  final Uint8List? bytes;

  const PickedFile({
    required this.name,
    required this.size,
    this.path,
    this.mimeType,
    this.bytes,
  });

  factory PickedFile.fromMap(Map<String, dynamic> m) {
    // size can arrive as int/double
    final dynamic rawSize = m['size'];
    final int intSize = switch (rawSize) {
      final int v => v,
      final double v => v.toInt(),
      _ => 0,
    };

    // bytes can arrive as Uint8List or List
    final dynamic rawBytes = m['bytes'];
    final Uint8List? data = switch (rawBytes) {
      final Uint8List v => v,
      final List<dynamic> v => Uint8List.fromList(v.cast<int>()),
      _ => null,
    };

    return PickedFile(
      name: (m['name'] ?? '') as String,
      size: intSize,
      path: m['path'] as String?,
      mimeType: m['mime'] as String?,
      bytes: data,
    );
  }
}

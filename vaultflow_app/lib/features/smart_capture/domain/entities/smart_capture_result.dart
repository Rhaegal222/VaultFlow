/// SmartCapture Result Entity
/// Represents the extracted data from AI processing
class SmartCaptureResult {
  final double amount;
  final String category;
  final String? paymentMethod;
  final String? date;
  final String? description;
  final String type;
  final double confidence;

  const SmartCaptureResult({
    required this.amount,
    required this.category,
    this.paymentMethod,
    this.date,
    this.description,
    required this.type,
    required this.confidence,
  });
}

/// SmartCapture Response Entity
class SmartCaptureResponse {
  final bool success;
  final String message;
  final SmartCaptureResult? extracted;
  final String? transactionId;
  final String? error;

  const SmartCaptureResponse({
    required this.success,
    required this.message,
    this.extracted,
    this.transactionId,
    this.error,
  });
}

import '../../domain/entities/smart_capture_result.dart';

/// SmartCapture Result Model
class SmartCaptureResultModel extends SmartCaptureResult {
  const SmartCaptureResultModel({
    required super.amount,
    required super.category,
    super.paymentMethod,
    super.date,
    super.description,
    required super.type,
    required super.confidence,
  });

  factory SmartCaptureResultModel.fromJson(Map<String, dynamic> json) {
    return SmartCaptureResultModel(
      amount: (json['amount'] as num).toDouble(),
      category: json['category'] as String,
      paymentMethod: json['paymentMethod'] ?? json['payment_method'],
      date: json['date'],
      description: json['description'],
      type: json['type'] ?? 'expense',
      confidence: (json['confidence'] as num?)?.toDouble() ?? 1.0,
    );
  }
}

/// SmartCapture Response Model
class SmartCaptureResponseModel extends SmartCaptureResponse {
  const SmartCaptureResponseModel({
    required super.success,
    required super.message,
    super.extracted,
    super.transactionId,
    super.error,
  });

  factory SmartCaptureResponseModel.fromJson(Map<String, dynamic> json) {
    final data = json['data'];
    SmartCaptureResultModel? extracted;
    String? transactionId;

    if (data != null && data['extracted'] != null) {
      extracted = SmartCaptureResultModel.fromJson(data['extracted']);
      transactionId = data['transaction']?['id']?.toString();
    }

    return SmartCaptureResponseModel(
      success: json['success'] ?? (json['data'] != null),
      message: json['message'] ?? '',
      extracted: extracted,
      transactionId: transactionId,
      error: json['error'],
    );
  }
}

enum ErrorKind { dialog, snackbar }

class ErrorNotice {
  final String message;
  final ErrorKind kind;
  final Future<void> Function()? onClose;

  const ErrorNotice({
    required this.message,
    required this.kind,
    this.onClose,
  });
}

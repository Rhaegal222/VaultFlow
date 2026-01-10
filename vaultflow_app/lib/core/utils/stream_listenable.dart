import 'dart:async';
import 'package:flutter/foundation.dart';

class StreamListenable extends ChangeNotifier {
  final Stream _stream;
  late final StreamSubscription _subscription;

  StreamListenable(this._stream) {
    _subscription = _stream.listen((_) => notifyListeners());
  }

  @override
  void dispose() {
    _subscription.cancel();
    super.dispose();
  }
}

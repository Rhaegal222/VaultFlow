import 'package:kmsmobile/features/debug/domain/entities/location_debug_info.dart';
import 'package:kmsmobile/features/debug/domain/repositories/location_debug_repository.dart';

class WatchLocationDebugInfo {
  final LocationDebugRepository repository;

  WatchLocationDebugInfo(this.repository);

  Stream<LocationDebugInfo> call() {
    return repository.locationStream;
  }
}

import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';

abstract class LocationDebugRemoteDataSource {
  Future<void> sendPosition(UserPosition position);
}

class LocationDebugRemoteDataSourceImpl
    implements LocationDebugRemoteDataSource {
  LocationDebugRemoteDataSourceImpl();

  @override
  Future<void> sendPosition(UserPosition position) async {
    // No-op: Timestamp feature removed
  }
}

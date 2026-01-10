import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

abstract class LocationDebugRemoteDataSource {
  Future<void> sendPosition(UserPosition position);
}

class LocationDebugRemoteDataSourceImpl
    implements LocationDebugRemoteDataSource {
  final TimestampRepository _repository;

  LocationDebugRemoteDataSourceImpl({
    required TimestampRepository repository,
  }) : _repository = repository;

  @override
  Future<void> sendPosition(UserPosition position) async {
    await _repository.savePosition(position: position);
  }
}


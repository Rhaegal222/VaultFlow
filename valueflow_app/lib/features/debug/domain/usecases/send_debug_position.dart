import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/location/domain/entities/user_position.dart';
import 'package:kmsmobile/features/debug/domain/repositories/location_debug_repository.dart';

class SendDebugPosition {
  final LocationDebugRepository repository;

  SendDebugPosition(this.repository);

  Future<Either<Failure, void>> call(UserPosition position) {
    return repository.sendPosition(position);
  }
}

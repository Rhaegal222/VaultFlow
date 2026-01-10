import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

class SaveJustification implements UseCase<void, SaveJustificationParams> {
  final TimestampRepository repository;

  SaveJustification(this.repository);

  @override
  Future<Either<Failure, void>> call(SaveJustificationParams params) async {
    return await repository.saveJustification(params.reason);
  }
}

class SaveJustificationParams extends Equatable {
  final String reason;

  const SaveJustificationParams({required this.reason});

  @override
  List<Object?> get props => [reason];
}


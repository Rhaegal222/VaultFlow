import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/features/activities/data/models/activity_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';

abstract class ActivitiesRemoteDataSource {
  Future<PaginatedResult<ActivityModel>> getActivities({
    String? search,
    DateTime? from,
    DateTime? to,
    List<int>? responsabili,
    int? dipendente, // For 'Le Mie Attività' filter
    List<int>? stati,
    List<int>? settori,
    List<int>? aziende,
    List<int>? aziendeEsterne,
    List<int>? tipos,
    List<int>? tipologias,
    bool? ignoreDate,
    String? sort,
    String? cursor,
  });

  Future<ActivitiesBootstrapEntity> getBootstrap();

  Future<ActivityModel> getActivityById(int id);
}


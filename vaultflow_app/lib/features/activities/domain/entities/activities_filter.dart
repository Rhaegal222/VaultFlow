import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/enums/activity_sort.dart';

/// Value object for activity filters
class ActivitiesFilter extends Equatable {
  final String? search;
  final DateTime? from;
  final DateTime? to;
  final List<int> responsabiliIds;
  final int? dipendenteId; // For 'Le Mie Attività' filter (responsible OR team)
  final List<int> statiIds;
  final List<int> settoriIds;
  final List<int> aziendeIds;
  final List<int> aziendeEsterneIds;
  final List<int> tipoIds;
  final List<int> tipologiaIds;
  final ActivitySort sort;
  final bool ignoreDate;

  const ActivitiesFilter({
    this.search,
    this.from,
    this.to,
    this.responsabiliIds = const [],
    this.dipendenteId,
    this.statiIds = const [],
    this.settoriIds = const [],
    this.aziendeIds = const [],
    this.aziendeEsterneIds = const [],
    this.tipoIds = const [],
    this.tipologiaIds = const [],
    this.sort = ActivitySort.newest,
    this.ignoreDate = false,
  });

  bool get hasActiveFilters =>
      search != null && search!.isNotEmpty ||
      responsabiliIds.isNotEmpty ||
      statiIds.isNotEmpty ||
      settoriIds.isNotEmpty ||
      aziendeIds.isNotEmpty ||
      aziendeEsterneIds.isNotEmpty ||
      tipoIds.isNotEmpty ||
      tipologiaIds.isNotEmpty;

  ActivitiesFilter copyWith({
    String? search,
    bool clearSearch = false,
    DateTime? from,
    bool clearFrom = false,
    DateTime? to,
    bool clearTo = false,
    List<int>? responsabiliIds,
    int? dipendenteId,
    bool clearDipendente = false,
    List<int>? statiIds,
    List<int>? settoriIds,
    List<int>? aziendeIds,
    List<int>? aziendeEsterneIds,
    List<int>? tipoIds,
    List<int>? tipologiaIds,
    ActivitySort? sort,
    bool? ignoreDate,
  }) {
    return ActivitiesFilter(
      search: clearSearch ? null : (search ?? this.search),
      from: clearFrom ? null : (from ?? this.from),
      to: clearTo ? null : (to ?? this.to),
      responsabiliIds: responsabiliIds ?? this.responsabiliIds,
      dipendenteId:
          clearDipendente ? null : (dipendenteId ?? this.dipendenteId),
      statiIds: statiIds ?? this.statiIds,
      settoriIds: settoriIds ?? this.settoriIds,
      aziendeIds: aziendeIds ?? this.aziendeIds,
      aziendeEsterneIds: aziendeEsterneIds ?? this.aziendeEsterneIds,
      tipoIds: tipoIds ?? this.tipoIds,
      tipologiaIds: tipologiaIds ?? this.tipologiaIds,
      sort: sort ?? this.sort,
      ignoreDate: ignoreDate ?? this.ignoreDate,
    );
  }

  static const empty = ActivitiesFilter();

  @override
  List<Object?> get props => [
        search,
        from,
        to,
        responsabiliIds,
        dipendenteId,
        statiIds,
        settoriIds,
        aziendeIds,
        aziendeEsterneIds,
        tipoIds,
        tipologiaIds,
        sort,
        ignoreDate,
      ];
}


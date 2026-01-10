import 'package:dartz/dartz.dart';
import 'package:flutter/foundation.dart';
import 'package:drift/drift.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/position_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/models/position_model.dart';
import 'package:vaultflow_app/features/timestamp/data/models/timestamp_model.dart';
import 'package:vaultflow_app/features/timestamp/data/models/timestamp_state_model.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/validate_timestamp_start.dart';

class TimestampRepositoryImpl implements TimestampRepository {
  final TimestampRemoteDataSource remoteDataSource;
  final PositionRemoteDataSource positionRemoteDataSource;
  final TimestampLocalDataSource localDataSource;
  final ConnectivityAdapter connectivity;
  final AuthRepository authRepository;
  final LogMessageUseCase _logger;

  /// In-memory cache for state to prevent rapid-fire requests from different components
  TimestampState? _inMemoryCachedState;
  DateTime? _lastStateFetchTime;
  int? _lastStateUserId;
  static const Duration _inMemoryThrottling = Duration(seconds: 10);

  TimestampRepositoryImpl({
    required this.remoteDataSource,
    required this.positionRemoteDataSource,
    required this.localDataSource,
    required this.connectivity,
    required this.authRepository,
    required LogMessageUseCase logger,
  }) : _logger = logger;

  @override
  Future<Either<Failure, TimestampState>> getState(
      {bool forceOffline = false, bool forceRefresh = false}) async {
    final currentUser = authRepository.currentUser;
    final userIdStr = currentUser?.id;
    final userId = userIdStr != null ? int.tryParse(userIdStr) : null;

    // Check in-memory throttle FIRST before hitting network or DB
    final now = DateTime.now();
    if (!forceRefresh &&
        !forceOffline &&
        _inMemoryCachedState != null &&
        _lastStateUserId == userId &&
        _lastStateFetchTime != null &&
        now.difference(_lastStateFetchTime!) < _inMemoryThrottling) {
      _logger.debug('Returning in-memory cached state (throttled)',
          tag: 'TimestampRepository');
      return Right(_inMemoryCachedState!);
    }

    Future<Either<Failure, TimestampState>> tryLoadFromCache(
        String errorMsg) async {
      if (userId == null) {
        return Left(
            NetworkFailure('$errorMsg (No cached user data available)'));
      }
      try {
        final cachedState = await _getCachedState(userId);
        if (cachedState != null) {
          _updateInMemoryCache(cachedState, userId);
          return Right(cachedState);
        }
      } catch (e) {
        _logger.error('Failed to load cache in fallback',
            tag: 'TimestampRepository', error: e);
      }
      return Left(NetworkFailure('$errorMsg (No local data found)'));
    }

    try {
      // If forceOffline is true or no connectivity, skip network
      if (forceOffline || !await connectivity.hasConnectivity()) {
        return tryLoadFromCache('timestamp_error_noConnection');
      }

      // Online: Fetch from API and cache
      final stateModel =
          await remoteDataSource.getState(forceRefresh: forceRefresh);

      if (userId != null) {
        await _cacheState(stateModel, userId);
        final cachedState = await _getCachedState(userId);
        if (cachedState != null) {
          final domainState = TimestampState(
            dailyTimestamps: cachedState.dailyTimestamps,
            activeTimestamp: cachedState.activeTimestamp,
            isOffline: false,
            anomalyPercentage: stateModel.anomalyPercentage,
            requiredJustification: stateModel.requiredJustification,
            timestampToJustify: stateModel.timestampToJustify,
            dailyUpdate: stateModel.dailyUpdate,
            weeklySchedule: stateModel.weeklySchedule,
          );
          _updateInMemoryCache(domainState, userId);
          return Right(domainState);
        }
      }

      _updateInMemoryCache(stateModel, userId);
      return Right(stateModel);
    } on NetworkException catch (e) {
      _logger.warning(
          'NetworkException in getState, falling back to cache: ${e.message}');
      return tryLoadFromCache('timestamp_error_connectionError');
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      _logger.error('Unexpected error in getState',
          tag: 'TimestampRepository', error: e, stackTrace: stackTrace);
      if (kDebugMode) {
        return Left(ServerFailure("Unexpected error: $e\n$stackTrace"));
      }
      return const Left(ServerFailure("timestamp_error_generic"));
    }
  }

  Future<void> _cacheState(TimestampStateModel state, int userId) async {
    try {
      // 1. Cache daily timestamps
      final serverIds = <int>{};
      for (final ts in state.dailyTimestamps) {
        if (ts is TimestampModel) {
          serverIds.add(ts.id);
          final companion = TimestampSyncCompanion(
            serverId: Value(ts.id),
            fkUtente: Value(userId),
            start: Value(ts.start),
            end: Value(ts.end),
            tipoId: Value(ts.type.id),
            syncStatus: const Value('synced'),
            syncedAt: Value(DateTime.now()),
          );

          // Check if exists by serverId
          final existing = await localDataSource.getTimestampByServerId(ts.id);
          if (existing != null) {
            await localDataSource.updateTimestamp(existing.id, companion);
          } else {
            await localDataSource.saveTimestamp(companion);
          }
        }
      }

      // 1.1 Prune local synced timestamps that are NOT in the server response (for today)
      final today = DateTime.now();
      final startOfDay = DateTime(today.year, today.month, today.day);
      final endOfDay = startOfDay.add(const Duration(days: 1));

      final localDaily = await localDataSource.getMarcatempiInRange(
          start: startOfDay, end: endOfDay);

      for (final local in localDaily) {
        if (local.fkUtente == userId &&
            local.syncStatus == 'synced' &&
            local.serverId != null &&
            !serverIds.contains(local.serverId)) {
          _logger.info(
            '🗑️ Pruning local timestamp ${local.id} (server: ${local.serverId}) as it is missing from server response.',
            tag: 'TimestampRepository',
            loggerName: 'Timestamp',
          );
          await localDataSource.deleteTimestamp(local.id);
        }
      }

      // 2. Cache active timestamp if any
      if (state.activeTimestamp != null &&
          state.activeTimestamp is TimestampModel) {
        final active = state.activeTimestamp as TimestampModel;
        final companion = TimestampSyncCompanion(
          serverId: Value(active.id),
          fkUtente: Value(userId),
          start: Value(active.start),
          end: const Value(null), // Force null end for active timestamp
          tipoId: Value(active.type.id),
          syncStatus: const Value('synced'),
          syncedAt: Value(DateTime.now()),
        );

        final existing =
            await localDataSource.getTimestampByServerId(active.id);
        if (existing != null) {
          await localDataSource.updateTimestamp(existing.id, companion);
        } else {
          await localDataSource.saveTimestamp(companion);
        }
      } else {
        // Server says NO active timestamp.
        final localActive = await localDataSource.getActiveTimestamp();
        if (localActive != null && localActive.syncStatus == 'synced') {
          _logger.info(
            '⚠️ Server reports no active timestamp, but found local synced active (id: ${localActive.id}). Deleting local active to sync state.',
            tag: 'TimestampRepository',
            loggerName: 'Timestamp',
          );
          await localDataSource.deleteTimestamp(localActive.id);
        }
      }
    } catch (e) {
      _logger.error(
        'Failed to cache state: $e',
        tag: 'TimestampRepository',
        error: e,
        loggerName: 'Timestamp',
      );
    }
  }

  Future<TimestampState?> _getCachedState(int userId) async {
    try {
      final activeData = await localDataSource.getActiveTimestamp();
      Timestamp? activeTimestamp;
      if (activeData != null) {
        activeTimestamp = Timestamp(
          id: activeData.serverId ?? activeData.id,
          start: activeData.start,
          end: activeData.end,
          type: TimestampType.fromId(activeData.tipoId),
        );
      }

      if (activeTimestamp == null) {
        final pendingData = await localDataSource.getPendingMarcatempi();
        final pendingStart = pendingData
            .where((t) =>
                (t.end == null || t.end == t.start) &&
                t.syncStatus == 'pending_start')
            .toList();

        if (pendingStart.isNotEmpty) {
          pendingStart
              .sort((a, b) => b.start.compareTo(a.start)); // Most recent first
          final mostRecent = pendingStart.first;
          activeTimestamp = Timestamp(
            id: mostRecent.serverId ?? mostRecent.id,
            start: mostRecent.start,
            end: mostRecent.end,
            type: TimestampType.fromId(mostRecent.tipoId),
          );
        }
      }

      final today = DateTime.now();
      final startOfDay = DateTime(today.year, today.month, today.day);
      final endOfDay = startOfDay.add(const Duration(days: 1));

      final dailyData = await localDataSource.getMarcatempiInRange(
          start: startOfDay, end: endOfDay);

      final dailyTimestamps = dailyData
          .map((d) => Timestamp(
                id: d.serverId ?? d.id,
                start: d.start,
                end: d.end,
                type: TimestampType.fromId(d.tipoId),
              ))
          .toList();

      return TimestampState(
        activeTimestamp: activeTimestamp,
        dailyTimestamps: dailyTimestamps,
        isOffline: true,
        anomalyPercentage: 0,
      );
    } catch (e) {
      _logger.error(
        'Failed to get cached state: $e',
        tag: 'TimestampRepository',
        error: e,
        loggerName: 'Timestamp',
      );
      return null;
    }
  }

  void _updateInMemoryCache(TimestampState state, int? userId) {
    _inMemoryCachedState = state;
    _lastStateFetchTime = DateTime.now();
    _lastStateUserId = userId;
  }

  @override
  Future<Either<Failure, TimestampState>> startTimestamp({
    UserPosition? position,
    bool forceOffline = false,
  }) async {
    try {
      // 1. Controllo preliminare: se è null, blocchiamo tutto subito.
      if (position == null) {
        return const Left(
            ValidationFailure('Position is required to start timestamp'));
      }

      if (await connectivity.hasConnectivity() && !forceOffline) {
        // Online: Start via API
        final posModel = PositionModel.fromEntity(position);
        final state = await remoteDataSource.startTimestamp(posModel);

        final currentUser = authRepository.currentUser;
        final userId =
            currentUser?.id != null ? int.tryParse(currentUser!.id) : null;
        if (userId != null) {
          await _cacheState(state, userId);
        }

        _updateInMemoryCache(state, userId);
        return Right(state);
      } else {
        // Offline: Queue for sync
        final currentUser = authRepository.currentUser;
        final userIdStr = currentUser?.id;
        final userId = userIdStr != null ? int.tryParse(userIdStr) : null;

        if (userId == null) {
          return const Left(
              ValidationFailure('User ID not available for offline timestamp'));
        }

        final now = DateTime.now();
        final companion = TimestampSyncCompanion(
          fkUtente: Value(userId),
          start: Value(now),
          syncStatus: const Value('pending_start'),
          createdAt: Value(now),
        );

        final id = await localDataSource.saveTimestamp(companion);

        final posCompanion = TimestampPositionCompanion(
          timestampId: Value(id),
          latitude: Value(position.latitude),
          longitude: Value(position.longitude),
          accuracy: Value(position.accuracy),
          timestamp: Value(position.timestamp),
          isMocked: Value(position.isMocked),
          syncStatus: const Value('pending'),
          createdAt: Value(now),
        );
        await localDataSource.savePosition(posCompanion);

        return Right(TimestampState(
          activeTimestamp: Timestamp(
            id: id,
            start: now,
            type: TimestampType.work,
          ),
          dailyTimestamps: const [],
          anomalyPercentage: 0,
        ));
      }
    } on NetworkException catch (e) {
      if (position == null) {
        return const Left(
            ValidationFailure('Position is required to start timestamp'));
      }

      final currentUser = authRepository.currentUser;
      final userIdStr = currentUser?.id;
      final userId = userIdStr != null ? int.tryParse(userIdStr) : null;

      if (userId == null) {
        return const Left(
            ValidationFailure('User ID not available for offline timestamp'));
      }

      try {
        final now = DateTime.now();
        final companion = TimestampSyncCompanion(
          fkUtente: Value(userId),
          start: Value(now),
          syncStatus: const Value('pending_start'),
          createdAt: Value(now),
        );

        final id = await localDataSource.saveTimestamp(companion);

        final posCompanion = TimestampPositionCompanion(
          timestampId: Value(id),
          latitude: Value(position.latitude),
          longitude: Value(position.longitude),
          accuracy: Value(position.accuracy),
          timestamp: Value(position.timestamp),
          isMocked: Value(position.isMocked),
          syncStatus: const Value('pending'),
          createdAt: Value(now),
        );
        await localDataSource.savePosition(posCompanion);

        GetIt.I<SystemHealthCubit>().reportIssue('server_unreachable');

        return Right(TimestampState(
          activeTimestamp: Timestamp(
            id: id,
            start: now,
            type: TimestampType.work,
          ),
          dailyTimestamps: const [],
          anomalyPercentage: 0,
        ));
      } catch (offlineError) {
        _logger.error('❌ Offline fallback failed',
            error: offlineError, tag: 'TimestampRepository');
        return Left(BusinessFailure(
          'Network error and offline save failed: ${e.message}',
          code: e.message,
          uiMessageKey: 'timestamp_error_offline_save_failed',
        ));
      }
    } on ServerException catch (e) {
      _logger.error('ServerException: ${e.message}',
          tag: 'TimestampRepository');
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      _logger.error('Unexpected error',
          tag: 'TimestampRepository', error: e, stackTrace: stackTrace);
      if (kDebugMode) {
        return Left(ServerFailure('Unexpected error: $e\n$stackTrace'));
      }
      return const Left(ServerFailure("Errore imprevisto."));
    }
  }

  @override
  Future<Either<Failure, TimestampState>> stopTimestamp({
    UserPosition? position,
    String? justification,
    bool forceOffline = false,
  }) async {
    try {
      if (position == null) {
        return const Left(
            ValidationFailure('Position is required to stop timestamp'));
      }

      final activeLocal = await localDataSource.getActiveTimestamp();
      final isLocalOnly = activeLocal != null &&
          (activeLocal.syncStatus == 'pending_start' ||
              activeLocal.serverId == null);

      if (await connectivity.hasConnectivity() &&
          !isLocalOnly &&
          !forceOffline) {
        try {
          // FIX: Usiamo position
          final posModel = PositionModel.fromEntity(position);

          final state = await remoteDataSource.stopTimestamp(
            posModel,
            justification: justification,
          );

          final currentUser = authRepository.currentUser;
          final userId =
              currentUser?.id != null ? int.tryParse(currentUser!.id) : null;
          if (userId != null) {
            await _cacheState(state, userId);
          }

          _updateInMemoryCache(state, userId);
          return Right(state);
        } on BusinessRuleException catch (e) {
          if (e.code == 'TIME_ENTRY_DURATION_TOO_SHORT' &&
              activeLocal != null) {
            _logger.warning(
              '⚠️ Durata troppo breve. Server eliminato. Cancello locale.',
              tag: 'TimestampRepository',
            );
            await localDataSource.deleteTimestamp(activeLocal.id);
            return Left(BusinessFailure(e.message,
                code: e.code, uiMessageKey: e.uiMessageKey));
          }
          return Left(BusinessFailure(e.message,
              code: e.code, uiMessageKey: e.uiMessageKey));
        } on ServerException catch (e) {
          if (activeLocal != null && e.statusCode == 404) {
            await localDataSource.deleteTimestamp(activeLocal.id);
            return const Right(TimestampState(
                activeTimestamp: null,
                dailyTimestamps: [],
                anomalyPercentage: 0));
          }
          if (e.statusCode == 422 || e.statusCode == 409) {
            return Left(BusinessFailure(e.message));
          }
          rethrow;
        }
      } else {
        // OFFLINE
        return await _handleOfflineStop(
          activeLocal: activeLocal,
          position: position,
          justification: justification,
          errorSource: 'Offline Mode',
        );
      }
    } on NetworkException catch (e) {
      // FALLBACK
      final activeLocal = await localDataSource.getActiveTimestamp();
      return await _handleOfflineStop(
        activeLocal: activeLocal,
        position: position!,
        justification: justification,
        errorSource: 'Network Exception: ${e.message}',
      );
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure('Unexpected error: $e\n$stackTrace'));
      }
      return const Left(ServerFailure("Errore imprevisto."));
    }
  }

  /// Helper per gestire lo stop offline/fallback in modo unificato
  Future<Either<Failure, TimestampState>> _handleOfflineStop({
    required TimestampData? activeLocal,
    required UserPosition position,
    String? justification,
    required String errorSource,
  }) async {
    try {
      if (activeLocal == null) {
        return const Left(BusinessFailure(
          'Impossibile fermare: nessun marcatempo locale attivo.',
          uiMessageKey: 'timestamp_error_offline_stop_failed',
        ));
      }

      final now = DateTime.now();

      // 15-MINUTE RULE: Cancellazione locale se troppo breve
      final duration = now.difference(activeLocal.start);
      if (duration.inMinutes < 15) {
        _logger.info(
          '⏱️ Durata < 15m in $errorSource. Cancellazione fisica record locale.',
          tag: 'TimestampRepository',
          loggerName: 'Timestamp',
        );
        await localDataSource.deleteTimestamp(activeLocal.id);

        return const Right(TimestampState(
          activeTimestamp: null,
          dailyTimestamps: [],
          anomalyPercentage: 0,
        ));
      }

      // Aggiornamento timestamp
      final companion = TimestampSyncCompanion(
        end: Value(now),
        syncStatus: Value(activeLocal.syncStatus == 'pending_start'
            ? 'pending_both'
            : 'pending_stop'),
      );
      await localDataSource.updateTimestamp(activeLocal.id, companion);

      // Salvataggio posizione
      final posCompanion = TimestampPositionCompanion(
        timestampId: Value(activeLocal.id),
        latitude: Value(position.latitude),
        longitude: Value(position.longitude),
        accuracy: Value(position.accuracy),
        timestamp: Value(position.timestamp),
        isMocked: Value(position.isMocked),
        syncStatus: const Value('pending'),
        createdAt: Value(now),
      );
      await localDataSource.savePosition(posCompanion);

      if (justification != null) {
        final justCompanion = TimestampJustificationCompanion(
          fkTimestamp: Value(activeLocal.id),
          descrizione: Value(justification),
          tipo: const Value('GENERICO'),
          syncStatus: const Value('pending'),
          createdAt: Value(now),
        );
        await localDataSource.saveJustification(justCompanion);
      }

      if (errorSource.contains('Network Exception')) {
        GetIt.I<SystemHealthCubit>().reportIssue('server_unreachable');
      }

      // Se eravamo online ma è un "local only", proviamo sync silenzioso
      if (await connectivity.hasConnectivity()) {
        syncPendingTimestamps();
      }

      return const Right(TimestampState(
        activeTimestamp: null,
        dailyTimestamps: [],
        anomalyPercentage: 0,
      ));
    } catch (e) {
      _logger.error('❌ Errore stop offline ($errorSource): $e',
          tag: 'TimestampRepository');
      return Left(BusinessFailure(
        'Errore salvataggio locale: ${e.toString()}',
        uiMessageKey: 'timestamp_error_offline_fallback_failed',
      ));
    }
  }

  @override
  Future<Either<Failure, void>> saveJustification(String reason) async {
    try {
      if (await connectivity.hasConnectivity()) {
        await remoteDataSource.saveJustification(reason);
        return const Right(null);
      } else {
        final active = await localDataSource.getActiveTimestamp();
        if (active != null) {
          final justCompanion = TimestampJustificationCompanion(
            fkTimestamp: Value(active.id),
            descrizione: Value(reason),
            tipo: const Value('GENERICO'),
            syncStatus: const Value('pending'),
            createdAt: Value(DateTime.now()),
          );
          await localDataSource.saveJustification(justCompanion);
          return const Right(null);
        }
        return const Left(ValidationFailure('Nessun timestamp attivo'));
      }
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure('Unexpected: $e\n$stackTrace'));
      }
      return const Left(ServerFailure("Errore imprevisto."));
    }
  }

  @override
  Future<Either<Failure, void>> savePosition({
    required UserPosition position,
  }) async {
    try {
      if (!await connectivity.hasConnectivity()) {
        await _savePositionLocally(position);
        return const Right(null);
      }

      try {
        // FIX: Usare PositionModel.fromEntity invece di fromGeolocator (che non c'entra niente qui)
        final posModel = PositionModel.fromEntity(position);
        await positionRemoteDataSource.savePosition(posModel);
        return const Right(null);
      } on NetworkException {
        _logger.warning('API fallita, salvataggio locale fallback',
            tag: 'TimestampRepository');
        await _savePositionLocally(position);
        return const Right(null);
      } on ServerException catch (e) {
        _logger.info('Server ha rifiutato la posizione: ${e.message}',
            tag: 'TimestampRepository');
        return Left(ServerFailure(e.message));
      }
    } catch (e, stackTrace) {
      _logger.error('Errore savePosition',
          error: e, stackTrace: stackTrace, tag: 'TimestampRepository');
      return const Left(
          ServerFailure("Errore imprevisto salvataggio posizione."));
    }
  }

  Future<void> _savePositionLocally(UserPosition position) async {
    final active = await localDataSource.getActiveTimestamp();
    if (active != null) {
      final posCompanion = TimestampPositionCompanion(
        timestampId: Value(active.id),
        latitude: Value(position.latitude),
        longitude: Value(position.longitude),
        accuracy: Value(position.accuracy),
        timestamp: Value(position.timestamp),
        isMocked: Value(position.isMocked),
        syncStatus: const Value('pending'),
        createdAt: Value(DateTime.now()),
      );
      await localDataSource.savePosition(posCompanion);
    }
  }

  @override
  Future<Either<Failure, ValidationResult>> validateTimestampStart() async {
    return Right(ValidationResult.allowed());
  }

  @override
  Future<Either<Failure, OfflineStatus>> getOfflineStatus() async {
    try {
      final pendingTimestamps = await localDataSource.countPendingMarcatempi();
      final pendingPositions = await localDataSource.countPendingPositions();
      final pendingJustifications =
          await localDataSource.countPendingJustifications();

      return Right(OfflineStatus(
        pendingTimestamps: pendingTimestamps,
        pendingPositions: pendingPositions,
        pendingJustifications: pendingJustifications,
        hasPendingOperations: pendingTimestamps > 0 ||
            pendingPositions > 0 ||
            pendingJustifications > 0,
      ));
    } catch (e) {
      return const Left(ServerFailure("Errore status offline"));
    }
  }

  @override
  Future<Either<Failure, int>> syncPendingTimestamps() async {
    if (!await connectivity.hasConnectivity()) {
      return const Left(NetworkFailure('No internet connection'));
    }

    int totalSynced = 0;

    try {
      final pendingTimestamps = await localDataSource.getPendingMarcatempi();

      if (pendingTimestamps.isEmpty) {
        return Right(totalSynced);
      }

      final marcatempiPayload = <Map<String, dynamic>>[];
      final positionIdsToSync = <int>[];
      final justificationIdsToSync = <int>[];

      for (final ts in pendingTimestamps) {
        final positions = await localDataSource.getPositionsByTimestamp(ts.id);
        positions.sort((a, b) => a.timestamp.compareTo(b.timestamp));

        Map<String, dynamic>? posStart;
        Map<String, dynamic>? posEnd;

        if (positions.isNotEmpty) {
          final first = positions.first;
          posStart = _mapPositionToSync(first);
          positionIdsToSync.add(first.id);

          if (positions.length > 1) {
            final last = positions.last;
            posEnd = _mapPositionToSync(last);
            positionIdsToSync.add(last.id);
          } else if (ts.end != null) {
            posEnd = _mapPositionToSync(first);
          }
        }

        final errorLogs = await localDataSource.getErrorLogsForTimestamp(ts.id);
        final errorLogMap = errorLogs.isNotEmpty
            ? {
                'operation': errorLogs.first.operation,
                'error_message': errorLogs.first.errorMessage,
                'error_code': errorLogs.first.errorCode,
                'timestamp':
                    _formatTimestampWithMillis(errorLogs.first.timestamp),
                'retry_count': errorLogs.first.retryCount,
              }
            : {
                'operation': 'sync',
                'error_message': null,
                'error_code': null,
                'timestamp': _formatTimestampWithMillis(DateTime.now()),
                'retry_count': 0,
              };

        final justifications =
            await localDataSource.getJustificationsByTimestamp(ts.id);
        String? justificationStr;
        if (justifications.isNotEmpty) {
          justificationStr = justifications.first.descrizione;
          justificationIdsToSync.add(justifications.first.id);
        }

        String syncStatus;
        if (ts.end == null || ts.end == ts.start) {
          syncStatus = 'pending_start';
        } else if (ts.serverId != null) {
          syncStatus = 'pending_stop';
        } else {
          syncStatus = 'pending_both';
        }

        final payload = {
          'local_id': ts.id,
          'sync_status': syncStatus,
          'start': ts.start.toUtc().toIso8601String(),
          'fk_tipo': ts.tipoId,
          'tipo_id': ts.tipoId,
          'tipo': {
            'id': ts.tipoId,
            'description': TimestampType.fromId(ts.tipoId).apiValue,
            'descrizione': TimestampType.fromId(ts.tipoId).apiValue,
          },
          'error_log': errorLogMap,
          'position_start': posStart,
        };

        if (justificationStr != null) {
          payload['giustificazione'] = justificationStr;
        }

        if (ts.end != null) {
          payload['end'] = ts.end!.toUtc().toIso8601String();
        }
        if (ts.serverId != null) {
          payload['server_id'] = ts.serverId;
        }
        if (posEnd != null) {
          payload['position_end'] = posEnd;
        }

        marcatempiPayload.add(payload);
      }

      final response = await remoteDataSource.syncMarcatempi(marcatempiPayload);

      if (response['synced'] != null) {
        final syncedList = response['synced'] as List;
        for (final item in syncedList) {
          if (item is Map && item['local_id'] != null) {
            final localId = item['local_id'] as int;
            final serverId = item['server_id'] as int?;

            if (serverId != null) {
              await localDataSource.updateServerId(localId, serverId);
              await localDataSource.updateTimestamp(
                localId,
                TimestampSyncCompanion(
                  syncStatus: const Value('synced'),
                  syncedAt: Value(DateTime.now()),
                ),
              );
            }
          }
        }
        totalSynced = syncedList.length;

        if (positionIdsToSync.isNotEmpty) {
          await localDataSource.updatePosizioniStatusBulk(
              positionIdsToSync, 'synced');
        }
        if (justificationIdsToSync.isNotEmpty) {
          await localDataSource.updateJustificationStatusBulk(
              justificationIdsToSync, 'synced');
        }
      }

      final pendingJustifications =
          await localDataSource.getPendingJustifications();
      final justPayload = <Map<String, dynamic>>[];
      final justIds = <int>[];

      for (final just in pendingJustifications) {
        final ts = await localDataSource.getTimestampById(just.fkTimestamp);
        if (ts != null && ts.serverId != null) {
          justPayload.add({
            'local_id': just.id,
            'marcatempo_server_id': ts.serverId,
            'descrizione': just.descrizione,
            'timestamp': just.createdAt.toUtc().toIso8601String(),
          });
          justIds.add(just.id);
        }
      }

      if (justPayload.isNotEmpty) {
        await remoteDataSource.syncGiustificazioni(justPayload);
        if (response['synced'] != null) {
          await localDataSource.updateJustificationStatusBulk(
              justIds, 'synced');
          totalSynced += justIds.length;
        }
      }

      final pendingPositions = await localDataSource.getPendingPositions();
      final posPayload = <Map<String, dynamic>>[];
      final posIds = <int>[];

      for (final pos in pendingPositions) {
        final ts = await localDataSource.getTimestampById(pos.timestampId);
        if (ts != null && ts.serverId != null) {
          posPayload.add({
            'local_id': pos.id,
            'marcatempo_server_id': ts.serverId,
            'latitude': pos.latitude,
            'longitude': pos.longitude,
            'accuracy': pos.accuracy,
            'altitude': pos.altitude,
            'altitude_accuracy': pos.altitudeAccuracy,
            'heading': pos.heading,
            'heading_accuracy': null,
            'speed': pos.speed,
            'speed_accuracy': null,
            'is_mocked': pos.isMocked,
            'timestamp': pos.timestamp.toUtc().toIso8601String(),
          });
          posIds.add(pos.id);
        }
      }

      if (posPayload.isNotEmpty) {
        final response = await remoteDataSource.syncPosizioni(posPayload);
        if (response['synced'] != null) {
          await localDataSource.updatePosizioniStatusBulk(posIds, 'synced');
          totalSynced += posIds.length;
        }
      }

      return Right(totalSynced);
    } catch (e, stackTrace) {
      _logger.error('Sync error',
          error: e, stackTrace: stackTrace, tag: 'TimestampRepository');
      return const Left(ServerFailure("Errore durante la sincronizzazione."));
    }
  }

  Map<String, dynamic> _mapPositionToSync(TimestampPositionData pos) {
    return {
      'latitude': pos.latitude,
      'longitude': pos.longitude,
      'accuracy': pos.accuracy,
      'altitude': pos.altitude,
      'altitude_accuracy': pos.altitudeAccuracy,
      'heading': pos.heading,
      'heading_accuracy': null,
      'speed': pos.speed,
      'speed_accuracy': null,
      'is_mocked': pos.isMocked,
      'timestamp': pos.timestamp.toUtc().toIso8601String(),
    };
  }

  String _formatTimestampWithMillis(DateTime dt) {
    final utc = dt.toUtc();
    final millisStr = utc.millisecond.toString().padLeft(3, '0');
    return '${utc.year.toString().padLeft(4, '0')}-'
        '${utc.month.toString().padLeft(2, '0')}-'
        '${utc.day.toString().padLeft(2, '0')}T'
        '${utc.hour.toString().padLeft(2, '0')}:'
        '${utc.minute.toString().padLeft(2, '0')}:'
        '${utc.second.toString().padLeft(2, '0')}.'
        '${millisStr}Z';
  }
}


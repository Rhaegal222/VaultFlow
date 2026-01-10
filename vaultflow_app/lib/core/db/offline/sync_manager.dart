import 'dart:async';
import 'dart:convert';
import 'package:dio/dio.dart';
import 'package:drift/drift.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/offline/sync_queue_table.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

part 'sync_manager.g.dart';

@DriftAccessor(tables: [SyncQueue])
class SyncManager extends DatabaseAccessor<AppDatabase>
    with _$SyncManagerMixin {
  final ConnectivityAdapter connectivity;
  final Dio dio;
  final LogMessageUseCase logger;
  static const _source = 'SyncManager';
  static const int maxRetries = 5;

  SyncManager(super.db,
      {required this.connectivity, required this.dio, required this.logger});

  /// Enqueues a request to be executed when online.
  Future<void> enqueue({
    required String url,
    required String method,
    required String feature,
    Map<String, dynamic>? body,
    Map<String, dynamic>? headers,
  }) async {
    await into(syncQueue).insert(SyncQueueCompanion(
      url: Value(url),
      method: Value(method),
      feature: Value(feature),
      body: Value(body != null ? jsonEncode(body) : null),
      headers: Value(headers != null ? jsonEncode(headers) : null),
      status: const Value('pending'),
      createdAt: Value(DateTime.now()),
    ));
    logger.info('Request enqueued for $feature: $method $url [$_source]');

    // Try to process immediately if online
    if (await connectivity.hasConnectivity()) {
      processQueue();
    }
  }

  /// Processes pending requests in the queue.
  Future<void> processQueue() async {
    if (!await connectivity.hasConnectivity()) return;

    final pending = await (select(syncQueue)
          ..where((t) => t.status.equals('pending'))
          ..orderBy([(t) => OrderingTerm(expression: t.createdAt)]))
        .get();

    if (pending.isEmpty) return;

    logger.info('Processing ${pending.length} pending requests... [$_source]');

    for (final req in pending) {
      try {
        await _executeRequest(req);
        await (delete(syncQueue)..where((t) => t.id.equals(req.id))).go();
        logger.info('Request ${req.id} synced successfully [$_source]');
      } catch (e, st) {
        logger.error('Failed to sync request ${req.id}: $e [$_source]',
            error: e, stackTrace: st);
        final nextRetryCount = req.retryCount + 1;
        final shouldFail = nextRetryCount >= SyncManager.maxRetries;

        if (shouldFail) {
          logger.error(
              'Request ${req.id} failed permanently after ${SyncManager.maxRetries} attempts [$_source]');
        }

        await (update(syncQueue)..where((t) => t.id.equals(req.id))).write(
          SyncQueueCompanion(
            retryCount: Value(nextRetryCount),
            error: Value(e.toString()),
            status: shouldFail ? const Value('failed') : const Value('pending'),
          ),
        );
      }
    }
  }

  Future<void> _executeRequest(SyncQueueData req) async {
    final options = Options(
      method: req.method,
      headers: req.headers != null ? jsonDecode(req.headers!) : null,
    );

    final data = req.body != null ? jsonDecode(req.body!) : null;

    await dio.request(
      req.url,
      data: data,
      options: options,
    );
  }

  /// Starts listening to connectivity changes to trigger sync.
  void start() {
    connectivity.stream
        .map((state) => state.hasNetwork)
        .listen((hasConnection) {
      if (hasConnection) {
        processQueue();
      }
    });
  }
}


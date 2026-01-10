import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';

/// Subscription configuration for an event
class ReverbEventSubscription {
  final String event;
  final void Function(dynamic data) onEvent;

  ReverbEventSubscription({
    required this.event,
    required this.onEvent,
  });
}

/// Mixin to handle Reverb subscriptions and highlighting in State classes.
mixin ReverbSubscriptionMixin<T extends StatefulWidget> on State<T> {
  String? _subscribedChannel;
  final Set<int> _highlightedIds = {};

  /// Current set of highlighted item IDs
  Set<int> get highlightedIds => _highlightedIds;

  /// Subscribe to the current user's private channel with a list of event listeners.
  /// Handles redundant subscription checking and old channel cleanup.
  void subscribeToUserChannel(List<ReverbEventSubscription> subscriptions) {
    final userProfileCubit = GetIt.I<UserProfileCubit>();
    final state = userProfileCubit.state;

    if (state is UserProfileLoaded) {
      final userId = state.user.id.toString();
      final newChannel = 'users.$userId';

      // Avoid redundant subscriptions
      if (_subscribedChannel == newChannel) return;

      // Clean up previous if any
      unsubscribeFromReverbEvents();

      _subscribedChannel = newChannel;
      final reverbClient = GetIt.I<ReverbClient>();

      debugPrint(
          '[ReverbSubscriptionMixin] Subscribing to channel: $_subscribedChannel');

      for (final sub in subscriptions) {
        reverbClient.listen(
          _subscribedChannel!,
          sub.event,
          sub.onEvent,
          isPrivate: true,
        );
      }
    }
  }

  /// Unsubscribe from the current channel.
  /// Should be called in [dispose].
  void unsubscribeFromReverbEvents() {
    if (_subscribedChannel != null) {
      debugPrint(
          '[ReverbSubscriptionMixin] Leaving channel: $_subscribedChannel');
      GetIt.I<ReverbClient>().leave(_subscribedChannel!);
      _subscribedChannel = null;
    }
  }

  /// Standard parser to extract an ID (int) from dynamic event data.
  int? parseIdFromData(dynamic data, String key) {
    if (data is Map<String, dynamic> && data[key] != null) {
      return data[key] is int
          ? data[key] as int
          : int.tryParse(data[key].toString());
    }
    return null;
  }

  /// Add an ID to the highlighted set and trigger UI refresh.
  void addHighlight(int? id) {
    if (id != null && mounted) {
      setState(() {
        _highlightedIds.add(id);
      });
    }
  }

  /// Remove an ID from the highlighted set and trigger UI refresh.
  /// Typically called from OnHighlightComplete callback of the HighlightWrapper.
  void removeHighlight(int? id) {
    if (id != null && mounted) {
      setState(() {
        _highlightedIds.remove(id);
      });
    }
  }
}


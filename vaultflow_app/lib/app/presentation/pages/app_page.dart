// lib/app/pages/app_page.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/arrow_up_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/tiled_body.dart';

/// A modern, composition-based scaffold for KMS pages.
///
/// Replaces the legacy inheritance-based `AppPageScaffold`.
class PageScaffold extends StatefulWidget {
  final String? title;
  final Widget? titleWidget;
  final Widget body;
  final bool loading;
  final List<IconButtonSpec>? actions;
  final Widget? floatingActionButton;
  final Future<void> Function()? onRefresh;
  final bool showBackButton;
  final bool resizeToAvoidBottomInset;
  final Color? backgroundColor;
  final Widget? bottomSheet;
  final bool unfocusOnScroll;
  final ScrollController? scrollController;
  final bool bodyOnlyLoading;
  final bool showArrowUp;
  final VoidCallback? onLoadNextPage;
  final String? backRoute;
  final Widget Function(Widget scaffold)? errorListener;

  const PageScaffold({
    super.key,
    this.title,
    this.titleWidget,
    required this.body,
    this.loading = false,
    this.bodyOnlyLoading = false,
    this.actions,
    this.floatingActionButton,
    this.onRefresh,
    this.onLoadNextPage,
    this.showBackButton = true,
    this.resizeToAvoidBottomInset = true,
    this.backgroundColor,
    this.bottomSheet,
    this.unfocusOnScroll = true,
    this.scrollController,
    this.showArrowUp = false,
    this.backRoute,
    this.errorListener,
  });

  @override
  State<PageScaffold> createState() => _PageScaffoldState();
}

class _PageScaffoldState extends State<PageScaffold> {
  late ScrollController _scrollController;
  bool _showScrollToTop = false;
  double _lastScrollOffset = 0.0;
  bool _internalScrollController = false;

  @override
  void initState() {
    super.initState();
    if (widget.scrollController != null) {
      _scrollController = widget.scrollController!;
    } else if (widget.showArrowUp || widget.onLoadNextPage != null) {
      _scrollController = ScrollController();
      _internalScrollController = true;
    } else {
      _scrollController = ScrollController();
      _internalScrollController = true;
    }

    if (widget.onLoadNextPage != null || widget.showArrowUp) {
      _scrollController.addListener(_onScroll);
    }
  }

  void _onScroll() {
    if (!mounted) return;
    if (!_scrollController.hasClients) return;
    final maxScroll = _scrollController.position.maxScrollExtent;
    final currentScroll = _scrollController.offset;
    final delta = MediaQuery.of(context).size.height * 0.25; // 25% threshold

    if (widget.onLoadNextPage != null && maxScroll - currentScroll <= delta) {
      widget.onLoadNextPage?.call();
    }

    if (widget.showArrowUp) {
      final isScrollingUp = currentScroll < _lastScrollOffset;
      final showButton = currentScroll > 300 && isScrollingUp;

      if (showButton != _showScrollToTop) {
        setState(() {
          _showScrollToTop = showButton;
        });
      }
      _lastScrollOffset = currentScroll;
    }
  }

  @override
  void dispose() {
    if (widget.onLoadNextPage != null || widget.showArrowUp) {
      _scrollController.removeListener(_onScroll);
    }
    if (_internalScrollController) {
      _scrollController.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    Widget content = widget.body;

    if (widget.unfocusOnScroll) {
      content = NotificationListener<ScrollStartNotification>(
        onNotification: (n) {
          if (n.dragDetails != null) FocusScope.of(context).unfocus();
          return false;
        },
        child: GestureDetector(
          behavior: HitTestBehavior.translucent,
          onTap: () => FocusScope.of(context).unfocus(),
          child: content,
        ),
      );
    }

    if (widget.onRefresh != null) {
      content = RefreshIndicator(
        onRefresh: widget.onRefresh!,
        child: content,
      );
    }

    // Use AnimatedSwitcher to switch between content and loader
    final bodyContent = widget.loading
        ? Container(
            alignment: Alignment.center,
            child: const CircularProgressIndicator(),
          )
        : content;

    final hasAppBar = widget.title != null || widget.titleWidget != null;

    final scaffold = Scaffold(
      appBar: hasAppBar
          ? ModernAppBar(
              title: widget.title ?? '',
              titleWidget: widget.titleWidget,
              actions: widget.actions ?? [],
              showBackButton: widget.showBackButton,
              backRoute: widget.backRoute,
            )
          : null,
      body: SafeArea(
        // Top safe area: AppBar handles its own SafeArea, so we only need it when there's no AppBar
        top: !hasAppBar,
        bottom: false,
        child: Stack(
          children: [
            AnimatedSwitcher(
              duration: const Duration(milliseconds: 300),
              child: bodyContent,
            ),
            if (widget.showArrowUp &&
                _showScrollToTop &&
                (widget.scrollController != null || _internalScrollController))
              ArrowUpControl.overlay(
                context: context,
                scrollController: _scrollController,
                top: 40,
                alignment: Alignment.topCenter,
              ),
          ],
        ),
      ),
      floatingActionButton: widget.floatingActionButton,
      resizeToAvoidBottomInset: widget.resizeToAvoidBottomInset,
      backgroundColor: widget.backgroundColor,
      bottomSheet: widget.bottomSheet,
    );

    // Wrap with error listener if provided
    return widget.errorListener != null
        ? widget.errorListener!(scaffold)
        : scaffold;
  }
}

/// A specialized [PageScaffold] that uses [TiledPageBody] for content layout.
///
/// This widget combines [PageScaffold] and [TiledPageBody] with standardized
/// styling and padding, ensuring consistent appearance across all tiled pages.
///
/// When [collapseHeaderOnScroll] is true and [header] is provided, the header
/// will automatically hide when scrolling down and reappear when returning to top.
class TiledPageScaffold extends StatelessWidget {
  final String? title;
  final Widget? titleWidget;
  final List<List<Widget>> groups;
  final List<List<Widget>>? header;
  final List<List<Widget>>? footer;
  final bool loading;
  final List<IconButtonSpec>? actions;
  final Widget? floatingActionButton;
  final Future<void> Function()? onRefresh;
  final bool showBackButton;
  final bool resizeToAvoidBottomInset;
  final Color? backgroundColor;
  final Widget? bottomSheet;
  final bool unfocusOnScroll;
  final ScrollController? scrollController;
  final bool showArrowUp;
  final VoidCallback? onLoadNextPage;
  final String? backRoute;
  final bool animate;
  final EdgeInsets? padding;
  final bool collapseHeaderOnScroll;
  final Widget Function(Widget scaffold)? errorListener;

  const TiledPageScaffold({
    super.key,
    this.title,
    this.titleWidget,
    required this.groups,
    this.header,
    this.footer,
    this.loading = false,
    this.actions,
    this.floatingActionButton,
    this.onRefresh,
    this.onLoadNextPage,
    this.showBackButton = true,
    this.resizeToAvoidBottomInset = true,
    this.backgroundColor,
    this.bottomSheet,
    this.unfocusOnScroll = true,
    this.scrollController,
    this.showArrowUp = false,
    this.backRoute,
    this.animate = false,
    this.padding,
    this.collapseHeaderOnScroll = false,
    this.errorListener,
  });

  @override
  Widget build(BuildContext context) {
    // If collapseHeaderOnScroll is true, we move the AppBar into the TiledPageBody header
    // This allows it to scroll away with the content.
    final bool useCollapsibleAppBar =
        collapseHeaderOnScroll && (title != null || titleWidget != null);

    final List<List<Widget>> effectiveHeader = [
      if (useCollapsibleAppBar)
        [
          ModernAppBar(
            title: title ?? '',
            titleWidget: titleWidget,
            actions: actions ?? [],
            showBackButton: showBackButton,
            backRoute: backRoute,
            padding: const EdgeInsets.only(bottom: 0),
          ),
        ],
      ...(header ?? []),
    ];

    return PageScaffold(
      // If using collapsible AppBar, don't pass title/actions to PageScaffold (fixed AppBar)
      title: useCollapsibleAppBar ? null : title,
      titleWidget: useCollapsibleAppBar ? null : titleWidget,
      actions: useCollapsibleAppBar ? null : actions,
      loading: loading,
      floatingActionButton: floatingActionButton,
      onRefresh: onRefresh,
      onLoadNextPage: onLoadNextPage,
      showBackButton: useCollapsibleAppBar ? false : showBackButton,
      resizeToAvoidBottomInset: resizeToAvoidBottomInset,
      backgroundColor: backgroundColor,
      bottomSheet: bottomSheet,
      unfocusOnScroll: unfocusOnScroll,
      scrollController: scrollController,
      showArrowUp: showArrowUp,
      backRoute: backRoute,
      errorListener: errorListener,
      body: TiledPageBody(
        groups: groups,
        header: effectiveHeader,
        footer: footer,
        scrollController: scrollController,
        animate: animate,
        collapseHeaderOnScroll: collapseHeaderOnScroll,
      ),
    );
  }
}


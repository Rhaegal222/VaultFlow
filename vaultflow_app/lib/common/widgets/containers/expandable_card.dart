// base_expandable_card.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/custom_control.dart';

/// Card base espandibile che usa CustomControl per header + contenuto scrollabile.
abstract class ControlExpandableCard extends StatefulWidget {
  /// Se true la card parte espansa.
  final bool initiallyExpanded;

  /// Altezza massima area espansa (se scrollabile).
  final double maxExpandedHeight;

  /// Se true l'area espansa diventa scrollabile.
  final bool scrollable;

  /// Se true mostra la scrollbar.
  final bool showScrollbar;

  /// Padding del contenuto espanso.
  final EdgeInsets contentPadding;

  /// Se true, il CustomControl interno non applicherà la sua decorazione di default.
  final bool wrapWithDecorator;

  const ControlExpandableCard({
    super.key,
    this.initiallyExpanded = false,
    this.maxExpandedHeight = 200,
    this.scrollable = true,
    this.showScrollbar = true,
    this.contentPadding = const EdgeInsets.fromLTRB(16, 0, 16, 16),
    this.wrapWithDecorator = true,
  });
}

/// Stato base con logica di espansione e scroll controller dedicato.
abstract class ControlExpandableCardState<T extends ControlExpandableCard>
    extends State<T> with SingleTickerProviderStateMixin {
  bool isExpanded = false;
  late final ScrollController _scrollCtrl;
  late final AnimationController _scrollIndicatorController;
  late final Animation<double> _scrollIndicatorAnimation;
  bool _hasScrolledOnce = false;

  /// Getter richiesti ai sottotipi
  IconData get cardIcon;
  String get cardLabel;
  String get cardSubtitle;
  Color get cardColor;

  /// Override per abilitare/disabilitare l'espansione dinamicamente.
  bool get isExpandable => true;

  /// Override per abilitare/disabilitare lo scroll dinamicamente.
  /// Il valore di default è preso dal widget.
  bool get isScrollable => widget.scrollable;
  @override
  void initState() {
    super.initState();
    isExpanded = widget.initiallyExpanded;
    _scrollCtrl = ScrollController();

    // Setup animazione per l'indicatore di scroll (solo se scrollabile)
    _scrollIndicatorController = AnimationController(
      duration: const Duration(milliseconds: 600),
      vsync: this,
    );

    _scrollIndicatorAnimation = Tween<double>(
      begin: 0.0,
      end: 20.0,
    ).animate(CurvedAnimation(
      parent: _scrollIndicatorController,
      curve: Curves.easeInOut,
    ));

    // Listener per tracciare scroll manuale (solo se scrollabile)
    if (isScrollable) {
      _scrollCtrl.addListener(() {
        if (_scrollCtrl.hasClients && _scrollCtrl.offset > 5) {
          _hasScrolledOnce = true;
        }
      });

      // Animazione iniziale se parte espanso e scrollabile
      if (widget.initiallyExpanded) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          _startScrollIndicatorAnimationIfNeeded();
        });
      }

      // Listener per applicare l'animazione allo scroll (solo se scrollabile)
      _scrollIndicatorAnimation.addListener(() {
        if (_scrollCtrl.hasClients && isScrollable) {
          _scrollCtrl.jumpTo(_scrollIndicatorAnimation.value);
        }
      });
    }
  }

  @override
  void dispose() {
    _scrollCtrl.dispose();
    _scrollIndicatorController.dispose();
    super.dispose();
  }

  /// Contenuto mostrato quando la card è espansa.
  Widget buildExpandedContent(BuildContext context);

  @override
  Widget build(BuildContext context) {
    final bool canExpand = isExpandable;
    final bool useScroll = isScrollable;
    return CustomControl(
      wrapWithDecorator: widget.wrapWithDecorator,

      // Header
      label: cardLabel,
      subtitle: isExpanded ? null : _truncateSubtitle(cardSubtitle),
      icon: cardIcon,
      color: cardColor,
      onTap: canExpand ? toggleExpansion : null,
      isExpanded: canExpand ? isExpanded : false,

      contentPadding: widget.contentPadding,
      scrollable: useScroll,
      maxExpandedHeight: widget.maxExpandedHeight,
      showScrollbar: useScroll && widget.showScrollbar,
      scrollController: _scrollCtrl,
      child: buildExpandedContent(context),
    );
  }

  /// Divisore verticale standard
  Widget buildVerticalDivider(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Container(
      width: 1,
      height: 40,
      color: cs.outline.withValues(alpha: 0.5),
    );
  }

  /// Cambia lo stato di espansione
  void toggleExpansion() {
    setState(() => isExpanded = !isExpanded);

    // Avvia l'animazione di scroll QUANDO si espande, se necessario
    if (isExpanded) {
      _startScrollIndicatorAnimationIfNeeded();
    }
  }

  /// Avvia l'animazione dell'indicatore di scroll se scrollabile e non già scrollato.
  void _startScrollIndicatorAnimationIfNeeded() {
    if (isScrollable && !_hasScrolledOnce) {
      _startScrollIndicatorAnimation();
    }
  }

  /// Esegue l'animazione "su e giù" dello scroll.
  void _startScrollIndicatorAnimation() {
    Future.delayed(const Duration(milliseconds: 300), () {
      if (mounted && isScrollable) {
        _scrollIndicatorController.forward().then((_) {
          if (!mounted || !isScrollable) return;
          _scrollIndicatorController.reverse().then((_) {
            if (!mounted || !isScrollable) {
              return;
            }
            _scrollIndicatorController.forward().then((_) {
              if (!mounted || !isScrollable) {
                return;
              }
              _scrollIndicatorController.reverse();
            });
          });
        });
      }
    });
  }

  /// Tronca il sottotitolo se troppo lungo.
  String _truncateSubtitle(String text,
      {int maxLines = 1, int charsPerLine = 40}) {
    if (text.isEmpty) return text;
    final maxLength = maxLines * charsPerLine;
    if (text.length <= maxLength) return text;

    int cutIndex = maxLength - 3;
    final lastSpace = text.lastIndexOf(' ', cutIndex);
    if (lastSpace > maxLength * 0.7) {
      cutIndex = lastSpace;
    }
    return '${text.substring(0, cutIndex).trim()}...';
  }
}


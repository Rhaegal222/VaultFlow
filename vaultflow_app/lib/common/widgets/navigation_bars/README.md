# Navigation Bars

Pure UI components for customizable navigation bars. No business logic, fully reusable.

## Components

### Core Classes

- **`NavBar`** - Abstract base widget for all navigation bar implementations
- **`NavBarItem`** - Data class representing a navigation item (icon, label, route)
- **`NavBarStyle`** - Enum of available styles (standard, pill, pillWithDot, attached)
- **`NavConstants`** - UI constants (heights, padding, icon sizes)

### Skins

- **`RoundedNavBar`** - Rounded navigation bar with multiple style variants
- **`AttachedNavBar`** - Minimal Instagram-style navigation bar

## Usage

```dart
import 'package:vaultflow/common/widgets/navigation_bars/nav_bar.dart';
import 'package:vaultflow/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow/common/widgets/navigation_bars/skins/rounded_nav_bar.dart';

final items = [
  NavBarItem(icon: Icons.home, label: 'Home', route: '/home'),
  NavBarItem(icon: Icons.settings, label: 'Settings', route: '/settings'),
];

Widget build(BuildContext context) {
  return RoundedNavBar(
    items: items,
    currentRoute: '/home',
    onTapRoute: (route) => Navigator.pushNamed(context, route),
    style: NavBarStyle.pill,
  );
}
```

## Dependencies

Requires:

- `package:vaultflow/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart`

## Styles

- **standard**: Basic navigation bar
- **pill**: Rounded pill-shaped active item
- **pillWithDot**: Pill with animated dot indicator
- **attached**: Zero-margin standard style (edge-to-edge)

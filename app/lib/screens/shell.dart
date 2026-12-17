import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../core/i18n.dart';
import '../widgets/common.dart';

class AppShell extends StatelessWidget {
  const AppShell({super.key, required this.shell});
  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context) {
    final items = [
      (Icons.home_outlined, Icons.home_rounded, 'home'),
      (Icons.play_circle_outline_rounded, Icons.play_circle_rounded, 'videos'),
      (Icons.grid_view_outlined, Icons.grid_view_rounded, 'programs'),
      (Icons.article_outlined, Icons.article_rounded, 'articles'),
      (Icons.person_outline_rounded, Icons.person_rounded, 'profile'),
    ];
    return Scaffold(
      body: shell,
      bottomNavigationBar: DecoratedBox(
        decoration: BoxDecoration(border: Border(top: BorderSide(color: Theme.of(context).colorScheme.outline, width: .5))),
        child: NavigationBar(
          selectedIndex: shell.currentIndex,
          onDestinationSelected: (i) {
            haptic();
            shell.goBranch(i, initialLocation: i == shell.currentIndex);
          },
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          destinations: [for (final it in items) NavigationDestination(icon: Icon(it.$1), selectedIcon: Icon(it.$2), label: context.t(it.$3))],
        ),
      ),
    );
  }
}

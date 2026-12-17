import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'screens/account_screens.dart';
import 'screens/articles_screen.dart';
import 'screens/auth_screens.dart';
import 'screens/home_screen.dart';
import 'screens/page_screen.dart';
import 'screens/profile_screen.dart';
import 'screens/programs_screen.dart';
import 'screens/search_screen.dart';
import 'screens/shell.dart';
import 'screens/shorts_screen.dart';
import 'screens/video_screen.dart';
import 'screens/videos_screen.dart';

final _root = GlobalKey<NavigatorState>();

int _id(GoRouterState s) => int.tryParse(s.pathParameters['id'] ?? '') ?? 0;

final router = GoRouter(
  navigatorKey: _root,
  initialLocation: '/',
  routes: [
    StatefulShellRoute.indexedStack(
      builder: (_, __, shell) => AppShell(shell: shell),
      branches: [
        StatefulShellBranch(routes: [GoRoute(path: '/', builder: (_, __) => const HomeScreen())]),
        StatefulShellBranch(routes: [GoRoute(path: '/videos', builder: (_, s) => VideosScreen(key: ValueKey(s.uri.queryParameters['tab']), initialTab: s.uri.queryParameters['tab'] ?? 'long'))]),
        StatefulShellBranch(routes: [GoRoute(path: '/programs', builder: (_, __) => const ProgramsScreen())]),
        StatefulShellBranch(routes: [GoRoute(path: '/articles', builder: (_, __) => const ArticlesScreen())]),
        StatefulShellBranch(routes: [GoRoute(path: '/profile', builder: (_, __) => const ProfileScreen())]),
      ],
    ),
    GoRoute(parentNavigatorKey: _root, path: '/video/:id', builder: (_, s) => VideoScreen(id: _id(s))),
    GoRoute(parentNavigatorKey: _root, path: '/shorts', builder: (_, s) => ShortsScreen(startId: int.tryParse(s.uri.queryParameters['start'] ?? ''))),
    GoRoute(parentNavigatorKey: _root, path: '/program/:id', builder: (_, s) => ProgramScreen(id: _id(s))),
    GoRoute(parentNavigatorKey: _root, path: '/article/:id', builder: (_, s) => ArticleScreen(id: _id(s))),
    GoRoute(parentNavigatorKey: _root, path: '/search', builder: (_, __) => const SearchScreen()),
    GoRoute(parentNavigatorKey: _root, path: '/login', builder: (_, __) => const LoginScreen()),
    GoRoute(parentNavigatorKey: _root, path: '/register', builder: (_, __) => const RegisterScreen()),
    GoRoute(parentNavigatorKey: _root, path: '/forgot', builder: (_, __) => const ForgotScreen()),
    GoRoute(parentNavigatorKey: _root, path: '/page/:slug', builder: (_, s) => PageScreen(slug: s.pathParameters['slug'] ?? 'about')),
    GoRoute(parentNavigatorKey: _root, path: '/edit-profile', builder: (_, __) => const EditProfileScreen()),
    GoRoute(parentNavigatorKey: _root, path: '/saved', builder: (_, __) => const SavedScreen()),
    GoRoute(parentNavigatorKey: _root, path: '/blocked', builder: (_, __) => const BlockedScreen()),
  ],
);

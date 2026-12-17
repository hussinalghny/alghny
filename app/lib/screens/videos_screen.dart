import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/paged.dart';

class VideosScreen extends ConsumerWidget {
  const VideosScreen({super.key, this.initialTab = 'long'});
  final String initialTab;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final api = ref.watch(apiProvider);
    return DefaultTabController(
      length: 2,
      initialIndex: initialTab == 'short' ? 1 : 0,
      child: Scaffold(
        appBar: AppBar(
          title: Text(context.t('videos'), style: Theme.of(context).textTheme.headlineLarge),
          toolbarHeight: 64,
          bottom: TabBar(
            indicatorColor: Theme.of(context).colorScheme.onSurface,
            labelColor: Theme.of(context).colorScheme.onSurface,
            unselectedLabelColor: Colors.grey,
            dividerColor: Theme.of(context).colorScheme.outline,
            labelStyle: const TextStyle(fontWeight: FontWeight.w700, fontFamily: 'IBMPlexSansArabic', fontSize: 15),
            tabs: [Tab(text: context.t('long')), Tab(text: context.t('shorts'))],
          ),
        ),
        body: TabBarView(children: [
          PagedList<Video>(load: (p) => api.videos(format: 'long', page: p), itemBuilder: (_, v) => VideoCard(v), separator: false),
          PagedList<Video>(load: (p) => api.videos(format: 'short', page: p), itemBuilder: (_, v) => ShortCard(v), grid: true),
        ]),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/share.dart';

class ProgramsScreen extends ConsumerWidget {
  const ProgramsScreen({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(programsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(context.t('programs'), style: Theme.of(context).textTheme.headlineLarge), toolbarHeight: 64),
      body: data.when(
        loading: () => const Skeleton(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(programsProvider)),
        data: (list) => list.isEmpty
            ? const EmptyView()
            : RefreshIndicator(
                onRefresh: () async => ref.invalidate(programsProvider),
                child: GridView.builder(
                  padding: const EdgeInsets.fromLTRB(18, 8, 18, 30),
                  gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(maxCrossAxisExtent: 220, mainAxisSpacing: 18, crossAxisSpacing: 14, childAspectRatio: .74),
                  itemCount: list.length,
                  itemBuilder: (_, i) => ProgramCard(list[i]),
                ),
              ),
      ),
    );
  }
}

final _programProvider = FutureProvider.autoDispose.family<(Program, List<Video>), int>((ref, id) => ref.watch(apiProvider).program(id));

class ProgramScreen extends ConsumerWidget {
  const ProgramScreen({super.key, required this.id});
  final int id;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(_programProvider(id));
    final tt = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(actions: [
        if (data.hasValue) Builder(builder: (bc) => IconButton(icon: const Icon(Icons.ios_share_rounded), onPressed: () => shareLink(bc, data.value!.$1.shareUrl, title: data.value!.$1.title))),
      ]),
      body: data.when(
        loading: () => const Skeleton(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_programProvider(id))),
        data: (d) {
          final (p, eps) = d;
          return ListView(padding: const EdgeInsets.fromLTRB(18, 0, 18, 30), children: [
            Center(child: SizedBox(width: 200, child: ThumbImage(url: p.cover, aspect: 1, radius: 24, label: p.cover == null ? p.title : null))),
            const SizedBox(height: 16),
            Text(p.title, style: tt.headlineLarge, textAlign: TextAlign.center),
            if (p.host != null) Text('${context.t('host')}: ${p.host}', style: tt.bodySmall, textAlign: TextAlign.center),
            if (p.description != null) ...[const SizedBox(height: 10), Text(p.description!, style: tt.bodyMedium, textAlign: TextAlign.center)],
            const SizedBox(height: 16),
            if (eps.isNotEmpty) FilledButton.icon(onPressed: () => context.push('/video/${eps.first.id}'), icon: const Icon(Icons.play_arrow_rounded), label: Text(context.t('watch_now'))),
            const SizedBox(height: 10),
            Text('${eps.length} ${context.t('episodes')}', style: tt.titleLarge),
            const SizedBox(height: 10),
            if (eps.isEmpty) const EmptyView(),
            for (final v in eps) Padding(padding: const EdgeInsets.only(bottom: 20), child: VideoCard(v)),
          ]);
        },
      ),
    );
  }
}

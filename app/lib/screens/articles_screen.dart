import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/engage.dart';
import '../widgets/paged.dart';

class ArticlesScreen extends ConsumerWidget {
  const ArticlesScreen({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final api = ref.watch(apiProvider);
    return Scaffold(
      appBar: AppBar(title: Text(context.t('articles'), style: Theme.of(context).textTheme.headlineLarge), toolbarHeight: 64),
      body: PagedList<Article>(load: (p) => api.articles(page: p), itemBuilder: (_, a) => ArticleTile(a)),
    );
  }
}

final _articleProvider = FutureProvider.autoDispose.family<(Article, List<Article>), int>((ref, id) => ref.watch(apiProvider).article(id));

class ArticleScreen extends ConsumerWidget {
  const ArticleScreen({super.key, required this.id});
  final int id;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(_articleProvider(id));
    final tt = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(),
      body: data.when(
        loading: () => const Skeleton(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_articleProvider(id))),
        data: (d) {
          final (a, more) = d;
          return ListView(padding: const EdgeInsets.fromLTRB(20, 4, 20, 30), children: [
            if (a.category != null) Text(a.category!, style: tt.bodySmall?.copyWith(fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Text(a.title, style: tt.headlineLarge),
            const SizedBox(height: 8),
            Text([if (a.author != null) a.author!, timeAgo(context, a.publishedAt), '${a.readingMinutes} ${context.t('min_read')}'].join(' · '), style: tt.bodySmall),
            if (a.cover != null) ...[const SizedBox(height: 18), ThumbImage(url: a.cover, radius: 20)],
            const SizedBox(height: 20),
            MarkdownLite(a.body ?? ''),
            const SizedBox(height: 10),
            EngageBar(item: a),
            if (more.isNotEmpty) ...[
              const SizedBox(height: 26),
              Text(context.t('more_articles'), style: tt.titleLarge),
              for (final m in more) ...[
                InkWell(onTap: () => context.pushReplacement('/article/${m.id}'), child: IgnorePointer(child: ArticleTile(m))),
                const Divider(),
              ],
            ],
          ]);
        },
      ),
    );
  }
}

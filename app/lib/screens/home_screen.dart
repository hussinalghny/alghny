import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../core/i18n.dart';
import '../core/push.dart';
import '../state/providers.dart';
import '../widgets/common.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key});
  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  @override
  void initState() {
    super.initState();
    // Explain first, then show the system prompt only if the user agrees.
    if (Push.available && !Push.askedBefore) {
      Future.delayed(const Duration(seconds: 3), () {
        if (!mounted) return;
        showModalBottomSheet(
          context: context,
          builder: (c) => SafeArea(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
              child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                const Icon(Icons.notifications_active_outlined, size: 44),
                const SizedBox(height: 12),
                Text(c.t('notifications_ask_title'), textAlign: TextAlign.center, style: Theme.of(c).textTheme.titleLarge),
                const SizedBox(height: 8),
                Text(c.t('notifications_ask_body'), textAlign: TextAlign.center, style: Theme.of(c).textTheme.bodyMedium),
                const SizedBox(height: 20),
                FilledButton(onPressed: () async { Navigator.pop(c); await Push.enable(); }, child: Text(c.t('enable'))),
                const SizedBox(height: 8),
                TextButton(onPressed: () { Push.markAsked(); Navigator.pop(c); }, child: Text(c.t('not_now'))),
              ]),
            ),
          ),
        );
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final home = ref.watch(homeProvider);
    final dark = Theme.of(context).brightness == Brightness.dark;
    return Scaffold(
      appBar: AppBar(
        titleSpacing: 18,
        title: Row(children: [
          Image.asset('assets/images/logo.png', height: 24, color: dark ? Colors.white : Colors.black),
          const SizedBox(width: 10),
          const Text('Club Iraqi', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 20, letterSpacing: -.3)),
        ]),
        actions: [IconButton(icon: const Icon(Icons.search_rounded), tooltip: context.t('search'), onPressed: () => context.push('/search')), const SizedBox(width: 6)],
      ),
      body: home.when(
        loading: () => const Skeleton(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(homeProvider)),
        data: (d) {
          final hero = d.featured.isNotEmpty ? d.featured.first : (d.latest.isNotEmpty ? d.latest.first : null);
          if (hero == null && d.articles.isEmpty && d.programs.isEmpty) return EmptyView(text: context.t('empty'));
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(homeProvider),
            child: ListView(padding: const EdgeInsets.only(bottom: 30), children: staggered([
              if (hero != null)
                Padding(
                  padding: const EdgeInsets.fromLTRB(18, 6, 18, 0),
                  child: GestureDetector(
                    onTap: () => context.push('/video/${hero.id}'),
                    child: ThumbImage(
                      url: hero.thumbnail,
                      aspect: 4 / 5,
                      radius: 26,
                      child: Container(
                        decoration: const BoxDecoration(gradient: LinearGradient(begin: Alignment.bottomCenter, end: Alignment.center, colors: [Color(0xE6000000), Color(0x00000000)])),
                        padding: const EdgeInsets.all(20),
                        alignment: AlignmentDirectional.bottomStart,
                        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text('${context.t('featured')}${hero.program != null ? ' · ${hero.program!.title}' : ''}', style: const TextStyle(color: Colors.white70, fontWeight: FontWeight.w700, fontSize: 13)),
                          const SizedBox(height: 6),
                          Text(hero.title, maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontSize: 28, height: 1.15, fontWeight: FontWeight.w700)),
                          const SizedBox(height: 14),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
                            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(999)),
                            child: Row(mainAxisSize: MainAxisSize.min, children: [const Icon(Icons.play_arrow_rounded, color: Colors.black, size: 20), const SizedBox(width: 4), Text(context.t('watch_now'), style: const TextStyle(color: Colors.black, fontWeight: FontWeight.w700))]),
                          ),
                        ]),
                      ),
                    ),
                  ),
                ),
              if (d.shorts.isNotEmpty) ...[
                SectionHeader(context.t('shorts'), onMore: () => context.go('/videos')),
                SizedBox(
                  height: 268,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 18),
                    itemCount: d.shorts.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 10),
                    itemBuilder: (_, i) => ShortCard(d.shorts[i]),
                  ),
                ),
              ],
              if (d.latest.isNotEmpty) ...[
                SectionHeader(context.t('latest_videos'), onMore: () => context.push('/videos/long')),
                SizedBox(
                  height: 230,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 18),
                    itemCount: d.latest.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 14),
                    itemBuilder: (_, i) => VideoCard(d.latest[i], width: 260),
                  ),
                ),
              ],
              if (d.programs.isNotEmpty) ...[
                SectionHeader(context.t('programs'), onMore: () => context.go('/programs')),
                SizedBox(
                  height: 205,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 18),
                    itemCount: d.programs.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 12),
                    itemBuilder: (_, i) => ProgramCard(d.programs[i], width: 150),
                  ),
                ),
              ],
              if (d.articles.isNotEmpty) ...[
                SectionHeader(context.t('articles'), onMore: () => context.go('/articles')),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 18),
                  child: Column(children: [for (final a in d.articles.take(5)) ...[ArticleTile(a), const Divider()]]),
                ),
              ],
              if (d.trending.length > 2) ...[
                SectionHeader(context.t('trending')),
                SizedBox(
                  height: 230,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 18),
                    itemCount: d.trending.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 14),
                    itemBuilder: (_, i) => VideoCard(d.trending[i], width: 260),
                  ),
                ),
              ],
            ]),
          ));
        },
      ),
    );
  }
}

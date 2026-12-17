import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/engage.dart';
import '../widgets/player.dart';

final _videoProvider = FutureProvider.autoDispose.family<(Video, List<Video>), int>((ref, id) => ref.watch(apiProvider).video(id));

class VideoScreen extends ConsumerWidget {
  const VideoScreen({super.key, required this.id});
  final int id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(_videoProvider(id));
    final tt = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(),
      body: data.when(
        loading: () => const Skeleton(),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_videoProvider(id))),
        data: (d) {
          final (v, related) = d;
          return ListView(padding: const EdgeInsets.only(bottom: 30), children: [
            if (v.videoUrl == null)
              const SizedBox.shrink()
            else if (v.isExternal)
              ThumbImage(
                url: v.thumbnail,
                radius: 0,
                child: Container(
                  color: Colors.black54,
                  alignment: Alignment.center,
                  child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Text(context.t('open_external'), style: const TextStyle(color: Colors.white)),
                    const SizedBox(height: 10),
                    FilledButton(
                      style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: Colors.black),
                      onPressed: () => launchUrl(Uri.parse(v.videoUrl!), mode: LaunchMode.externalApplication),
                      child: Text(context.t('open')),
                    ),
                  ]),
                ),
              )
            else
              AppVideoPlayer(key: ValueKey(v.id), url: v.videoUrl!, poster: v.thumbnail, aspect: v.isShort ? 9 / 16 : 16 / 9),
            Padding(
              padding: const EdgeInsets.fromLTRB(18, 16, 18, 0),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                if (v.program != null)
                  GestureDetector(
                    onTap: () => context.push('/program/${v.program!.id}'),
                    child: Text('${v.program!.title}${v.episode != null ? ' · ${context.t('episode')} ${v.episode}' : ''}', style: tt.bodySmall?.copyWith(fontWeight: FontWeight.w700, decoration: TextDecoration.underline)),
                  )
                else if (v.category != null)
                  Text(v.category!, style: tt.bodySmall?.copyWith(fontWeight: FontWeight.w700)),
                const SizedBox(height: 4),
                Text(v.title, style: tt.headlineMedium),
                const SizedBox(height: 4),
                Text('${fmtNum(v.views)} ${context.t('views')} · ${timeAgo(context, v.publishedAt)}', style: tt.bodySmall),
                const SizedBox(height: 14),
                EngageBar(item: v),
                if (v.description != null && v.description!.isNotEmpty) ...[
                  const SizedBox(height: 16),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(color: Theme.of(context).colorScheme.surfaceContainerHighest, borderRadius: BorderRadius.circular(16)),
                    child: Text(v.description!, style: tt.bodyMedium),
                  ),
                ],
              ]),
            ),
            if (related.isNotEmpty) ...[
              SectionHeader(context.t(v.program != null ? 'program_episodes' : 'related')),
              for (final r in related)
                Padding(
                  padding: const EdgeInsets.fromLTRB(18, 0, 18, 14),
                  child: InkWell(
                    onTap: () => context.pushReplacement(r.isShort ? '/shorts?start=${r.id}' : '/video/${r.id}'),
                    child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      SizedBox(width: 150, child: ThumbImage(url: r.thumbnail, radius: 12, child: Stack(children: [DurationBadge(r.duration)]))),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(r.title, maxLines: 3, overflow: TextOverflow.ellipsis, style: tt.titleMedium?.copyWith(fontSize: 15)),
                          if (r.episode != null) Text('${context.t('episode')} ${r.episode}', style: tt.bodySmall),
                        ]),
                      ),
                    ]),
                  ),
                ),
            ],
          ]);
        },
      ),
    );
  }
}

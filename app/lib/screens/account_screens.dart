import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/paged.dart';

const _govs = ['بغداد', 'البصرة', 'نينوى', 'أربيل', 'النجف', 'كربلاء', 'بابل', 'الأنبار', 'ديالى', 'ذي قار', 'السليمانية', 'دهوك', 'صلاح الدين', 'كركوك', 'واسط', 'ميسان', 'المثنى', 'القادسية', 'حلبجة'];

class EditProfileScreen extends ConsumerStatefulWidget {
  const EditProfileScreen({super.key});
  @override
  ConsumerState<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends ConsumerState<EditProfileScreen> {
  late final AppUser u = ref.read(authProvider).user!;
  late final _name = TextEditingController(text: u.name);
  late final _bio = TextEditingController(text: u.bio ?? '');
  late String? _gov = u.governorate;
  String? _avatarPath;
  bool _busy = false;

  Future<void> _pick() async {
    final x = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 1024, imageQuality: 85);
    if (x != null) setState(() => _avatarPath = x.path);
  }

  Future<void> _save() async {
    setState(() => _busy = true);
    try {
      final nu = await ref.read(apiProvider).updateProfile(name: _name.text.trim(), bio: _bio.text.trim(), governorate: _gov ?? '', avatarPath: _avatarPath);
      ref.read(authProvider.notifier).setUser(nu);
      if (mounted) Navigator.pop(context);
    } catch (e) {
      if (mounted) snack(context, errText(context, e));
    }
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('edit_profile')), actions: [TextButton(onPressed: _busy ? null : _save, child: Text(context.t('save_changes')))]),
      body: ListView(padding: const EdgeInsets.all(20), children: [
        Center(
          child: GestureDetector(
            onTap: _pick,
            child: Column(children: [
              _avatarPath != null
                  ? const CircleAvatar(radius: 44, child: Icon(Icons.check_rounded, size: 36))
                  : Avatar(user: u, size: 88),
              TextButton(onPressed: _pick, child: Text(context.t('change_photo'))),
            ]),
          ),
        ),
        TextField(controller: _name, maxLength: 80, decoration: InputDecoration(labelText: context.t('name'))),
        const SizedBox(height: 8),
        TextField(controller: _bio, maxLength: 300, maxLines: 3, decoration: InputDecoration(labelText: context.t('bio'))),
        const SizedBox(height: 8),
        DropdownButtonFormField<String>(
          value: _govs.contains(_gov) ? _gov : null,
          decoration: InputDecoration(labelText: context.t('governorate')),
          items: [for (final g in _govs) DropdownMenuItem(value: g, child: Text(g))],
          onChanged: (v) => setState(() => _gov = v),
        ),
        if (_busy) const Padding(padding: EdgeInsets.all(20), child: Center(child: CircularProgressIndicator(strokeWidth: 2))),
      ]),
    );
  }
}

class SavedScreen extends ConsumerWidget {
  const SavedScreen({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final api = ref.watch(apiProvider);
    return Scaffold(
      appBar: AppBar(title: Text(context.t('saved'))),
      body: PagedList<Engageable>(
        load: (p) => api.saved(page: p),
        itemBuilder: (_, e) => e is Video ? Padding(padding: const EdgeInsets.symmetric(vertical: 8), child: VideoCard(e)) : ArticleTile(e as Article),
      ),
    );
  }
}

class BlockedScreen extends ConsumerStatefulWidget {
  const BlockedScreen({super.key});
  @override
  ConsumerState<BlockedScreen> createState() => _BlockedScreenState();
}

class _BlockedScreenState extends ConsumerState<BlockedScreen> {
  late Future<List<AppUser>> _f = ref.read(apiProvider).blocked();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('blocked_users'))),
      body: FutureBuilder<List<AppUser>>(
        future: _f,
        builder: (c, s) {
          if (s.hasError) return ErrorView(error: s.error!, onRetry: () => setState(() => _f = ref.read(apiProvider).blocked()));
          if (!s.hasData) return const Center(child: CircularProgressIndicator(strokeWidth: 2));
          final list = s.data!;
          if (list.isEmpty) return const EmptyView();
          return ListView.separated(
            padding: const EdgeInsets.all(18),
            itemCount: list.length,
            separatorBuilder: (_, __) => const Divider(),
            itemBuilder: (_, i) => ListTile(
              contentPadding: EdgeInsets.zero,
              leading: Avatar(user: list[i]),
              title: Text(list[i].name),
              subtitle: Text('@${list[i].username}'),
              trailing: OutlinedButton(
                onPressed: () async {
                  try {
                    await ref.read(apiProvider).block(list[i].id, false);
                    setState(() => _f = ref.read(apiProvider).blocked());
                  } catch (e) {
                    if (context.mounted) snack(context, errText(context, e));
                  }
                },
                child: Text(context.t('unblock')),
              ),
            ),
          );
        },
      ),
    );
  }
}

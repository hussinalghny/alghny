int _i(dynamic v) => v is int ? v : int.tryParse('${v ?? 0}') ?? 0;
String? _s(dynamic v) => v?.toString();

class AppUser {
  final int id;
  final String name;
  final String username;
  final String? avatar;
  final bool verified;
  final bool isStaff;
  final String? email;
  final String? bio;
  final String? governorate;

  AppUser({required this.id, required this.name, required this.username, this.avatar, this.verified = false, this.isStaff = false, this.email, this.bio, this.governorate});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
        id: _i(j['id']),
        name: j['name'] ?? '',
        username: j['username'] ?? '',
        avatar: _s(j['avatar']),
        verified: j['verified'] == true,
        isStaff: j['is_staff'] == true || j['role'] == 'staff',
        email: _s(j['email']),
        bio: _s(j['bio']),
        governorate: _s(j['governorate']),
      );
}

class ProgramRef {
  final int id;
  final String title;
  ProgramRef(this.id, this.title);
}

/// A video or an article — both can be liked, saved, commented on.
abstract class Engageable {
  int get id;
  String get type;
  String get shareUrl;
  String get displayTitle;
  int likes = 0;
  int comments = 0;
  bool liked = false;
  bool saved = false;
  bool commentsEnabled = true;
}

class Video extends Engageable {
  @override
  final int id;
  @override
  String get type => 'video';
  final String title;
  final String? description;
  final String format;
  final String? videoUrl;
  final String? thumbnail;
  final int duration;
  final ProgramRef? program;
  final int? episode;
  final String? category;
  final int views;
  final String? publishedAt;
  @override
  final String shareUrl;

  Video({
    required this.id,
    required this.title,
    this.description,
    required this.format,
    this.videoUrl,
    this.thumbnail,
    this.duration = 0,
    this.program,
    this.episode,
    this.category,
    this.views = 0,
    this.publishedAt,
    required this.shareUrl,
  });

  @override
  String get displayTitle => title;
  bool get isShort => format == 'short';
  bool get isExternal => videoUrl != null && RegExp(r'(youtube\.com|youtu\.be|vimeo\.com)').hasMatch(videoUrl!);

  factory Video.fromJson(Map<String, dynamic> j) {
    final p = j['program'];
    return Video(
      id: _i(j['id']),
      title: j['title'] ?? '',
      description: _s(j['description']),
      format: j['format'] ?? 'long',
      videoUrl: _s(j['video_url']),
      thumbnail: _s(j['thumbnail']),
      duration: _i(j['duration']),
      program: p is Map ? ProgramRef(_i(p['id']), '${p['title']}') : null,
      episode: j['episode'] == null ? null : _i(j['episode']),
      category: _s(j['category']),
      views: _i(j['views']),
      publishedAt: _s(j['published_at']),
      shareUrl: j['share_url'] ?? '',
    )
      ..likes = _i(j['likes'])
      ..comments = _i(j['comments'])
      ..liked = j['liked'] == true
      ..saved = j['saved'] == true
      ..commentsEnabled = j['comments_enabled'] != false;
  }
}

class Article extends Engageable {
  @override
  final int id;
  @override
  String get type => 'article';
  final String title;
  final String excerpt;
  final String? cover;
  final String? category;
  final String? author;
  final int readingMinutes;
  final String? body;
  final String? publishedAt;
  @override
  final String shareUrl;

  Article({required this.id, required this.title, required this.excerpt, this.cover, this.category, this.author, this.readingMinutes = 1, this.body, this.publishedAt, required this.shareUrl});

  @override
  String get displayTitle => title;

  factory Article.fromJson(Map<String, dynamic> j) => Article(
        id: _i(j['id']),
        title: j['title'] ?? '',
        excerpt: j['excerpt'] ?? '',
        cover: _s(j['cover']),
        category: _s(j['category']),
        author: _s(j['author']),
        readingMinutes: _i(j['reading_minutes']),
        body: _s(j['body']),
        publishedAt: _s(j['published_at']),
        shareUrl: j['share_url'] ?? '',
      )
        ..likes = _i(j['likes'])
        ..comments = _i(j['comments'])
        ..liked = j['liked'] == true
        ..saved = j['saved'] == true
        ..commentsEnabled = j['comments_enabled'] != false;
}

class Program {
  final int id;
  final String title;
  final String? description;
  final String? cover;
  final String? host;
  final int episodes;
  final String shareUrl;

  Program({required this.id, required this.title, this.description, this.cover, this.host, this.episodes = 0, required this.shareUrl});

  factory Program.fromJson(Map<String, dynamic> j) => Program(
        id: _i(j['id']),
        title: j['title'] ?? '',
        description: _s(j['description']),
        cover: _s(j['cover']),
        host: _s(j['host']),
        episodes: _i(j['episodes']),
        shareUrl: j['share_url'] ?? '',
      );
}

class Comment {
  final int id;
  final String body;
  final String createdAt;
  final bool mine;
  final AppUser user;

  Comment({required this.id, required this.body, required this.createdAt, required this.mine, required this.user});

  factory Comment.fromJson(Map<String, dynamic> j) => Comment(
        id: _i(j['id']),
        body: j['body'] ?? '',
        createdAt: j['created_at'] ?? '',
        mine: j['mine'] == true,
        user: AppUser.fromJson(Map<String, dynamic>.from(j['user'] ?? {})),
      );
}

class ReportReason {
  final String key;
  final String label;
  ReportReason(this.key, this.label);
}

class HomeData {
  final List<Video> featured, shorts, latest, trending;
  final List<Program> programs;
  final List<Article> articles;
  HomeData({required this.featured, required this.shorts, required this.latest, required this.trending, required this.programs, required this.articles});
}

class Paged<T> {
  final List<T> items;
  final bool hasMore;
  Paged(this.items, this.hasMore);
}

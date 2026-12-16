<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DevStudio — واجهة الاختبار</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f3eee4;
            --ink: #1c1915;
            --muted: #6d655c;
            --line: #e2d9cc;
            --card: #fffdf8;
            --accent: #0f6b56;
            --accent-soft: #e5f3ee;
            --danger: #9d2c2c;
            --warn: #8a5a12;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: "IBM Plex Sans Arabic", "Segoe UI", Tahoma, sans-serif;
            line-height: 1.6;
        }
        button, input, textarea { font: inherit; }
        a { color: inherit; }
        .wrap { width: min(1080px, calc(100% - 32px)); margin: 0 auto; }
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 0 8px;
        }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; }
        .mark {
            width: 36px; height: 36px; border-radius: 10px;
            background: var(--accent); color: white;
            display: grid; place-items: center;
        }
        nav { display: flex; gap: 8px; flex-wrap: wrap; }
        nav button, .btn {
            border: 1px solid transparent;
            background: transparent;
            color: var(--accent);
            border-radius: 999px;
            padding: 8px 14px;
            cursor: pointer;
        }
        nav button.active, .btn.primary {
            background: var(--accent);
            color: white;
        }
        .btn.ghost { border-color: var(--line); color: var(--ink); background: var(--card); }
        .btn.danger { background: var(--danger); color: white; }
        .btn:disabled { opacity: 0.55; cursor: wait; }
        h1 { font-size: 34px; line-height: 1.3; margin: 12px 0 4px; }
        .lead { color: var(--muted); margin: 0 0 18px; }
        .grid { display: grid; gap: 14px; }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
            text-align: right;
        }
        .card button.post {
            width: 100%;
            text-align: right;
            background: transparent;
            border: 0;
            padding: 0;
            cursor: pointer;
            color: inherit;
        }
        .band { background: var(--accent-soft); color: var(--accent); font-weight: 600; padding: 16px 18px; }
        .body { padding: 16px 18px 18px; display: grid; gap: 6px; }
        .meta { color: var(--muted); font-size: 14px; }
        .status {
            display: none;
            margin: 8px 0 16px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #fff4f4;
            color: var(--danger);
        }
        .status.show { display: block; }
        .panel { display: none; padding-bottom: 40px; }
        .panel.show { display: block; }
        form { display: grid; gap: 12px; }
        label { display: grid; gap: 6px; font-weight: 600; }
        input, textarea {
            width: 100%;
            border: 1px solid var(--line);
            background: white;
            border-radius: 12px;
            padding: 12px 14px;
            color: var(--ink);
        }
        textarea { min-height: 140px; resize: vertical; }
        .error { color: var(--danger); font-weight: 500; font-size: 14px; }
        .row { display: flex; gap: 10px; align-items: center; justify-content: space-between; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; }
        .chip {
            background: var(--accent-soft);
            color: var(--accent);
            border-radius: 999px;
            padding: 4px 10px;
            border: 0;
            cursor: pointer;
        }
        .filters { display: flex; gap: 8px; margin-bottom: 14px; }
        .filters button.active { background: var(--ink); color: white; }
        table { width: 100%; border-collapse: collapse; background: var(--card); border-radius: 16px; overflow: hidden; }
        th, td { padding: 12px 14px; border-bottom: 1px solid var(--line); text-align: right; }
        .badge { border-radius: 999px; padding: 2px 8px; font-size: 13px; background: var(--accent-soft); color: var(--accent); }
        .badge.draft { background: #f6efe2; color: var(--warn); }
        dialog {
            border: 0;
            border-radius: 16px;
            padding: 22px;
            width: min(420px, calc(100% - 32px));
        }
        dialog::backdrop { background: rgba(28, 25, 21, 0.35); }
        .log { color: var(--muted); font-size: 13px; margin-top: 18px; }
        .cover { width: 100%; max-height: 280px; object-fit: cover; border-radius: 16px; }
        @media (min-width: 800px) {
            .posts { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <header>
            <div class="brand"><span class="mark">D</span> DevStudio</div>
            <nav>
                <button type="button" data-view="blog" class="active">المدونة</button>
                <button type="button" data-view="admin">لوحة التحكم</button>
            </nav>
        </header>

        <div id="status" class="status"></div>

        <section id="blog" class="panel show">
            <h1>المدونة</h1>
            <p class="lead">المنشورات المنشورة، الأحدث حسب تاريخ النشر.</p>
            <div id="blog-list" class="grid posts"></div>
            <div class="row" style="margin-top: 14px;">
                <button class="btn ghost" id="blog-more" type="button">تحميل المزيد</button>
                <span class="meta" id="blog-page"></span>
            </div>
        </section>

        <section id="detail" class="panel">
            <button class="btn" type="button" id="back-blog">رجوع</button>
            <article id="detail-body" style="margin-top: 16px;"></article>
        </section>

        <section id="login" class="panel">
            <h1>تسجيل الدخول</h1>
            <p class="lead">دخول الأدمن إلى لوحة التحكم.</p>
            <form id="login-form" class="card" style="padding: 18px; max-width: 520px;">
                <label>البريد الإلكتروني
                    <input name="email" type="email" autocomplete="username" value="admin@example.com" required>
                </label>
                <label>كلمة المرور
                    <input name="password" type="password" autocomplete="current-password" required>
                </label>
                <button class="btn primary" type="submit">دخول</button>
            </form>
        </section>

        <section id="admin" class="panel">
            <div class="row">
                <div>
                    <h1>لوحة التحكم</h1>
                    <p class="lead" id="admin-email"></p>
                </div>
                <div style="display:flex; gap:8px;">
                    <button class="btn primary" type="button" id="new-post">منشور جديد</button>
                    <button class="btn ghost" type="button" id="logout">خروج</button>
                </div>
            </div>
            <div class="filters">
                <button type="button" data-filter="all" class="btn ghost active">الكل</button>
                <button type="button" data-filter="published" class="btn ghost">منشور</button>
                <button type="button" data-filter="draft" class="btn ghost">مسودة</button>
            </div>
            <div id="admin-list"></div>
            <button class="btn ghost" id="admin-more" type="button" style="margin-top: 14px;">تحميل المزيد</button>
        </section>

        <section id="editor" class="panel">
            <button class="btn" type="button" id="back-admin">رجوع</button>
            <h1 id="editor-title">منشور جديد</h1>
            <form id="post-form" class="card" style="padding: 18px;">
                <label>العنوان <input name="title" required></label>
                <label>الرابط <input name="slug" required placeholder="my-post"><span class="error" data-error="slug"></span></label>
                <label>المقتطف <input name="excerpt" required></label>
                <label>المحتوى <textarea name="content" required></textarea></label>
                <label>صورة الغلاف <input name="coverImage" placeholder="https://example.com/cover.jpg"><span class="error" data-error="coverImage"></span></label>
                <label>التصنيف <input name="category" required></label>
                <label>الكاتب <input name="author" value="DevStudio" required></label>
                <div>
                    <div class="row">
                        <label style="flex:1;">وسم <input id="tag-input" placeholder="وسم"></label>
                        <button class="btn ghost" type="button" id="add-tag">أضف</button>
                    </div>
                    <div class="chips" id="tags"></div>
                    <span class="error" data-error="tags"></span>
                </div>
                <label class="row">نشر المنشور <input name="published" type="checkbox" style="width:auto;"></label>
                <p class="meta" id="published-at"></p>
                <button class="btn primary" type="submit">حفظ</button>
            </form>
        </section>

        <p class="log" id="log">آخر طلب: —</p>
    </div>

    <dialog id="confirm">
        <h2>حذف هذا المنشور؟</h2>
        <p>لا يمكن التراجع عن الحذف.</p>
        <div class="row">
            <button class="btn ghost" type="button" id="cancel-delete">إلغاء</button>
            <button class="btn danger" type="button" id="confirm-delete">حذف</button>
        </div>
    </dialog>

    <script>
        const state = {
            token: sessionStorage.getItem('devstudio.preview.token') || '',
            email: sessionStorage.getItem('devstudio.preview.email') || '',
            blogPage: 0,
            blogPages: 1,
            adminPage: 0,
            adminPages: 1,
            posts: [],
            adminPosts: [],
            filter: 'all',
            tags: [],
            editingId: null,
            deleteId: null,
            slugEdited: false,
        };

        const statusEl = document.getElementById('status');
        const logEl = document.getElementById('log');

        function show(name) {
            document.querySelectorAll('.panel').forEach((panel) => panel.classList.remove('show'));
            document.getElementById(name).classList.add('show');
            document.querySelectorAll('nav button').forEach((button) => {
                button.classList.toggle('active', button.dataset.view === (name === 'detail' ? 'blog' : name === 'editor' || name === 'login' ? 'admin' : name));
            });
        }

        function setStatus(message) {
            statusEl.textContent = message || '';
            statusEl.classList.toggle('show', Boolean(message));
        }

        function slugify(value) {
            return value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        }

        async function api(path, options = {}) {
            const headers = { Accept: 'application/json' };
            if (options.body) headers['Content-Type'] = 'application/json';
            if (state.token && !options.skipAuth) headers.Authorization = 'Bearer ' + state.token;
            const response = await fetch(path, { method: options.method || 'GET', headers, body: options.body ? JSON.stringify(options.body) : undefined });
            const text = await response.text();
            let data = null;
            try { data = text ? JSON.parse(text) : null; } catch { data = { message: text }; }
            logEl.textContent = 'آخر طلب: ' + (options.method || 'GET') + ' ' + path + ' → ' + response.status;
            if (response.status === 401 && !options.skipAuth) {
                logout(false);
                show('login');
                setStatus('انتهت الجلسة. سجّل الدخول من جديد.');
            }
            if (response.status === 503) setStatus('الخدمة غير متاحة حاليًا');
            if (!response.ok) {
                const error = new Error(data?.message || 'Request failed');
                error.status = response.status;
                error.data = data;
                throw error;
            }
            return data;
        }

        function logout(redirect = true) {
            state.token = '';
            state.email = '';
            sessionStorage.removeItem('devstudio.preview.token');
            sessionStorage.removeItem('devstudio.preview.email');
            if (redirect) show('blog');
        }

        async function loadBlog(reset) {
            if (reset) { state.blogPage = 0; state.posts = []; }
            if (state.blogPage >= state.blogPages && state.blogPage !== 0) return;
            const page = state.blogPage + 1;
            const data = await api('/api/posts/published?page=' + page + '&limit=10', { skipAuth: true });
            state.blogPage = data.page;
            state.blogPages = data.pages;
            state.posts = state.posts.concat(data.data || []);
            renderBlog();
        }

        function renderBlog() {
            const list = document.getElementById('blog-list');
            list.innerHTML = '';
            if (!state.posts.length) {
                list.innerHTML = '<p>لا توجد منشورات بعد</p>';
            }
            state.posts.forEach((post) => {
                const card = document.createElement('article');
                card.className = 'card';
                const date = post.publishedAt ? new Date(post.publishedAt).toLocaleDateString('ar') : '';
                card.innerHTML = '<button class="post" type="button"><div class="band"></div><div class="body"><div class="meta"></div><strong></strong><p class="meta"></p><p class="meta"></p></div></button>';
                card.querySelector('.band').textContent = post.category || '';
                card.querySelector('strong').textContent = post.title || '';
                card.querySelectorAll('.body .meta')[0].textContent = post.category || '';
                card.querySelectorAll('.body .meta')[1].textContent = post.excerpt || '';
                card.querySelectorAll('.body .meta')[2].textContent = (post.author || '') + (date ? ' · ' + date : '');
                card.querySelector('button').addEventListener('click', () => openPost(post.slug));
                list.appendChild(card);
            });
            document.getElementById('blog-page').textContent = state.blogPages ? ('صفحة ' + state.blogPage + ' من ' + state.blogPages) : '';
            document.getElementById('blog-more').hidden = state.blogPage >= state.blogPages;
        }

        async function openPost(slug) {
            setStatus('');
            try {
                const post = await api('/api/posts/slug/' + encodeURIComponent(slug), { skipAuth: true });
                const article = document.getElementById('detail-body');
                const date = post.publishedAt ? new Date(post.publishedAt).toLocaleDateString('ar') : '';
                article.innerHTML = '';
                const category = document.createElement('p');
                category.className = 'meta';
                category.textContent = post.category || '';
                const title = document.createElement('h1');
                title.textContent = post.title || '';
                const meta = document.createElement('p');
                meta.className = 'meta';
                meta.textContent = (post.author || '') + (date ? ' · ' + date : '');
                article.append(category, title, meta);
                if (post.coverImage) {
                    const image = document.createElement('img');
                    image.className = 'cover';
                    image.alt = '';
                    image.src = post.coverImage;
                    article.appendChild(image);
                }
                const content = document.createElement('p');
                content.textContent = post.content || '';
                article.appendChild(content);
                const chips = document.createElement('div');
                chips.className = 'chips';
                (post.tags || []).forEach((tag) => {
                    const chip = document.createElement('span');
                    chip.className = 'chip';
                    chip.textContent = tag;
                    chips.appendChild(chip);
                });
                article.appendChild(chips);
                show('detail');
            } catch (error) {
                setStatus(error.status === 404 ? 'غير موجود' : (error.message || 'تعذر تحميل المنشور'));
            }
        }

        async function loadAdmin(reset) {
            if (!state.token) { show('login'); return; }
            if (reset) { state.adminPage = 0; state.adminPosts = []; }
            const page = state.adminPage + 1;
            if (state.adminPage >= state.adminPages && state.adminPage !== 0) return;
            const data = await api('/api/posts?page=' + page + '&limit=10');
            state.adminPage = data.page;
            state.adminPages = data.pages;
            state.adminPosts = state.adminPosts.concat(data.data || []);
            document.getElementById('admin-email').textContent = state.email;
            renderAdmin();
        }

        function renderAdmin() {
            const filtered = state.adminPosts.filter((post) => {
                if (state.filter === 'published') return post.published;
                if (state.filter === 'draft') return !post.published;
                return true;
            });
            const host = document.getElementById('admin-list');
            host.innerHTML = '';
            if (!filtered.length) {
                host.innerHTML = '<p>لا توجد نتائج في هذه الصفحة المحمّلة.</p>';
                return;
            }
            const table = document.createElement('table');
            table.innerHTML = '<thead><tr><th>العنوان</th><th>الحالة</th><th></th></tr></thead>';
            const body = document.createElement('tbody');
            filtered.forEach((post) => {
                const row = document.createElement('tr');
                const title = document.createElement('td');
                title.textContent = post.title;
                const badgeCell = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'badge' + (post.published ? '' : ' draft');
                badge.textContent = post.published ? 'منشور' : 'مسودة';
                badgeCell.appendChild(badge);
                const actions = document.createElement('td');
                const edit = document.createElement('button');
                edit.className = 'btn';
                edit.type = 'button';
                edit.textContent = 'تعديل';
                edit.addEventListener('click', () => openEditor(post));
                const remove = document.createElement('button');
                remove.className = 'btn';
                remove.type = 'button';
                remove.textContent = 'حذف';
                remove.addEventListener('click', () => {
                    state.deleteId = post.id;
                    document.getElementById('confirm').showModal();
                });
                actions.append(edit, remove);
                row.append(title, badgeCell, actions);
                body.appendChild(row);
            });
            table.appendChild(body);
            host.appendChild(table);
            document.getElementById('admin-more').hidden = state.adminPage >= state.adminPages;
        }

        function renderTags() {
            const host = document.getElementById('tags');
            host.innerHTML = '';
            state.tags.forEach((tag) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'chip';
                button.textContent = tag + ' ×';
                button.addEventListener('click', () => {
                    state.tags = state.tags.filter((item) => item !== tag);
                    renderTags();
                });
                host.appendChild(button);
            });
        }

        function openEditor(post) {
            const form = document.getElementById('post-form');
            form.reset();
            document.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
            state.editingId = post ? post.id : null;
            state.slugEdited = Boolean(post);
            state.tags = post ? (post.tags || []).slice() : [];
            document.getElementById('editor-title').textContent = post ? 'تعديل المنشور' : 'منشور جديد';
            if (post) {
                form.title.value = post.title || '';
                form.slug.value = post.slug || '';
                form.excerpt.value = post.excerpt || '';
                form.content.value = post.content || '';
                form.coverImage.value = post.coverImage || '';
                form.category.value = post.category || '';
                form.author.value = post.author || '';
                form.published.checked = Boolean(post.published);
            } else {
                form.author.value = 'DevStudio';
            }
            document.getElementById('published-at').textContent = post && post.published && post.publishedAt
                ? ('تاريخ النشر: ' + new Date(post.publishedAt).toLocaleString('ar'))
                : '';
            renderTags();
            show('editor');
        }

        function applyFieldErrors(error) {
            document.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
            const errors = error.data?.errors || [];
            if (error.status === 409) {
                document.querySelector('[data-error="slug"]').textContent = 'هذا الرابط مستخدم مسبقًا';
                return;
            }
            if (!errors.length) {
                setStatus(error.status === 429 ? 'حاول لاحقًا' : (error.message || 'تعذر الحفظ'));
                return;
            }
            errors.forEach((item) => {
                const field = String(item.field || '').startsWith('tags') ? 'tags' : item.field;
                const slot = document.querySelector('[data-error="' + field + '"]');
                if (slot && !slot.textContent) slot.textContent = item.message;
            });
        }

        document.querySelectorAll('nav button').forEach((button) => {
            button.addEventListener('click', async () => {
                setStatus('');
                if (button.dataset.view === 'admin') {
                    if (!state.token) { show('login'); return; }
                    show('admin');
                    if (!state.adminPosts.length) await loadAdmin(true);
                    return;
                }
                show('blog');
            });
        });

        document.getElementById('blog-more').addEventListener('click', () => loadBlog(false).catch((error) => setStatus(error.message)));
        document.getElementById('back-blog').addEventListener('click', () => show('blog'));
        document.getElementById('back-admin').addEventListener('click', () => show('admin'));
        document.getElementById('new-post').addEventListener('click', () => openEditor(null));
        document.getElementById('logout').addEventListener('click', () => logout(true));
        document.getElementById('admin-more').addEventListener('click', () => loadAdmin(false).catch((error) => setStatus(error.message)));
        document.querySelectorAll('[data-filter]').forEach((button) => {
            button.addEventListener('click', () => {
                state.filter = button.dataset.filter;
                document.querySelectorAll('[data-filter]').forEach((item) => item.classList.toggle('active', item === button));
                renderAdmin();
            });
        });

        document.getElementById('login-form').addEventListener('submit', async (event) => {
            event.preventDefault();
            setStatus('');
            const form = event.currentTarget;
            try {
                const data = await api('/api/auth/login', {
                    method: 'POST',
                    skipAuth: true,
                    body: { email: form.email.value, password: form.password.value },
                });
                state.token = data.token;
                state.email = data.admin.email;
                sessionStorage.setItem('devstudio.preview.token', data.token);
                sessionStorage.setItem('devstudio.preview.email', data.email || data.admin.email);
                show('admin');
                await loadAdmin(true);
            } catch (error) {
                if (error.status === 401) setStatus('بيانات الدخول غير صحيحة');
                else if (error.status === 429) setStatus('حاول لاحقًا');
                else setStatus(error.message || 'تعذر تسجيل الدخول');
            }
        });

        document.querySelector('#post-form [name="title"]').addEventListener('input', (event) => {
            if (state.slugEdited) return;
            const next = slugify(event.target.value);
            if (next) document.querySelector('#post-form [name="slug"]').value = next;
        });
        document.querySelector('#post-form [name="slug"]').addEventListener('input', () => { state.slugEdited = true; });

        document.getElementById('add-tag').addEventListener('click', () => {
            const input = document.getElementById('tag-input');
            const value = input.value.trim();
            if (!value || state.tags.includes(value) || state.tags.length >= 10 || value.length > 30) return;
            state.tags.push(value);
            input.value = '';
            renderTags();
        });

        document.getElementById('post-form').addEventListener('submit', async (event) => {
            event.preventDefault();
            setStatus('');
            const form = event.currentTarget;
            const body = {
                title: form.title.value.trim(),
                slug: form.slug.value.trim().toLowerCase(),
                excerpt: form.excerpt.value.trim(),
                content: form.content.value,
                coverImage: form.coverImage.value.trim(),
                category: form.category.value.trim(),
                author: form.author.value.trim(),
                tags: state.tags,
                published: form.published.checked,
            };
            try {
                if (state.editingId) await api('/api/posts/' + state.editingId, { method: 'PUT', body });
                else await api('/api/posts', { method: 'POST', body });
                show('admin');
                await loadAdmin(true);
                await loadBlog(true);
            } catch (error) {
                applyFieldErrors(error);
            }
        });

        document.getElementById('cancel-delete').addEventListener('click', () => document.getElementById('confirm').close());
        document.getElementById('confirm-delete').addEventListener('click', async () => {
            const id = state.deleteId;
            document.getElementById('confirm').close();
            if (!id) return;
            try {
                await api('/api/posts/' + id, { method: 'DELETE' });
                await loadAdmin(true);
                await loadBlog(true);
            } catch (error) {
                setStatus(error.message || 'تعذر الحذف');
            }
        });

        loadBlog(true).catch((error) => setStatus(error.message || 'تعذر تحميل المدونة'));
    </script>
</body>
</html>

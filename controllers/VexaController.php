<?php

final class VexaController
{
    private const ADMIN = ['features','suspend','reactivate','delete-member','hide-post','restore-post','hide-comment','restore-comment'];
    private const POST_ACTIONS = ['like','unlike','comment','share','bookmark','unbookmark','report-post'];
    private ?array $account = null;
    private int $viewer = 0;

    public function __construct(
        private Accounts $accounts, private Posts $posts, private Social $social, private Admin $admin, private Communities $communities
    ) {}

    public function run(): void
    {
        $this->account = isset($_SESSION['user']) ? $this->accounts->current($_SESSION['user']) : null;
        $this->viewer = (int)($this->account['id'] ?? 0);
        if (!$this->viewer) unset($_SESSION['user']);
        $page = $_GET['page'] ?? 'landing';
        try {
            if (!is_string($page)) throw new HttpError('Page unavailable.', 404);
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method === 'POST') {
                if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                    throw new HttpError('The request was empty or too large. Check the PHP upload limit.', 413);
                }
                if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
                    throw new HttpError('The form expired. Reload it and try again.', 403);
                }
                $this->submit($page);
            } elseif ($method === 'GET' || $method === 'HEAD') {
                $this->show($page);
            } else {
                throw new HttpError('This method is unavailable.', 405);
            }
        } catch (HttpError | DomainException $exception) {
            http_response_code($exception instanceof HttpError ? $exception->getCode() : 422);
            $this->render('error', 'Vexa', ['error' => $exception->getMessage()]);
        }
    }

    private function show(string $page): void
    {
        switch ($page) {
            case 'landing':
                if ($this->viewer) redirect($this->isAdmin() ? 'admin' : 'feed');
                $this->render('landing','Welcome to Vexa',[
                    'communities' => $this->communities->directory(0, limited: false),
                ]);
                return;
            case 'feed':
                $this->showFeed();
                return;
            case 'signup':
            case 'login':
                if ($this->viewer) redirect($this->account['role'] === 'admin' ? 'admin' : 'feed');
                $this->accountForm($page);
                return;
            case 'create':
            case 'edit':
                $this->member(true);
                $this->postForm($page);
                return;
            case 'post':
            case 'media':
                $review = isset($_GET['review']);
                if ($review) $this->administrator();
                $post = $this->posts->visible(Input::id($_GET['id'] ?? null), $this->viewer, $review);
                if ($page === 'media') Media::send($post['media']);
                $this->postView($post, $review);
                return;
            case 'explore':
            case 'people':
                $this->discover($page);
                return;
            case 'communities':
                $query = $this->query();
                $sort = $this->sort();
                $this->render('communities','Communities',[
                    'communities' => $this->communities->directory($this->viewer,$query,$sort),
                    'query' => $query, 'sort' => $sort,
                ]);
                return;
            case 'community-manage':
                $this->showCommunityManagement(Input::id($_GET['id'] ?? null));
                return;
            case 'profile-image':
                $person = $this->social->profile(Input::id($_GET['id'] ?? null),$this->viewer);
                Media::send($person[($_GET['kind'] ?? '') === 'cover' ? 'cover_image' : 'avatar_image']);
                return;
            case 'saved':
                $viewer = $this->member(true);
                $number = $this->pageNumber();
                $rows = $this->posts->feed($viewer,offset: ($number - 1) * Posts::PAGE_SIZE,mode: 'saved');
                $this->render('saved','Saved posts',$this->postPage($rows,$number,'saved',[]));
                return;
            case 'profile':
                $this->showProfile();
                return;
            case 'profile-settings':
                $this->member(true);
                $this->render('profile-settings','Edit profile', ['sections' => $this->posts->communities()]);
                return;
            case 'messages':
                $this->messages(isset($_GET['id']) ? Input::id($_GET['id']) : 0);
                return;
            case 'notifications':
            case 'alerts':
                $this->showNotifications($page);
                return;
            case 'community-image':
                $id = Input::id($_GET['id'] ?? null);
                $community = $this->social->rows('SELECT image,icon_image FROM sections WHERE id=?', [$id])[0]
                    ?? throw new HttpError('Community unavailable.', 404);
                Media::send($community[($_GET['kind'] ?? '') === 'icon' ? 'icon_image' : 'image']);
                return;
            case 'communities-admin':
                $this->administrator();
                $this->communityAdmin();
                return;
            case 'admin':
                $this->administrator();
                $this->render('admin','Administration', $this->admin->content() + [
                    'members' => $this->admin->members(), 'settings' => $this->social->settings(),
                    'reports' => $this->admin->reports(), 'log' => $this->admin->auditLog(),
                ]);
                return;
            case 'report':
                $this->administrator();
                $this->render('report','Engagement report', $this->admin->report());
                return;
            default:
                throw new HttpError('Page unavailable.', 404);
        }
    }

    private function submit(string $page): void
    {
        if ($page === 'signup' || $page === 'login') {
            $this->authenticate($page);
            return;
        }
        if ($page === 'logout') {
            $this->member();
            $_SESSION = [];
            session_regenerate_id(true);
            redirect('landing');
        }
        if (in_array($page, self::ADMIN, true)) {
            $this->administrator();
            $this->admin->update($page, $_POST);
            $this->communities->audit($this->viewer,$page,$page === 'features' ? null : Input::id($_POST['id'] ?? null));
            $this->flash('Administration updated.');
            redirect('admin');
        }
        if (in_array($page, ['community-create', 'community-edit', 'community-delete'], true)) {
            $this->administrator();
            $id = $page === 'community-create' ? null : Input::id($_POST['id'] ?? null);
            try {
                if ($page === 'community-delete') {
                    $this->admin->deleteCommunity($id);
                    $this->communities->audit($this->viewer,$page,$id);
                    $this->flash('Community deleted.');
                    redirect('communities-admin');
                }

                $saved = $this->admin->saveCommunity($id, $_POST, $_FILES['image'] ?? null, $_FILES['icon'] ?? null,$this->viewer);
                $this->communities->audit($this->viewer,$page,$saved);
                $this->flash($id === null ? 'Community published.' : 'Community updated.');
                redirect('communities-admin', ['id' => $saved]);
            } catch (DomainException $error) {
                http_response_code(422);
                $this->communityAdmin($id, $error->getMessage(), array_filter($_POST, 'is_string'));
                exit;
            }
        }

        $viewer = $this->member();
        if (in_array($page,['join-community','leave-community'],true)) {
            $section = Input::id($_POST['id'] ?? null);
            $this->social->transact(fn() => $this->communities->membership($page,$section,$viewer));
            redirect('feed',['section'=>$section]);
        }
        if (in_array($page,['community-rules','community-hide','community-restore','community-remove',
            'community-promote','community-demote','community-owner'],true)) {
            $section = Input::id($_POST['id'] ?? null);
            $this->communities->moderate($page,$section,$viewer,$this->isAdmin(),$_POST);
            redirect('community-manage',['id'=>$section]);
        }
        if ($page === 'resolve-report') {
            $this->administrator();
            $report = Input::id($_POST['id'] ?? null);
            $this->social->transact(function () use ($report,$viewer) {
                $this->admin->resolveReport($report);
                $this->communities->audit($viewer,'resolve-report',$report);
            });
            redirect('admin');
        }
        if ($page === 'delete-comment') {
            $post = $this->social->deleteComment($viewer,Input::id($_POST['id'] ?? null));
            redirect('post',['id'=>$post]);
        }
        if ($page === 'delete-message') {
            $target = $this->social->deleteMessage($viewer,Input::id($_POST['id'] ?? null));
            redirect('messages',['id'=>$target]);
        }
        if ($page === 'message-refresh') {
            $target = Input::id($_POST['id'] ?? null);
            $this->requireConversation($viewer,$target);
            $thread = array_reverse(array_slice($this->social->conversation($viewer,$target,0),0,Social::THREAD_SIZE));
            if ($thread) $this->social->readThread($viewer,$target,(int)end($thread)['id']);
            ob_start();
            require __DIR__ . '/../views/message-thread.php';
            $threadHtml = ob_get_clean();
            $peers = $this->social->peers($viewer);
            ob_start();
            require __DIR__ . '/../views/message-peers.php';
            $peersHtml = ob_get_clean();
            header('Content-Type: application/json');
            echo json_encode(['thread'=>$threadHtml,'peers'=>$peersHtml],JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if ($page === 'notice-preferences') {
            $preferences = $_POST['mute'] ?? [];
            if (!is_array($preferences)) throw new DomainException('Choose valid preferences.');
            $this->social->saveNoticePreferences($viewer,$preferences);
            $this->flash('Notification preferences saved.');
            redirect('profile-settings');
        }
        if (in_array($page,['read-notice','dismiss-notice'],true)) {
            $this->social->changeNotice($page,$viewer,Input::id($_POST['id'] ?? null));
            redirect('notifications');
        }
        if ($page === 'create' || $page === 'edit') {
            $this->postForm($page, true);
            exit;
        }
        if ($page === 'delete-post') {
            $this->posts->delete(Input::id($_POST['id'] ?? null), $viewer);
            $this->flash('Post deleted.');
            redirect();
        }

        $this->submitInteraction($page, $viewer);
    }

    private function query(): string
    {
        return Input::text($_GET['q'] ?? '', 'Search', 100, false);
    }

    private function sort(): string
    {
        return Input::choice($_GET['sort'] ?? 'name',['name','latest','popular','active']);
    }

    private function discover(string $page): void
    {
        $query = $this->query();
        $sort = $this->sort();
        $type = $page === 'people' ? 'people' : Input::choice($_GET['type'] ?? 'all',['all','people','communities','posts']);
        $number = $this->pageNumber();
        $people = in_array($type,['all','people'],true) ? $this->social->people($this->viewer,$query,$sort) : [];
        $communities = in_array($type,['all','communities'],true) ? $this->communities->directory($this->viewer,$query,$sort) : [];
        $rows = in_array($type,['all','posts'],true)
            ? $this->posts->feed($this->viewer,offset: ($number - 1) * Posts::PAGE_SIZE,
                mode: $query !== '' && $sort !== 'popular' ? 'latest' : ($sort === 'latest' ? 'latest' : 'popular'),query: $query)
            : [];
        $tags = [];
        foreach (array_slice($rows,0,Posts::PAGE_SIZE) as $row) {
            preg_match_all('/(?<![\p{L}\p{N}_])#[\p{L}\p{N}_]{1,40}/u', $row['title'] . ' ' . $row['content'],$matches);
            foreach (array_unique($matches[0]) as $tag) $tags[$tag] = ($tags[$tag] ?? 0) + 1;
        }
        arsort($tags);
        $this->render('explore',$type === 'people' ? 'Find people' : 'Explore',
            compact('query','sort','type','people','communities','tags')
            + $this->postPage($rows,$number,'explore',['q'=>$query,'type'=>$type,'sort'=>$sort]));
    }

    private function showFeed(): void
    {
        $section = isset($_GET['section']) ? Input::id($_GET['section']) : 0;
        $mode = Input::choice($_GET['mode'] ?? 'for-you',['for-you','following','joined','latest','popular']);
        if (in_array($mode,['following','joined'],true)) $this->member(true);
        $community = $section ? $this->communities->detail($section,$this->viewer,$this->isAdmin()) : null;
        $number = $this->pageNumber();
        $sections = $this->communities->directory($this->viewer,'','popular');
        $rows = $this->posts->feed($this->viewer,(int)($this->account['favorite_section'] ?? 0),$section,
            offset: ($number - 1) * Posts::PAGE_SIZE,mode: $mode);
        $suggested = $section ? [] : array_slice($this->social->people($this->viewer,'','popular'),0,4);
        $members = $section ? $this->communities->members($section) : [];
        $memberCount = $section ? $this->communities->count($section) : 0;
        $scope = ['mode'=>$mode] + ($section ? ['section'=>$section] : []);
        $this->render('feed',$community['name'] ?? 'Home',compact('sections','section','community','mode','suggested','members','memberCount')
            + $this->postPage($rows,$number,'feed',$scope));
    }

    private function showCommunityManagement(int $id): void
    {
        $this->member(true);
        $community = $this->communities->detail($id,$this->viewer,$this->isAdmin());
        if (!$community['manageable']) throw new HttpError('Community moderator access required.',403);
        $this->render('community-manage','Manage ' . $community['name'],[
            'community'=>$community,'members'=>$this->communities->members($id),
            'pendingPosts'=>$this->communities->moderationPosts($id,$this->isAdmin()),
            'platformAdmin'=>$this->isAdmin(),
        ]);
    }

    private function showProfile(): void
    {
        $target = isset($_GET['id']) ? Input::id($_GET['id']) : $this->member(true);
        $person = $this->social->profile($target,$this->viewer);
        $number = $this->pageNumber();
        $tab = Input::choice($_GET['tab'] ?? 'posts',['posts','followers','following','communities']);
        $people = in_array($tab,['followers','following'],true) && $person['details']
            ? $this->social->people($this->viewer,'','name',$target,$tab === 'following') : [];
        $joined = $tab === 'communities' && $person['details']
            ? $this->social->rows('SELECT s.id,s.name FROM community_members cm JOIN sections s ON s.id=cm.section_id
                WHERE cm.user_id=? AND (s.listed=1 OR cm.user_id=?) ORDER BY s.name',[$target,$this->viewer]) : [];
        $canMessage = $this->viewer && $this->social->settings()['messaging'] && $this->social->mutual($this->viewer,$target);
        $rows = $tab === 'posts' ? $this->posts->feed($this->viewer,author: $target,offset: ($number - 1) * Posts::PAGE_SIZE) : [];
        $this->render('profile',$person['display'],compact('person','tab','people','joined','canMessage')
            + $this->postPage($rows,$number,'profile',['id'=>$target,'tab'=>$tab]));
    }

    private function showNotifications(string $page): void
    {
        $viewer = $this->member($page === 'notifications');
        $pageNumber = $page === 'alerts' ? 1 : $this->pageNumber();
        $rows = $this->social->notices($viewer, ($pageNumber - 1) * Social::NOTICE_SIZE);
        $notices = array_slice($rows, 0, Social::NOTICE_SIZE);
        $hasMore = count($rows) > Social::NOTICE_SIZE;
        $pageName = 'notifications';
        $scope = [];
        if ($page === 'alerts') {
            header('Content-Type: application/json');
            $result = ['unread' => $this->social->unreadCount($viewer)];
            if (isset($_GET['list']) || isset($_GET['preview'])) {
                if (isset($_GET['preview'])) $notices = array_slice($notices,0,5);
                ob_start();
                require __DIR__ . '/../views/notice-list.php';
                if (!isset($_GET['preview'])) require __DIR__ . '/../views/pager.php';
                $result['list'] = ob_get_clean();
            }
            echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        $this->render('notifications','Notifications',compact('notices','pageNumber','hasMore','pageName','scope'));
    }

    private function authenticate(string $page): void
    {
        try {
            if ($page === 'signup') {
                $this->accounts->register($_POST);
                $this->flash('Account created. Sign in to continue.');
                redirect('login');
            }
            $id = $this->accounts->signIn($_POST);
            session_regenerate_id(true);
            $_SESSION = ['user' => $id, 'csrf' => bin2hex(random_bytes(32))];
            redirect($this->accounts->current($id)['role'] === 'admin' ? 'admin' : 'feed');
        } catch (DomainException $error) {
            http_response_code(422);
            $this->accountForm($page, $error->getMessage());
            exit;
        }
    }

    private function submitInteraction(string $page, int $viewer): void
    {
        $postAction = in_array($page,self::POST_ACTIONS,true);
        $requiresTarget = $postAction || in_array($page,['follow','unfollow','message'],true);
        if (!$requiresTarget && !in_array($page,['profile-settings','read'],true)) {
            throw new HttpError('Action unavailable.', 404);
        }
        $id = $requiresTarget ? Input::id($_POST['id'] ?? null) : 0;
        try {
            if ($page === 'profile-settings') {
                $this->social->saveProfile($viewer,$_POST,$_FILES);
            } else {
                $this->social->transact(function () use ($page,$id,$viewer,$postAction) {
                    $post = $postAction ? $this->posts->visible($id,$viewer) : null;
                    if (in_array($page,['bookmark','unbookmark','report-post'],true)) {
                        $this->admin->postAction($page,$viewer,$id,$_POST,$post);
                    } else {
                        $this->social->write($page,$viewer,$id,$_POST,$post);
                    }
                });
            }
        } catch (DomainException $exception) {
            http_response_code(422);
            if ($page === 'profile-settings') {
                $this->render('profile-settings', 'Edit profile', [
                    'sections'=>$this->posts->communities(), 'error'=>$exception->getMessage(),
                    'draft'=>array_filter($_POST, 'is_string'),
                ]);
                exit;
            }
            if ($page === 'comment') {
                $this->postView($this->posts->visible($id,$viewer), false, $exception->getMessage());
                exit;
            }
            if ($page === 'message' && $this->social->settings()['messaging'] && $this->social->mutual($viewer,$id)) {
                $this->messages($id, $exception->getMessage());
                exit;
            }
            throw $exception;
        }
        if ($page === 'report-post') $this->flash('Report sent to moderation.');
        if ($postAction) redirect('post', ['id' => $id] + ($page === 'share' ? ['share' => 1] : []));
        if ($page === 'message') redirect('messages', ['id' => $id]);
        if ($page === 'read') redirect('notifications');
        redirect('profile', ['id' => $id ?: $viewer]);
    }

    private function postView(array $post, bool $review, ?string $error = null): void
    {
        $this->render('post', $post['title'], compact('post','review','error') + [
            'details' => $this->posts->values($post['id']),
            'comments' => $this->posts->comments($post['id']),
            'settings' => $this->social->settings(),
            'showShare' => $this->viewer && isset($_GET['share']) && $post['visibility'] !== 'private',
            'commentDraft' => is_string($_POST['content'] ?? null) ? $_POST['content'] : '',
        ]);
    }

    private function pageNumber(): int
    {
        return isset($_GET['p']) ? Input::id($_GET['p']) : 1;
    }

    private function postPage(array $rows, int $pageNumber, string $pageName, array $scope): array
    {
        return compact('pageNumber','pageName','scope') + [
            'posts' => array_slice($rows,0,Posts::PAGE_SIZE), 'hasMore' => count($rows) > Posts::PAGE_SIZE,
        ];
    }

    private function messages(int $target, ?string $error = null): void
    {
        $viewer = $this->member(true);
        $this->requireConversation($viewer,$target);
        $pageNumber = $this->pageNumber();
        $rows = $target ? $this->social->conversation($viewer,$target,($pageNumber - 1) * Social::THREAD_SIZE) : [];
        $query = $this->query();
        $peers = $this->social->peers($viewer,$query);
        $partner = $target ? $this->social->profile($target,$viewer) : null;
        $this->render('messages','Messages',compact('peers','partner','target','pageNumber','error','query') + [
            'thread' => array_reverse(array_slice($rows,0,Social::THREAD_SIZE)),
            'hasMore' => count($rows) > Social::THREAD_SIZE,
            'draft' => is_string($_POST['content'] ?? null) ? $_POST['content'] : '',
            'pageName' => 'messages', 'scope' => ['id'=>$target,'q'=>$query],
        ]);
    }

    private function requireConversation(int $viewer, int $target): void
    {
        if (!$this->social->settings()['messaging']) throw new HttpError('Messaging is disabled.',403);
        if ($target && !$this->social->mutual($viewer,$target)) throw new HttpError('Messages require mutual follows.',403);
    }

    private function accountForm(string $page, ?string $error = null): void
    {
        $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $display = is_string($_POST['display'] ?? null) ? $_POST['display'] : '';
        $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';

        $this->render('account', $page === 'signup' ? 'Join Vexa' : 'Sign in',
            compact('page', 'username', 'display', 'email', 'error'));
    }

    private function communityAdmin(?int $id = null, ?string $error = null, array $draft = []): void
    {
        $id ??= isset($_GET['id']) ? Input::id($_GET['id']) : null;
        $communities = array_column($this->admin->communities(), null, 'id');
        if ($id !== null && !isset($communities[$id])) {
            throw new HttpError('Community unavailable.', 404);
        }
        $selected = $id === null ? null : $communities[$id];
        $this->render('communities-admin', 'Manage communities',
            compact('communities', 'selected', 'draft', 'error'));
    }

    private function postForm(string $page, bool $submitted = false): void
    {
        $id = $page === 'edit' ? Input::id($_GET['id'] ?? null) : 0;
        $post = $id ? $this->posts->owned($id,$this->viewer) : [];
        if (!empty($post['hidden'])) throw new HttpError('A moderator must restore this post before editing.', 403);
        $sections = array_column($this->posts->communities(),null,'id');
        $section = (int)($post['section_id'] ?? (isset($_GET['section']) ? Input::id($_GET['section']) : 0));
        if ($section && !isset($sections[$section])) throw new HttpError('Community unavailable.', 404);
        $values = $id ? array_column($this->posts->values($id),'value','id') : [];
        $error = null;
        if ($submitted) {
            try {
                if (!$section) throw new DomainException('Choose a community first.');
                $saved = $this->posts->save($id,$this->viewer,$section,$_POST,$_FILES['media'] ?? null);
                if (!$id) {
                    $posted = $this->posts->visible($saved,$this->viewer);
                    $this->social->mention($posted['title'] . ' ' . $posted['content'],$this->viewer,$saved);
                    if (isset($_POST['announcement'])) {
                        $group = $this->communities->detail($section,$this->viewer,$this->isAdmin());
                        if ($group['manageable'] && in_array($posted['visibility'],['public','members'],true)) {
                            $this->social->announce($section,$this->viewer,$saved);
                        }
                    }
                }
                if (!$id) $_SESSION['published_draft'] = $this->viewer . '-' . $section;
                $this->flash($id ? 'Post updated.' : 'Post published.');
                redirect('post',['id'=>$saved]);
            } catch (DomainException $failure) {
                http_response_code(422);
                $error = $failure->getMessage();
                $post = array_filter($_POST,'is_string') + $post;
                $values = is_array($_POST['values'] ?? null) ? array_filter($_POST['values'],'is_string') : [];
            }
        }
        $fields = $section ? $this->posts->fields($section) : [];
        $canAnnounce = !$id && $section && $this->communities->detail($section,$this->viewer,$this->isAdmin())['manageable'];
        $this->render('post-form',$id ? 'Edit post' : 'New post', compact('id','post','sections','section','fields','values','error','canAnnounce'));
    }

    private function member(bool $redirectGuest = false): int
    {
        if (!$this->viewer) {
            if ($redirectGuest) redirect('login');
            throw new HttpError('Sign in to continue.', 403);
        }
        return $this->viewer;
    }

    private function isAdmin(): bool
    {
        return ($this->account['role'] ?? '') === 'admin';
    }

    private function administrator(): void
    {
        if (!$this->isAdmin()) throw new HttpError('Administrator access required.', 403);
    }

    private function flash(string $message): void
    {
        $_SESSION['flash'] = $message;
    }

    private function render(string $view, string $title, array $data = []): void
    {
        $account = $this->account;
        $viewer = $this->viewer;
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $publishedDraft = $_SESSION['published_draft'] ?? null;
        unset($_SESSION['published_draft']);
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/layout.php';
    }
}

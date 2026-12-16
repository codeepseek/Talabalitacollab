<div class="chat-layout">
    <section class="dash-card chat-sidebar">
        <div class="dash-card-head">
            <div>
                <h2>Conversations</h2>
                <p>Connect with another team member and share what works.</p>
            </div>
        </div>

        <form class="form" method="get" action="<?= url('/dashboard/community') ?>">
            <label for="chat-with">Start a conversation</label>
            <div class="chat-start-row">
                <select id="chat-with" name="with" required>
                    <option value="">Choose a team member…</option>
                    <?php foreach ($people as $person): ?>
                        <option value="<?= (int) $person['id'] ?>" <?= (int) $with === (int) $person['id'] ? 'selected' : '' ?>>
                            <?= e($person['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="primary button small" type="submit">Open</button>
            </div>
        </form>

        <?php if (!$conversations): ?>
            <p class="muted-small chat-empty-hint">No conversations yet. Pick a team member above to say hello.</p>
        <?php else: ?>
            <div class="chat-people" data-chat-people>
                <?php foreach ($conversations as $conversation): ?>
                    <a class="chat-person <?= (int) $with === (int) $conversation['id'] ? 'is-active' : '' ?>" href="<?= url('/dashboard/community?with=' . (int) $conversation['id']) ?>">
                        <span class="msg-avatar <?= e(avatar_tone((int) $conversation['id'])) ?>"><?= e(initials($conversation['name'])) ?></span>
                        <span class="chat-person-body">
                            <strong><?= e($conversation['name']) ?></strong>
                            <span><?= e(excerpt_text($conversation['last_body'], 48)) ?></span>
                        </span>
                        <?php if ($conversation['unread'] > 0): ?>
                            <span class="nav-badge"><?= (int) $conversation['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-card chat-main">
        <?php if (!$active): ?>
            <div class="empty-state empty-state-dash">
                <span class="empty-icon"><?= svg_icon('users', 'icon', 26) ?></span>
                <h3>Your team community</h3>
                <p>Choose someone from the list to start talking. Use this space to share advice, ask for help, and coordinate with fellow team members.</p>
            </div>
        <?php else: ?>
            <div class="dash-card-head chat-head">
                <div>
                    <h2><?= e($active['name']) ?></h2>
                    <p>Team conversation</p>
                </div>
                <div class="chat-head-actions">
                    <form class="form" method="post" action="<?= url('/dashboard/community/call') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="to_user_id" value="<?= (int) $active['id'] ?>">
                        <button class="basic primary button small" type="submit">
                            <?= svg_icon('video', 'icon', 14) ?>
                            <?= !empty($videoRooms[(int) $active['id']]) ? 'Join video call' : 'Start video call' ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="chat-thread" data-chat-thread data-url="<?= e(url('/dashboard/community?with=' . (int) $with)) ?>">
                <?php if (!$thread): ?>
                    <p class="muted-small chat-thread-empty">No messages yet. Say hello and ask your question.</p>
                <?php else: ?>
                    <?php foreach ($thread as $message): ?>
                        <?php $mine = (int) $message['from_user_id'] === (int) $user['id']; ?>
                        <div class="chat-bubble <?= $mine ? 'is-mine' : '' ?>">
                            <p><?= nl2br(e($message['body'])) ?></p>
                            <span><?= e(time_ago($message['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form class="form" method="post" action="<?= url('/dashboard/community/send') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="to_user_id" value="<?= (int) $active['id'] ?>">
                <label class="sr-only" for="chat-body">Your message</label>
                <textarea id="chat-body" name="body" rows="3" maxlength="5000" required placeholder="Ask a question, share a tip, or say hello…"></textarea>
                <button class="primary button" type="submit"><?= svg_icon('send', 'icon', 16) ?> Send</button>
            </form>
        <?php endif; ?>
    </section>
</div>

<div class="dash-note">
    <?= svg_icon('shield', 'icon', 18) ?>
    <p>Keep it kind and useful. Never share passwords, payment details, or client private information in chat. This space is for team members to collaborate and support one another.</p>
</div>

<script>
(function () {
    var thread = document.querySelector('[data-chat-thread]');
    if (!thread || !thread.dataset.url) {
        return;
    }

    var url = thread.dataset.url;
    var busy = false;

    function refresh() {
        if (busy || document.visibilityState !== 'visible') {
            return;
        }
        busy = true;

        fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                return response.ok ? response.text() : null;
            })
            .then(function (html) {
                if (!html) {
                    return;
                }
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var nextThread = doc.querySelector('[data-chat-thread]');
                if (!nextThread) {
                    return;
                }

                var nearBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 60;
                if (nextThread.innerHTML !== thread.innerHTML) {
                    thread.innerHTML = nextThread.innerHTML;
                    if (nearBottom) {
                        thread.scrollTop = thread.scrollHeight;
                    }
                }

                var people = document.querySelector('[data-chat-people]');
                var nextPeople = doc.querySelector('[data-chat-people]');
                if (people && nextPeople && people.innerHTML !== nextPeople.innerHTML) {
                    people.innerHTML = nextPeople.innerHTML;
                }

                var badge = document.querySelector('[data-chat-nav-badge]');
                var nextBadge = doc.querySelector('[data-chat-nav-badge]');
                if (badge && nextBadge) {
                    badge.textContent = nextBadge.textContent;
                    badge.hidden = nextBadge.hidden;
                }
            })
            .catch(function () { /* keep the page usable if the refresh fails */ })
            .then(function () { busy = false; });
    }

    setInterval(refresh, 15000);
})();
</script>

<?php

require_once __DIR__ . '/../layouts/header.php';

$selectedConversationId = (int) ($selectedConversation['id'] ?? 0);
$selectedApartmentId = (int) ($apartment['id'] ?? 0);
$otherName = currentUserRole() === 'owner'
    ? ($selectedConversation['client_name'] ?? '')
    : ($selectedConversation['owner_name'] ?? '');
$lastMessageId = 0;
foreach ($messages as $message) {
    $lastMessageId = max($lastMessageId, (int) $message['id']);
}
?>

<section id="message-center"
         data-message-api="<?= e(BASE_URL) ?>/index.php?page=message-api"
         data-conversations-url="<?= e(BASE_URL) ?>/index.php?page=messages"
         data-conversation-id="<?= $selectedConversationId ?>"
         data-apartment-id="<?= $selectedApartmentId ?>"
         data-last-message-id="<?= $lastMessageId ?>"
         data-csrf-token="<?= e(generateCsrfToken()) ?>"
         data-current-user-id="<?= (int) $_SESSION['user_id'] ?>">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Messagerie</h1>
            <p class="text-muted mb-0">Les nouveaux messages apparaissent automatiquement.</p>
        </div>
        <span class="badge text-bg-success" id="chat-connection-state">En direct</span>
    </div>

    <div class="row g-3 message-layout">
        <aside class="col-lg-4">
            <div class="list-group shadow-sm message-conversations" aria-label="Conversations">
                <?php foreach ($conversations as $conversation): ?>
                    <?php
                    $isSelected = $selectedConversationId === (int) $conversation['id'];
                    $unreadCount = (int) $conversation['unread_count'];
                    ?>
                    <a class="list-group-item list-group-item-action <?= $isSelected ? 'active' : '' ?>"
                       data-conversation-row="<?= (int) $conversation['id'] ?>"
                       href="<?= BASE_URL ?>/index.php?page=messages&amp;conversation_id=<?= (int) $conversation['id'] ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <span class="fw-semibold conversation-other-name"><?= e($conversation['other_name']) ?></span>
                            <span class="badge rounded-pill bg-danger conversation-unread-count <?= $unreadCount > 0 ? '' : 'd-none' ?>"
                                  data-conversation-unread="<?= (int) $conversation['id'] ?>">
                                <?= $unreadCount ?>
                            </span>
                        </div>
                        <span class="small d-block <?= $isSelected ? 'text-white-50' : 'text-muted' ?> conversation-apartment">
                            <?= e($conversation['apartment_title']) ?> · <?= e($conversation['city']) ?>
                        </span>
                        <span class="small d-block text-truncate mt-1 conversation-last-message">
                            <?= e($conversation['last_content'] ?? 'Conversation démarrée') ?>
                        </span>
                    </a>
                <?php endforeach; ?>

                <?php if (empty($conversations) && !$apartment): ?>
                    <div class="list-group-item text-muted">
                        Aucune conversation pour le moment.
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm message-panel">
                <?php if ($selectedConversation || $apartment): ?>
                    <div class="card-header bg-white">
                        <div class="fw-semibold">
                            <?= e($selectedConversation ? $otherName : $apartment['title']) ?>
                        </div>
                        <small class="text-muted">
                            <?= e($selectedConversation
                                ? $selectedConversation['apartment_title'] . ' · ' . $selectedConversation['city']
                                : $apartment['city']) ?>
                        </small>
                    </div>

                    <div id="message-list" class="card-body message-list"
                         role="log" aria-live="polite" aria-relevant="additions text">
                        <?php if (empty($messages)): ?>
                            <p id="message-empty-state" class="text-center text-muted my-4">
                                Envoyez le premier message pour démarrer la conversation.
                            </p>
                        <?php else: ?>
                            <?php foreach ($messages as $message): ?>
                                <?php $isOwnMessage = (int) $message['sender_id'] === (int) $_SESSION['user_id']; ?>
                                <article class="message-row <?= $isOwnMessage ? 'message-own' : 'message-incoming' ?>"
                                         data-message-id="<?= (int) $message['id'] ?>"
                                         data-message-own="<?= $isOwnMessage ? '1' : '0' ?>"
                                         data-message-read="<?= (int) $message['is_read'] ?>">
                                    <div class="message-bubble">
                                        <div class="small fw-semibold mb-1">
                                            <?= e($message['sender_name']) ?>
                                        </div>
                                        <div class="message-content"><?= nl2br(e($message['content'])) ?></div>
                                        <div class="small text-end mt-1 message-meta">
                                            <?= e(date('d/m/Y H:i', strtotime($message['created_at']))) ?>
                                            <?php if ($isOwnMessage): ?>
                                                <span class="message-read-status">
                                                    <?= (int) $message['is_read'] === 1 ? ' · Vu' : ' · Envoyé' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="card-footer bg-white">
                        <div id="message-error" class="alert alert-danger py-2 d-none" role="alert"></div>
                        <form id="message-form" class="d-flex gap-2 align-items-end">
                            <label class="visually-hidden" for="message-content">Votre message</label>
                            <textarea id="message-content" class="form-control" rows="2"
                                      maxlength="4000" placeholder="Écrire un message…" required></textarea>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i><span class="visually-hidden">Envoyer</span>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card-body text-center py-5">
                        <i class="bi bi-chat-dots display-4 text-secondary"></i>
                        <p class="text-muted mt-3 mb-0">
                            Choisissez une conversation ou contactez un propriétaire depuis une annonce.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

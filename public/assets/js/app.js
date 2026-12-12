(function () {
    'use strict';

    function updateBadge(element, count) {
        if (!element) {
            return;
        }

        var value = Number(count) || 0;
        element.textContent = value > 99 ? '99+' : String(value);
        element.classList.toggle('d-none', value < 1);
    }

    function refreshHeaderCounts() {
        var badges = document.querySelectorAll('[data-summary-url]');
        badges.forEach(function (badge) {
            fetch(badge.dataset.summaryUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Unread-count request failed: ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    var count = badge.id === 'message-unread-badge'
                        ? data.unread_messages
                        : data.unread_notifications;
                    updateBadge(badge, count);
                })
                .catch(function (error) {
                    console.error(error);
                });
        });
    }

    refreshHeaderCounts();
    window.setInterval(refreshHeaderCounts, 15000);

    var center = document.getElementById('message-center');
    if (!center) {
        return;
    }

    var list = document.getElementById('message-list');
    var form = document.getElementById('message-form');
    var contentInput = document.getElementById('message-content');
    var errorBox = document.getElementById('message-error');
    var connectionState = document.getElementById('chat-connection-state');
    var csrfToken = center.dataset.csrfToken;
    var currentUserId = Number(center.dataset.currentUserId);
    var conversationId = Number(center.dataset.conversationId) || 0;
    var lastMessageId = Number(center.dataset.lastMessageId) || 0;
    var queuedReadIds = new Set();
    var markReadTimer = null;
    var pollInProgress = false;

    if (!list) {
        return;
    }

    function updateConversationCounts(data) {
        var counts = data.conversation_counts || {};
        var total = Number(data.unread_messages) || 0;
        updateBadge(document.getElementById('message-unread-badge'), total);

        if (Array.isArray(data.conversations)) {
            updateConversationList(data.conversations);
        }

        document.querySelectorAll('[data-conversation-unread]').forEach(function (badge) {
            var id = badge.dataset.conversationUnread;
            var count = Number(counts[id]) || 0;
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.classList.toggle('d-none', count < 1);
        });

        updateBadge(
            document.getElementById('notification-unread-badge'),
            data.unread_notifications
        );
    }

    function updateConversationList(conversations) {
        var sidebar = center.querySelector('.message-conversations');
        if (!sidebar) {
            return;
        }

        var fragment = document.createDocumentFragment();
        conversations.forEach(function (conversation) {
            var id = Number(conversation.id);
            var row = sidebar.querySelector('[data-conversation-row="' + id + '"]');
            if (!row) {
                row = document.createElement('a');
                row.className = 'list-group-item list-group-item-action';
                row.dataset.conversationRow = String(id);
                var heading = document.createElement('div');
                heading.className = 'd-flex justify-content-between align-items-start gap-2';
                var name = document.createElement('span');
                name.className = 'fw-semibold conversation-other-name';
                var badge = document.createElement('span');
                badge.className = 'badge rounded-pill bg-danger conversation-unread-count d-none';
                badge.dataset.conversationUnread = String(id);
                heading.appendChild(name);
                heading.appendChild(badge);
                var apartment = document.createElement('span');
                apartment.className = 'small d-block text-muted conversation-apartment';
                var lastMessage = document.createElement('span');
                lastMessage.className = 'small d-block text-truncate mt-1 conversation-last-message';
                row.appendChild(heading);
                row.appendChild(apartment);
                row.appendChild(lastMessage);
            }

            var url = new URL(center.dataset.conversationsUrl, window.location.href);
            url.searchParams.set('conversation_id', String(id));
            row.href = url.toString();
            row.classList.toggle('active', id === conversationId);
            row.querySelector('.conversation-other-name').textContent = conversation.other_name;
            var apartmentText = row.querySelector('.conversation-apartment');
            apartmentText.textContent = conversation.apartment_title + ' · ' + conversation.city;
            apartmentText.classList.toggle('text-white-50', id === conversationId);
            apartmentText.classList.toggle('text-muted', id !== conversationId);
            row.querySelector('.conversation-last-message').textContent =
                conversation.last_content || 'Conversation démarrée';

            var unreadBadge = row.querySelector('[data-conversation-unread]');
            var unread = Number(conversation.unread_count) || 0;
            unreadBadge.textContent = unread > 99 ? '99+' : String(unread);
            unreadBadge.classList.toggle('d-none', unread < 1);
            fragment.appendChild(row);
        });

        if (conversations.length === 0 && !center.dataset.apartmentId) {
            var empty = document.createElement('div');
            empty.className = 'list-group-item text-muted';
            empty.textContent = 'Aucune conversation pour le moment.';
            fragment.appendChild(empty);
        }

        sidebar.replaceChildren(fragment);
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.classList.add('d-none');
    }

    function formatTimestamp(value) {
        var parsed = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(parsed.getTime())) {
            return '';
        }
        return parsed.toLocaleString(undefined, {
            dateStyle: 'short',
            timeStyle: 'short'
        });
    }

    function addMessage(message) {
        var emptyState = document.getElementById('message-empty-state');
        if (emptyState) {
            emptyState.remove();
        }

        var own = Number(message.sender_id) === currentUserId;
        var row = document.createElement('article');
        row.className = 'message-row ' + (own ? 'message-own' : 'message-incoming');
        row.dataset.messageId = String(message.id);
        row.dataset.messageOwn = own ? '1' : '0';
        row.dataset.messageRead = String(Number(message.is_read) || 0);

        var bubble = document.createElement('div');
        bubble.className = 'message-bubble';
        var sender = document.createElement('div');
        sender.className = 'small fw-semibold mb-1';
        sender.textContent = message.sender_name;

        var body = document.createElement('div');
        body.className = 'message-content';
        body.textContent = message.content;

        var metadata = document.createElement('div');
        metadata.className = 'small text-end mt-1 message-meta';
        metadata.appendChild(document.createTextNode(formatTimestamp(message.created_at)));
        if (own) {
            var readStatus = document.createElement('span');
            readStatus.className = 'message-read-status';
            readStatus.textContent = Number(message.is_read) === 1 ? ' · Vu' : ' · Envoyé';
            metadata.appendChild(readStatus);
        }

        bubble.appendChild(sender);
        bubble.appendChild(body);
        bubble.appendChild(metadata);
        row.appendChild(bubble);
        list.appendChild(row);
        lastMessageId = Math.max(lastMessageId, Number(message.id));
        center.dataset.lastMessageId = String(lastMessageId);
        observeIncomingMessage(row);
    }

    function markOwnMessagesRead(ids) {
        ids.forEach(function (id) {
            var message = list.querySelector('[data-message-id="' + Number(id) + '"]');
            if (!message || message.dataset.messageOwn !== '1') {
                return;
            }
            message.dataset.messageRead = '1';
            var status = message.querySelector('.message-read-status');
            if (status) {
                status.textContent = ' · Vu';
            }
        });
    }

    function sendReadQueue() {
        if (!conversationId || queuedReadIds.size === 0) {
            return;
        }

        var ids = Array.from(queuedReadIds);
        queuedReadIds.clear();
        fetch(center.dataset.messageApi + '&action=mark-read', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
                Accept: 'application/json'
            },
            body: JSON.stringify({
                conversation_id: conversationId,
                message_ids: ids
            })
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.error || 'Impossible de marquer les messages comme lus.');
                    }
                    return data;
                });
            })
            .then(updateConversationCounts)
            .catch(function (error) {
                console.error(error);
                ids.forEach(function (id) {
                    var message = list.querySelector('[data-message-id="' + id + '"]');
                    if (message) {
                        message.dataset.readRequested = '';
                        readObserver.unobserve(message);
                        readObserver.observe(message);
                    }
                });
            });
    }

    function observeIncomingMessage(message) {
        if (message.dataset.messageOwn === '1' || !readObserver) {
            return;
        }
        readObserver.observe(message);
    }

    var readObserver = 'IntersectionObserver' in window
        ? new IntersectionObserver(function (entries) {
            if (document.visibilityState !== 'visible') {
                return;
            }
            entries.forEach(function (entry) {
                var target = entry.target;
                if (entry.isIntersecting
                    && entry.intersectionRect.height >= Math.min(
                        48,
                        target.getBoundingClientRect().height
                    )
                    && target.dataset.messageOwn !== '1'
                    && target.dataset.messageRead !== '1'
                    && target.dataset.readRequested !== '1'
                ) {
                    target.dataset.readRequested = '1';
                    queuedReadIds.add(Number(target.dataset.messageId));
                }
            });
            if (queuedReadIds.size > 0) {
                window.clearTimeout(markReadTimer);
                markReadTimer = window.setTimeout(sendReadQueue, 100);
            }
        }, { root: list, threshold: [0.1] })
        : null;

    list.querySelectorAll('[data-message-id]').forEach(observeIncomingMessage);

    function updateUrlAfterStartingConversation() {
        var url = new URL(window.location.href);
        url.searchParams.delete('apartment_id');
        url.searchParams.set('conversation_id', String(conversationId));
        window.history.replaceState(null, '', url.toString());
    }

    function fetchMessages() {
        if (!conversationId || pollInProgress || document.visibilityState !== 'visible') {
            return;
        }

        pollInProgress = true;
        var wasAtBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 80;
        var url = center.dataset.messageApi + '&action=poll&conversation_id='
            + encodeURIComponent(conversationId)
            + '&after_id=' + encodeURIComponent(lastMessageId);

        fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.error || 'La messagerie ne répond pas.');
                    }
                    return data;
                });
            })
            .then(function (data) {
                data.messages.forEach(addMessage);
                markOwnMessagesRead(data.read_message_ids || []);
                updateConversationCounts(data);
                connectionState.textContent = 'En direct';
                connectionState.className = 'badge text-bg-success';
                if (wasAtBottom && data.messages.length > 0) {
                    list.scrollTop = list.scrollHeight;
                }
            })
            .catch(function (error) {
                connectionState.textContent = 'Reconnexion…';
                connectionState.className = 'badge text-bg-warning';
                console.error(error);
            })
            .finally(function () {
                pollInProgress = false;
            });
    }

    function fetchConversations() {
        if (pollInProgress || document.visibilityState !== 'visible') {
            return;
        }

        pollInProgress = true;
        fetch(center.dataset.messageApi + '&action=conversations', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.error || 'Impossible d’actualiser les conversations.');
                    }
                    return data;
                });
            })
            .then(updateConversationCounts)
            .catch(function (error) {
                console.error(error);
            })
            .finally(function () {
                pollInProgress = false;
            });
    }

    if (conversationId) {
        list.scrollTop = list.scrollHeight;
        fetchMessages();
        window.setInterval(fetchMessages, 2500);
    } else {
        fetchConversations();
        window.setInterval(fetchConversations, 2500);
    }

    if (form && contentInput) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            clearError();
            var text = contentInput.value.trim();
            if (!text) {
                showError('Écrivez un message avant de l’envoyer.');
                return;
            }

            var submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            var payload = {
                action: 'send',
                content: text
            };
            if (conversationId) {
                payload.conversation_id = conversationId;
            } else {
                payload.apartment_id = Number(center.dataset.apartmentId);
            }

            fetch(center.dataset.messageApi, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    Accept: 'application/json'
                },
                body: JSON.stringify(payload)
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok) {
                            throw new Error(data.error || 'Le message n’a pas pu être envoyé.');
                        }
                        return data;
                    });
                })
                .then(function (data) {
                    conversationId = Number(data.conversation_id);
                    center.dataset.conversationId = String(conversationId);
                    updateUrlAfterStartingConversation();
                    addMessage(data.message);
                    updateConversationCounts(data);
                    list.scrollTop = list.scrollHeight;
                    contentInput.value = '';
                    contentInput.focus();
                    if (data.message_email_sent === false) {
                        showError('Message envoyé, mais l’email de notification n’a pas pu être envoyé. '
                            + 'La notification reste disponible dans l’application.');
                    }
                })
                .catch(function (error) {
                    showError(error.message);
                })
                .finally(function () {
                    submitButton.disabled = false;
                });
        });
    }
})();
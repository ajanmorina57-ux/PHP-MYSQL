const messageList = document.querySelector('#conversation-messages');
const conversationStatus = document.querySelector('#conversation-status');
const reply = document.querySelector('#conversation-reply');
const closedNote = document.querySelector('#conversation-closed');
const toggle = document.querySelector('#conversation-toggle button');
const receipt = document.querySelector('#conversation-mark-read');
const feedback = document.querySelector('#conversation-update');

function appendMessage(message) {
    const row = document.createElement('li');
    row.className = message.outgoing ? 'outgoing' : 'incoming';
    const sender = document.createElement('span');
    const time = document.createElement('time');
    const text = document.createElement('p');
    sender.className = 'message-sender';
    sender.textContent = message.sender;
    time.dateTime = message.time.replace(' ', 'T');
    time.textContent = message.time;
    text.textContent = message.text;
    row.append(sender, time, text);
    messageList.append(row);
    messageList.dataset.lastId = message.id;
}

async function refreshConversation() {
    try {
        const body = new URLSearchParams(new FormData(receipt));
        body.set('action', 'poll');
        body.set('after', messageList.dataset.lastId);
        const response = await fetch(window.location.href, { method: 'POST', body });
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        if (!response.ok) throw new Error('Refresh failed');
        const result = await response.json();

        if (result.messages.length > 0) document.querySelector('#no-messages')?.remove();
        result.messages.forEach(appendMessage);
        receipt.elements.after.value = messageList.dataset.lastId;
        conversationStatus.textContent = result.status;
        const closed = result.status === 'Closed';
        reply.hidden = closed;
        closedNote.hidden = !closed;
        toggle.value = closed ? 'reopen' : 'close';
        toggle.textContent = closed ? 'Reopen conversation' : 'Close conversation';
        document.querySelectorAll('[data-unread-threads]').forEach(counter => {
            counter.textContent = result.unread > 0 ? '(' + result.unread + ')' : '';
        });
        feedback.hidden = true;
    } catch {
        feedback.textContent = 'Could not refresh the conversation. Trying again shortly.';
        feedback.hidden = false;
    }
    window.setTimeout(refreshConversation, 5000);
}

refreshConversation();
